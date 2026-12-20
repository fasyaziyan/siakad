<?php

namespace App\Http\Controllers;

use App\Services\Impor\ImporData;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Impor guru dan siswa dari Excel: template, unggah dan pratinjau, simpan,
 * lalu unduh daftar password awal.
 *
 * Hasil baca file dan daftar password disimpan sebentar di cache (30 menit,
 * terenkripsi), dengan kunci yang hanya berlaku untuk admin dan sekolah yang
 * mengunggah. Daftar password dihapus setelah diunduh.
 */
class ImporController extends Controller
{
    private const MENIT = 30;

    public function index()
    {
        return view('impor.index');
    }

    public function template(ImporData $impor, string $jenis)
    {
        $this->cekJenis($jenis);
        $path = tempnam(sys_get_temp_dir(), 'impor').'.xlsx';
        $impor->template($jenis, $path);

        return response()->download($path, 'template-impor-'.$jenis.'.xlsx')->deleteFileAfterSend();
    }

    public function unggah(Request $request, ImporData $impor, string $jenis)
    {
        $this->cekJenis($jenis);
        $request->validate([
            'file' => 'required|file|max:2048|mimes:xlsx',
        ], [
            'file.required' => 'Pilih file Excel dulu.',
            'file.mimes' => 'File harus Excel .xlsx. Simpan ulang dari Excel sebagai Excel Workbook (.xlsx).',
            'file.max' => 'File paling besar 2 MB.',
        ]);

        $hasil = $impor->baca($jenis, $request->file('file')->getRealPath());
        if ($hasil['galat'] !== null) {
            return back()->withErrors(['file' => $hasil['galat']]);
        }

        $token = Str::random(32);
        $this->taruh('baris', $token, ['jenis' => $jenis, 'baris' => $hasil['baris']]);

        return redirect()->route('impor.pratinjau', [$jenis, $token]);
    }

    public function pratinjau(string $jenis, string $token)
    {
        $isi = $this->ambil('baris', $token, $jenis);
        $baris = collect($isi['baris']);
        $siap = $baris->where('galat', [])->count();

        return view('impor.pratinjau', compact('jenis', 'token', 'baris', 'siap'));
    }

    public function simpan(ImporData $impor, string $jenis, string $token)
    {
        $isi = $this->ambil('baris', $token, $jenis);
        Cache::forget($this->kunci('baris', $token));

        $akun = $impor->simpan($jenis, $isi['baris']);
        $dilewati = count($isi['baris']) - count($akun);
        if ($akun === []) {
            return redirect()->route('impor.index')->withErrors(['file' => 'Tidak ada baris yang bisa disimpan. Perbaiki filenya lalu unggah lagi.']);
        }

        $this->taruh('password', $token, ['jenis' => $jenis, 'akun' => $akun]);

        return redirect()->route('impor.hasil', [$jenis, $token])->with('dilewati', $dilewati);
    }

    public function hasil(string $jenis, string $token)
    {
        $isi = $this->ambil('password', $token, $jenis, wajib: false);

        return view('impor.hasil', ['jenis' => $jenis, 'token' => $token, 'akun' => $isi['akun'] ?? null]);
    }

    /** Daftar password awal sebagai Excel. Sekali unduh, lalu dihapus. */
    public function unduhPassword(ImporData $impor, string $jenis, string $token)
    {
        $isi = $this->ambil('password', $token, $jenis);
        Cache::forget($this->kunci('password', $token));

        $path = tempnam(sys_get_temp_dir(), 'pw').'.xlsx';
        $impor->tulisPassword($jenis, $isi['akun'], $path);

        return response()->download($path, 'password-awal-'.$jenis.'-'.now()->format('Ymd-His').'.xlsx')->deleteFileAfterSend();
    }

    private function cekJenis(string $jenis): void
    {
        abort_unless(array_key_exists($jenis, ImporData::JENIS), 404);
    }

    private function kunci(string $apa, string $token): string
    {
        // Kunci cache terikat ke sekolah dan admin yang mengunggah.
        return 'impor:'.$apa.':'.SekolahAktif::id().':'.Auth::guard('user')->id().':'.$token;
    }

    private function taruh(string $apa, string $token, array $isi): void
    {
        Cache::put($this->kunci($apa, $token), Crypt::encrypt($isi), now()->addMinutes(self::MENIT));
    }

    private function ambil(string $apa, string $token, string $jenis, bool $wajib = true): ?array
    {
        $this->cekJenis($jenis);
        $simpan = Cache::get($this->kunci($apa, $token));
        $isi = $simpan ? Crypt::decrypt($simpan) : null;

        if (! $isi || $isi['jenis'] !== $jenis) {
            abort_if($wajib, 404, 'Data impor sudah kedaluwarsa atau sudah dipakai. Unggah filenya lagi.');

            return null;
        }

        return $isi;
    }
}
