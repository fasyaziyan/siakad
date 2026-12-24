<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\LogAkses;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Services\ERapor\FormatNilai;
use App\Services\ERapor\FormatTidakDikenal;
use App\Services\ERapor\PengisiNilai;
use App\Services\RincianNilai;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Mengisi format nilai rapor dari e-Rapor dengan nilai siakad: unggah file
 * yang diunduh dari e-Rapor, periksa pratinjaunya, lalu unduh file yang sudah
 * terisi. Admin semua mapel, guru hanya mapel yang dia ajar.
 *
 * File yang diunggah disimpan 30 menit di cache (terenkripsi), dengan kunci
 * yang hanya berlaku untuk sekolah dan akun yang mengunggah. Madrasah memakai
 * RDM, jadi halaman ini tidak ada di sana.
 */
class ERaporController extends Controller
{
    private const MENIT = 30;

    public function index(Request $request, Mapel $mapel)
    {
        $this->izin($mapel);
        $semester = $this->semester($mapel);
        $idKuri = (string) $request->query('kuri', $this->semesterBawaan($mapel, $semester));

        return view('erapor.index', compact('mapel', 'semester', 'idKuri'));
    }

    public function unggah(Request $request, PengisiNilai $pengisi, Mapel $mapel)
    {
        $this->izin($mapel);
        $data = $request->validate([
            'kuri' => 'required|string',
            'file' => 'required|file|max:1024|extensions:xlsx,xls',
        ], [
            'kuri.required' => 'Pilih semester dulu.',
            'file.required' => 'Pilih file format nilai dari e-Rapor dulu.',
            'file.extensions' => 'File harus Excel (.xlsx atau .xls) yang diunduh dari e-Rapor.',
            'file.max' => 'File paling besar 1 MB.',
        ]);
        abort_unless($this->semester($mapel)->contains('id_kuri', $data['kuri']), 404);

        try {
            $format = FormatNilai::buka($request->file('file')->getRealPath());
        } catch (FormatTidakDikenal $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        $token = Str::random(32);
        $this->taruh($token, [
            'mapel' => (string) $mapel->id_mapel,
            'kuri' => $data['kuri'],
            'nama' => pathinfo($request->file('file')->getClientOriginalName(), PATHINFO_FILENAME),
            'file' => $request->file('file')->getContent(),
            'pasangan' => $pengisi->tebakTp($format, $mapel, $data['kuri']),
        ]);

        return redirect()->route('erapor.pratinjau', [$mapel, $token]);
    }

    public function pratinjau(PengisiNilai $pengisi, RincianNilai $rincian, Mapel $mapel, string $token)
    {
        $this->izin($mapel);
        $isi = $this->ambil($mapel, $token);
        $format = $this->buka($isi['file']);
        $rencana = $pengisi->rencana($format, $mapel, $isi['kuri'], $isi['pasangan']);

        return view('erapor.pratinjau', [
            'mapel' => $mapel,
            'token' => $token,
            'format' => $format,
            'rencana' => $rencana,
            'pasangan' => $isi['pasangan'],
            'tujuan' => $rincian->tujuan($mapel, $isi['kuri']),
            'kurikulum' => Kurikulum::find($isi['kuri']),
            // Judul file memuat nama mapel, misalnya "FORMAT IMPORT NILAI RAPOR MATEMATIKA, KELAS 7 A".
            'mapelBeda' => $format->judul !== ''
                && ! str_contains(FormatNilai::normal($format->judul), FormatNilai::normal($mapel->nama_mapel)),
        ]);
    }

    /** Pasangan TP yang dipilih guru sendiri, untuk teks yang berbeda di e-Rapor. */
    public function pasangkan(Request $request, RincianNilai $rincian, Mapel $mapel, string $token)
    {
        $this->izin($mapel);
        $isi = $this->ambil($mapel, $token);
        $request->validate(['tp' => 'nullable|array', 'tp.*' => 'nullable|integer']);

        $boleh = $rincian->tujuan($mapel, $isi['kuri'])->pluck('id')->map(fn ($id) => (int) $id);
        $kode = array_keys($isi['pasangan']);
        // Nama input memakai urutan kolom: titik di "TP.11210" berarti sub-kunci bagi Laravel.
        $pilihan = collect($request->input('tp', []))
            ->mapWithKeys(fn ($id, $i) => isset($kode[$i]) ? [$kode[$i] => $id === null ? null : (int) $id] : [])
            ->map(fn (?int $id) => $boleh->contains($id) ? $id : null);

        $kembali = redirect()->route('erapor.pratinjau', [$mapel, $token]);
        if ($pilihan->filter()->duplicates()->isNotEmpty()) {
            return $kembali->withErrors(['tp' => 'Satu tujuan pembelajaran siakad hanya boleh dipasangkan dengan satu TP e-Rapor.']);
        }

        $isi['pasangan'] = array_merge($isi['pasangan'], $pilihan->all());
        $this->taruh($token, $isi);

        return $kembali->with('success', 'Pasangan tujuan pembelajaran diperbarui.');
    }

    public function unduh(PengisiNilai $pengisi, Mapel $mapel, string $token)
    {
        $this->izin($mapel);
        $isi = $this->ambil($mapel, $token);
        $format = $this->buka($isi['file']);
        $pengisi->isi($format, $pengisi->rencana($format, $mapel, $isi['kuri'], $isi['pasangan']));

        $path = tempnam(sys_get_temp_dir(), 'erapor');
        $format->simpan($path);
        LogAkses::catat(LogAkses::UNDUH_ERAPOR, $mapel->kelas, $mapel->nama_mapel);

        // Nama asli dipertahankan supaya guru mudah mengenali filenya.
        $nama = trim(preg_replace('/[^\pL\pN ._-]+/u', '', Str::ascii($isi['nama']))) ?: 'format-nilai';

        return response()->download($path, $nama.'-terisi.'.$format->ekstensi())->deleteFileAfterSend();
    }

    private function izin(Mapel $mapel): void
    {
        abort_if(SekolahAktif::get()?->madrasah() ?? false, 404);
        if (! Auth::guard('user')->check()) {
            Gate::authorize('eksporNilai', $mapel);
        }
    }

    /** Semester yang punya nilai untuk mapel ini, terbaru di atas. */
    private function semester(Mapel $mapel): Collection
    {
        return Kurikulum::whereIn('id_kuri', Nilai::where('id_mapel', $mapel->id_mapel)->whereNotNull('nilai')->select('id_kuri'))
            ->orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
    }

    /** Semester kelas sekarang kalau sudah ada nilainya, kalau tidak yang terbaru. */
    private function semesterBawaan(Mapel $mapel, Collection $semester): ?string
    {
        $sekarang = Kelas::whereKey($mapel->id_kelas)->value('id_kuri');

        return $semester->contains('id_kuri', $sekarang) ? $sekarang : $semester->first()?->id_kuri;
    }

    private function buka(string $isi): FormatNilai
    {
        $path = tempnam(sys_get_temp_dir(), 'erapor');
        try {
            file_put_contents($path, $isi);

            return FormatNilai::buka($path);
        } finally {
            @unlink($path);
        }
    }

    private function kunci(string $token): string
    {
        $guard = Auth::guard('user')->check() ? 'user' : 'guru';

        return 'erapor:'.SekolahAktif::id().':'.$guard.':'.Auth::guard($guard)->id().':'.$token;
    }

    private function taruh(string $token, array $isi): void
    {
        $isi['file'] = base64_encode($isi['file']);
        Cache::put($this->kunci($token), Crypt::encrypt($isi), now()->addMinutes(self::MENIT));
    }

    private function ambil(Mapel $mapel, string $token): array
    {
        $simpan = Cache::get($this->kunci($token));
        $isi = $simpan ? Crypt::decrypt($simpan) : null;
        abort_if(! $isi || $isi['mapel'] !== (string) $mapel->id_mapel, 404, 'File sudah kedaluwarsa. Unggah lagi format nilainya.');
        $isi['file'] = base64_decode($isi['file']);

        return $isi;
    }
}
