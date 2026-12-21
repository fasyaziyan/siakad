<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\LogError;
use App\Models\LogPengelola;
use App\Models\Sekolah;
use App\Services\Backup;
use App\Services\BackupLuar;
use App\Services\BuatSekolah;
use App\Services\PemakaianSekolah;
use App\Support\PasswordAwal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Halaman pengelola: daftar sekolah dengan angka pemakaiannya, tambah dan
 * ubah sekolah, aktifkan atau hentikan, password admin baru, dan masuk
 * sebagai admin sekolah untuk membantu. Semua tindakan dicatat di
 * log_pengelola.
 */
class SekolahController extends Controller
{
    public function index(PemakaianSekolah $pemakaian)
    {
        $sekolah = Sekolah::orderBy('nama')->get();

        return view('pengelola.sekolah.index', [
            'sekolah' => $sekolah,
            'pemakaian' => $pemakaian->semua(),
            'backup' => Backup::terakhir(),
            'luarAktif' => BackupLuar::aktif(),
            'luar' => BackupLuar::terakhir(),
            'error' => LogError::baru(),
        ]);
    }

    public function create()
    {
        return view('pengelola.sekolah.create');
    }

    public function store(Request $request, BuatSekolah $buat)
    {
        $data = $request->validate(BuatSekolah::aturan(), BuatSekolah::pesan());
        $data['slug'] = strtolower($data['slug']);

        [$sekolah, $admin, $password] = $buat->buat($data);
        LogPengelola::catat(LogPengelola::BUAT_SEKOLAH, $sekolah, ['user_id' => $admin->getKey()]);

        return redirect()->route('pengelola.sekolah.show', $sekolah)
            ->with('success', "Sekolah {$sekolah->nama} dibuat.")
            ->with('password_admin', ['email' => $admin->email, 'password' => $password]);
    }

    public function show(Sekolah $sekolah, PemakaianSekolah $pemakaian)
    {
        return view('pengelola.sekolah.show', [
            'sekolah' => $sekolah,
            'pemakaian' => $pemakaian->untuk($sekolah->getKey()),
            'admin' => $sekolah->admin()->orderBy('name')->get(),
            'log' => LogPengelola::with(['pengelola', 'admin'])->where('sekolah_id', $sekolah->getKey())->latest('id')->limit(20)->get(),
            'tagihan' => $sekolah->tagihan()->latest('id')->limit(20)->get(),
        ]);
    }

    public function edit(Sekolah $sekolah)
    {
        return view('pengelola.sekolah.edit', ['sekolah' => $sekolah]);
    }

    public function update(Request $request, Sekolah $sekolah)
    {
        $request->merge([
            'slug' => strtolower((string) $request->input('slug')),
            'domain' => $request->filled('domain') ? strtolower(trim((string) $request->input('domain'))) : null,
        ]);

        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'slug' => BuatSekolah::aturanSlug($sekolah),
            'domain' => BuatSekolah::aturanDomain($sekolah),
            'jenjang' => ['required', Rule::in(array_keys(Sekolah::JENJANG))],
            'naungan' => ['required', Rule::in(array_keys(Sekolah::NAUNGAN))],
        ], BuatSekolah::pesan());

        $sekolah->fill($data);
        $berubah = array_keys($sekolah->getDirty());
        $sekolah->save();

        if ($berubah !== []) {
            LogPengelola::catat(LogPengelola::UBAH_SEKOLAH, $sekolah, ['keterangan' => 'Diubah: '.implode(', ', $berubah)]);
        }

        return redirect()->route('pengelola.sekolah.show', $sekolah)->with('success', 'Data sekolah disimpan.');
    }

    /** Aktifkan atau hentikan sekolah. Sekolah yang dihentikan membalas 403 di alamatnya. */
    public function status(Request $request, Sekolah $sekolah)
    {
        $data = $request->validate([
            'aktif' => 'required|boolean',
            'alasan' => 'nullable|string|max:255',
        ]);

        $aktif = (bool) $data['aktif'];
        if ($sekolah->aktif !== $aktif) {
            $sekolah->aktif = $aktif;
            $sekolah->save();
            LogPengelola::catat($aktif ? LogPengelola::AKTIFKAN : LogPengelola::HENTIKAN, $sekolah, ['alasan' => $data['alasan'] ?? null]);
        }

        return redirect()->route('pengelola.sekolah.show', $sekolah)
            ->with('success', $aktif ? 'Sekolah diaktifkan.' : 'Sekolah dihentikan. Alamatnya sekarang menolak semua akses.');
    }

    /** Password baru untuk admin sekolah yang lupa password, ditampilkan sekali. */
    public function passwordAdmin(Sekolah $sekolah, int $admin)
    {
        $user = $sekolah->admin()->whereKey($admin)->firstOrFail();
        $password = PasswordAwal::buat();

        $user->password = Hash::make($password);
        $user->harus_ganti_password = true;
        $user->remember_token = Str::random(60);
        $user->save();

        LogPengelola::catat(LogPengelola::PASSWORD_ADMIN, $sekolah, ['user_id' => $user->getKey()]);

        return redirect()->route('pengelola.sekolah.show', $sekolah)
            ->with('success', "Password baru untuk {$user->name} dibuat. Password lama tidak berlaku lagi.")
            ->with('password_admin', ['email' => $user->email, 'password' => $password]);
    }

    public function log()
    {
        return view('pengelola.log', [
            'log' => LogPengelola::with(['pengelola', 'sekolah', 'admin'])->latest('id')->paginate(50),
        ]);
    }
}
