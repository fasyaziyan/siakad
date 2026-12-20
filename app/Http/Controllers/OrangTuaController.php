<?php

namespace App\Http\Controllers;

use App\Models\OrangTua;
use App\Models\Siswa;
use App\Services\AkunOrangTua;
use App\Support\NomorHp;
use App\Support\PasswordAwal;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Akun orang tua (modul ortu), oleh admin: daftar akun, buat akun dari data
 * siswa sekaligus, tambah dan ubah satu akun (nama, nomor HP, anak), buat
 * password baru, nonaktifkan dan hapus.
 *
 * Daftar password akun baru disimpan sebentar di cache (30 menit,
 * terenkripsi, terikat ke sekolah dan admin) dan dihapus setelah diunduh.
 */
class OrangTuaController extends Controller
{
    private const MENIT = 30;

    public function __construct(private readonly AkunOrangTua $akun)
    {
    }

    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $orangTua = OrangTua::with('anak.kelas.tingkat')
            ->when($cari !== '', function ($q) use ($cari) {
                $hp = preg_replace('/\D+/', '', $cari);
                $q->where(fn ($q) => $q->where('nama', 'like', '%'.$cari.'%')
                    ->when($hp !== '', fn ($q) => $q->orWhere('telepon', 'like', '%'.ltrim($hp, '0').'%'))
                    ->orWhereHas('anak', fn ($q) => $q->where('siswa.nama', 'like', '%'.$cari.'%')));
            })
            ->orderBy('nama')->paginate(25)->withQueryString();
        $ringkasan = $this->akun->ringkasan();

        return view('orang_tua.index', compact('orangTua', 'ringkasan', 'cari'));
    }

    public function buatDariSiswa()
    {
        $baru = $this->akun->buatDariSiswa();
        if ($baru === []) {
            return redirect()->route('orang-tua.index')->with('success', 'Tidak ada akun baru. Anak yang belum tertaut sudah ditautkan ke akun orang tuanya.');
        }

        $token = Str::random(40);
        Cache::put($this->kunci($token), Crypt::encrypt($baru), now()->addMinutes(self::MENIT));

        return redirect()->route('orang-tua.hasil', $token);
    }

    public function hasil(string $token)
    {
        $akun = $this->ambil($token);

        return view('orang_tua.hasil', compact('akun', 'token'));
    }

    /** Daftar password awal sebagai Excel. Sekali unduh, lalu dihapus. */
    public function unduhPassword(string $token)
    {
        $akun = $this->ambil($token);
        Cache::forget($this->kunci($token));

        $path = tempnam(sys_get_temp_dir(), 'pw').'.xlsx';
        $this->akun->tulisPassword($akun, $path);

        return response()->download($path, 'password-awal-orang-tua-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend();
    }

    public function create()
    {
        return view('orang_tua.create', ['orangTua' => null, 'siswa' => $this->pilihanSiswa()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $password = PasswordAwal::buat();
        $akun = new OrangTua(['nama' => $data['nama'], 'telepon' => $data['telepon'], 'password' => Hash::make($password), 'aktif' => true]);
        $akun->harus_ganti_password = true;
        $akun->save();
        $akun->anak()->sync($data['anak']);

        return redirect()->route('orang-tua.index')
            ->with('simpan', "Akun orang tua {$akun->nama} dibuat.")
            ->with('password_awal', ['email' => $akun->telepon, 'password' => $password]);
    }

    public function edit(OrangTua $orangTua)
    {
        return view('orang_tua.edit', ['orangTua' => $orangTua->load('anak'), 'siswa' => $this->pilihanSiswa()]);
    }

    public function update(Request $request, OrangTua $orangTua)
    {
        $data = $this->validasi($request, $orangTua);
        $orangTua->fill(['nama' => $data['nama'], 'telepon' => $data['telepon'], 'aktif' => $request->boolean('aktif')]);
        if ($orangTua->isDirty('aktif') && ! $orangTua->aktif) {
            // Sesi yang masih terbuka di perangkat lain tidak bisa dipakai lagi.
            $orangTua->setRememberToken(Str::random(60));
        }
        $orangTua->save();
        // Anak yang sudah lulus atau keluar tetap tertaut.
        $lama = $orangTua->anak()->where('siswa.status', '!=', Siswa::AKTIF)->pluck('siswa.id_siswa')->all();
        $orangTua->anak()->sync(array_values(array_unique(array_merge($data['anak'], $lama))));

        return redirect()->route('orang-tua.index')->with('edit', "Akun orang tua {$orangTua->nama} diubah.");
    }

    public function resetPassword(OrangTua $orangTua)
    {
        $password = $this->akun->resetPassword($orangTua);

        return back()
            ->with('edit', 'Password baru dibuat. Password lama tidak berlaku lagi.')
            ->with('password_awal', ['email' => $orangTua->telepon, 'password' => $password]);
    }

    public function destroy(OrangTua $orangTua)
    {
        $orangTua->anak()->detach();
        $orangTua->delete();

        return redirect()->route('orang-tua.index')->with('edit', "Akun orang tua {$orangTua->nama} dihapus.");
    }

    private function pilihanSiswa()
    {
        return Siswa::aktif()->with('kelas.tingkat')->orderBy('nama')->get(['id_siswa', 'nama', 'nisn', 'id_kelas', 'sekolah_id']);
    }

    private function validasi(Request $request, ?OrangTua $orangTua = null): array
    {
        $request->merge(['telepon' => NomorHp::normalkan($request->input('telepon')) ?? $request->input('telepon')]);
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'telepon' => ['required', 'regex:/^08\d{8,12}$/', SekolahAktif::unique('orang_tua', 'telepon')->ignore($orangTua?->getKey())],
            'anak' => 'required|array|min:1',
            'anak.*' => [Rule::exists('siswa', 'id_siswa')->where('sekolah_id', SekolahAktif::id())->where('status', Siswa::AKTIF)],
        ], [
            'nama.required' => 'Nama orang tua wajib diisi.',
            'telepon.required' => 'Nomor HP wajib diisi.',
            'telepon.regex' => 'Nomor HP harus nomor Indonesia, misalnya 081234567890.',
            'telepon.unique' => 'Nomor HP ini sudah dipakai akun orang tua lain. Tautkan anaknya ke akun itu.',
            'anak.required' => 'Pilih minimal satu anak.',
            'anak.min' => 'Pilih minimal satu anak.',
            'anak.*.exists' => 'Anak yang dipilih tidak dikenal atau sudah tidak aktif.',
        ]);

        return ['nama' => trim($data['nama']), 'telepon' => $data['telepon'], 'anak' => array_values(array_unique($data['anak']))];
    }

    private function kunci(string $token): string
    {
        return 'orang-tua:password:'.SekolahAktif::id().':'.Auth::guard('user')->id().':'.$token;
    }

    private function ambil(string $token): array
    {
        $simpan = Cache::get($this->kunci($token));
        abort_unless($simpan, 404, 'Daftar password sudah kedaluwarsa atau sudah diunduh.');

        return Crypt::decrypt($simpan);
    }
}
