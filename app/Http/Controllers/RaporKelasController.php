<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\PenerbitanRapor;
use App\Models\RiwayatKelas;
use App\Services\NotifikasiOrtu;
use App\Services\RaporKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Rapor per kelas: penerbitan oleh admin (rapor baru tampil ke siswa setelah
 * diterbitkan), kelengkapan isian tiap siswa, cetak satu kelas dalam satu
 * PDF, dan leger nilai. Kelengkapan, cetak dan leger juga untuk wali kelas,
 * hanya kelas yang dia walikan.
 */
class RaporKelasController extends Controller
{
    /** Daftar kelas di satu semester dengan kelengkapan dan status terbitnya. */
    public function index(Request $request, RaporKelas $raporKelas)
    {
        $kurikulum = Kurikulum::orderByDesc('tahun_ajaran')->orderByDesc('semester')->get();
        $idKuri = $request->query('kuri')
            ?? Kelas::aktif()->whereNotNull('id_kuri')->selectRaw('id_kuri, COUNT(*) AS jumlah')->groupBy('id_kuri')->orderByDesc('jumlah')->value('id_kuri')
            ?? $kurikulum->first()?->id_kuri;
        abort_if($idKuri !== null && ! $kurikulum->contains('id_kuri', $idKuri), 404);

        $kelas = $idKuri === null ? collect() : Kelas::with('tingkat', 'guru')
            ->where(function ($q) use ($idKuri) {
                $q->where(fn ($q) => $q->aktif()->where('id_kuri', $idKuri))
                    ->orWhereIn('id_kelas', RiwayatKelas::where('id_kuri', $idKuri)->select('id_kelas'));
            })
            ->get()
            ->sortBy(fn ($k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])
            ->values();
        $terbit = PenerbitanRapor::where('id_kuri', $idKuri)->get()->keyBy('id_kelas');
        $ringkasan = $kelas->mapWithKeys(function (Kelas $k) use ($raporKelas, $idKuri) {
            $isi = $raporKelas->kelengkapan($k, $idKuri);

            return [$k->id_kelas => ['siswa' => $isi->count(), 'lengkap' => $isi->where('lengkap', true)->count()]];
        });

        return view('rapor_kelas.index', compact('kurikulum', 'idKuri', 'kelas', 'terbit', 'ringkasan'));
    }

    public function terbitkan(Request $request)
    {
        $data = $request->validate([
            'id_kelas' => 'required|string',
            'id_kuri' => 'required|string',
            'tanggal' => 'required|date',
        ], [
            'tanggal.required' => 'Isi tanggal rapor.',
            'tanggal.date' => 'Tanggal rapor tidak valid.',
        ]);
        // Kelas dan semester milik sekolah ini (saringan sekolah di model).
        $kelas = Kelas::findOrFail($data['id_kelas']);
        Kurikulum::findOrFail($data['id_kuri']);

        $penerbitan = PenerbitanRapor::updateOrCreate(
            ['id_kelas' => $kelas->id_kelas, 'id_kuri' => $data['id_kuri']],
            ['tanggal' => $data['tanggal'], 'oleh' => Auth::guard('user')->user()?->name],
        );
        // Orang tua diberi tahu (modul notifikasi), setelah jeda supaya
        // penerbitan yang langsung dibatalkan tidak sampai ke mereka.
        if ($penerbitan->wasRecentlyCreated) {
            app(NotifikasiOrtu::class)->raporTerbit($kelas, $data['id_kuri']);
        }

        return redirect()->route('rapor_kelas.index', ['kuri' => $data['id_kuri']])
            ->with('success', 'Rapor kelas '.$kelas->nama_kelas.' diterbitkan. Siswa sekarang bisa membukanya.');
    }

    public function batalkan(Request $request)
    {
        $data = $request->validate(['id_kelas' => 'required|string', 'id_kuri' => 'required|string']);
        $kelas = Kelas::findOrFail($data['id_kelas']);
        PenerbitanRapor::where('id_kelas', $kelas->id_kelas)->where('id_kuri', $data['id_kuri'])->delete();
        app(NotifikasiOrtu::class)->raporDibatalkan($kelas, $data['id_kuri']);

        return redirect()->route('rapor_kelas.index', ['kuri' => $data['id_kuri']])
            ->with('success', 'Penerbitan rapor kelas '.$kelas->nama_kelas.' dibatalkan. Siswa tidak bisa membukanya lagi.');
    }

    /** Kelengkapan rapor tiap siswa satu kelas, dengan tombol cetak dan leger. */
    public function show(Request $request, RaporKelas $raporKelas, Kelas $kelas)
    {
        $idKuri = $this->semester($request, $kelas);
        $kelengkapan = $raporKelas->kelengkapan($kelas, $idKuri);
        $kurikulum = Kurikulum::find($idKuri);
        $penerbitan = PenerbitanRapor::untuk($kelas->id_kelas, $idKuri);
        $admin = Auth::guard('user')->check();
        $kelas->loadMissing('tingkat');

        return view('rapor_kelas.show', compact('kelas', 'idKuri', 'kelengkapan', 'kurikulum', 'penerbitan', 'admin'));
    }

    public function cetak(Request $request, RaporKelas $raporKelas, Kelas $kelas)
    {
        $idKuri = $this->semester($request, $kelas);
        $siswa = $raporKelas->siswa($kelas, $idKuri);
        abort_if($siswa->isEmpty(), 404, 'Kelas ini tidak punya siswa di semester itu.');
        $kelas->loadMissing('tingkat');

        return $raporKelas->cetak($kelas, $idKuri, $siswa);
    }

    public function leger(Request $request, RaporKelas $raporKelas, Kelas $kelas)
    {
        $idKuri = $this->semester($request, $kelas);
        $kelas->loadMissing('tingkat');
        $kurikulum = Kurikulum::find($idKuri);

        $path = tempnam(sys_get_temp_dir(), 'leger').'.xlsx';
        $raporKelas->leger($kelas, $idKuri, $raporKelas->siswa($kelas, $idKuri), $path);
        $nama = 'leger-'.str($kelas->tingkat?->nama_tingkat.'-'.$kelas->nama_kelas.'-'.$kurikulum?->tahun_ajaran.'-'.$kurikulum?->semester)->slug().'.xlsx';

        return response()->download($path, $nama)->deleteFileAfterSend();
    }

    /**
     * Semester yang dibuka (?kuri=, bawaan semester kelas sekarang). Guru
     * hanya kelas yang dia walikan.
     */
    private function semester(Request $request, Kelas $kelas): string
    {
        if (! Auth::guard('user')->check()) {
            $this->authorize('wali', $kelas);
        }
        $idKuri = (string) ($request->query('kuri') ?? $kelas->id_kuri);
        abort_unless(Kurikulum::whereKey($idKuri)->exists(), 404);

        return $idKuri;
    }
}
