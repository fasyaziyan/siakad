<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\KunciRapot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Tutup semester dan kenaikan kelas (admin).
 *
 * Urutan di akhir tahun ajaran: tutup semester dulu (rapot semester lama
 * dikunci dan semua kelas pindah ke semester baru, siswa tetap di kelasnya),
 * lalu kenaikan kelas memindahkan siswa ke kelas barunya di semester baru,
 * sebelum nilai semester baru diisi.
 */
class SemesterController extends Controller
{
    public function index(KunciRapot $kunci)
    {
        $aktif = $kunci->semesterAktif();
        $semester = Kurikulum::whereIn('id_kuri', $aktif)->get()->map(function (Kurikulum $kurikulum) {
            $kelas = Kelas::where('id_kuri', $kurikulum->id_kuri)->pluck('id_kelas');

            return (object) [
                'kurikulum' => $kurikulum,
                'kelas' => $kelas->count(),
                'siswa' => Siswa::whereIn('id_kelas', $kelas)->count(),
                'terkunci' => RiwayatKelas::where('id_kuri', $kurikulum->id_kuri)->whereNotNull('dikunci_at')->count(),
            ];
        });

        // Semester tujuan: kurikulum yang belum punya nilai.
        $tujuan = Kurikulum::orderBy('tahun_ajaran')->orderBy('semester')->get()
            ->reject(fn (Kurikulum $k) => $aktif->contains($k->id_kuri) || $kunci->cekTujuan(null, $k->id_kuri) !== null)
            ->values();

        return view('semester.index', compact('semester', 'tujuan'));
    }

    public function tutup(Request $request, KunciRapot $kunci)
    {
        $request->validate(['konfirmasi' => 'accepted'], ['konfirmasi.accepted' => 'Centang konfirmasi dulu.']);

        $hasil = $kunci->tutupSemester($request->input('asal'), $request->input('tujuan'), Auth::guard('user')->user()?->name);

        return redirect()->route('semester.index')->with('success',
            "Semester ditutup: {$hasil['dikunci']} rapot dikunci, {$hasil['kelas']} kelas pindah ke semester baru.");
    }

    public function kenaikan(Request $request, KunciRapot $kunci)
    {
        $aktif = $kunci->semesterAktif();
        $kelas = Kelas::with('tingkat')->whereIn('id_kuri', $aktif)->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
        $asal = $kelas->firstWhere('id_kelas', $request->query('kelas'));

        $siswa = collect();
        if ($asal !== null) {
            $siswa = Siswa::where('id_kelas', $asal->id_kelas)->orderBy('nama')->get()->map(function (Siswa $s) use ($asal) {
                // Kelas di semester sebelumnya: siswa yang baru datang dari kelas lain
                // (sudah dinaikkan) defaultnya tetap di sini.
                $lalu = RiwayatKelas::where('nisn', $s->nisn)->where('id_kuri', '!=', $asal->id_kuri)
                    ->latest('id')->first();

                return (object) [
                    'siswa' => $s,
                    'kelas_lalu' => $lalu,
                    'naik' => $lalu !== null && $lalu->id_kelas === $asal->id_kelas,
                    'nilai_terisi' => $this->nilaiTerisi($s, $asal->id_kuri),
                ];
            });
        }

        $semester = Kurikulum::whereIn('id_kuri', $aktif)->get();

        return view('semester.kenaikan', compact('kelas', 'asal', 'siswa', 'semester'));
    }

    public function simpanKenaikan(Request $request, KunciRapot $kunci)
    {
        $request->validate(['kelas' => 'required', 'tujuan' => 'required|array']);

        $asal = Kelas::findOrFail($request->input('kelas'));
        $bolehTujuan = Kelas::where('id_kuri', $asal->id_kuri)->pluck('id_kelas')->map(fn ($id) => (string) $id);

        $pindah = [];
        $ditolak = [];
        foreach ($request->input('tujuan') as $nisn => $idKelas) {
            if ($idKelas === 'tetap' || $idKelas === null || $idKelas === (string) $asal->id_kelas) {
                continue;
            }
            if (! $bolehTujuan->contains((string) $idKelas)) {
                return back()->withErrors(['tujuan' => 'Kelas tujuan harus kelas di semester yang sama.']);
            }

            $siswa = Siswa::where('id_kelas', $asal->id_kelas)->find($nisn);
            if ($siswa === null) {
                return back()->withErrors(['tujuan' => 'Siswa tidak ada di kelas ini.']);
            }
            if ($this->nilaiTerisi($siswa, $asal->id_kuri) > 0 || $kunci->terkunci($siswa->nisn, $asal->id_kuri)) {
                $ditolak[] = $siswa->nama;

                continue;
            }
            $pindah[] = [$siswa, $idKelas];
        }

        if ($ditolak !== []) {
            return back()->withErrors(['tujuan' => 'Sudah punya nilai di semester ini, jadi tidak dinaikkan dari sini: '
                .implode(', ', $ditolak).'. Tutup semester dulu, atau pakai Pindah kelas untuk satu siswa.']);
        }

        DB::transaction(function () use ($pindah) {
            foreach ($pindah as [$siswa, $idKelas]) {
                $siswa->id_kelas = $idKelas;
                $siswa->save();
            }
        });

        return redirect()->route('semester.kenaikan', ['kelas' => $asal->id_kelas])
            ->with('success', count($pindah).' siswa dipindahkan.');
    }

    private function nilaiTerisi(Siswa $siswa, ?string $idKuri): int
    {
        return Nilai::where('nisn', $siswa->nisn)->where('id_kuri', $idKuri)->whereNotNull('nilai')->count();
    }
}
