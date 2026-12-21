<?php

namespace App\Http\Controllers;

use App\Support\WaktuSekolah;

use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\KunciRapot;
use App\Services\StatusSiswa;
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
    /** Pilihan tujuan di halaman kenaikan kelas untuk siswa yang lulus. */
    private const LULUS = 'lulus';

    public function index(KunciRapot $kunci)
    {
        $aktif = $kunci->semesterAktif();
        $semester = Kurikulum::whereIn('id_kuri', $aktif)->get()->map(function (Kurikulum $kurikulum) {
            $kelas = Kelas::where('id_kuri', $kurikulum->id_kuri)->pluck('id_kelas');

            return (object) [
                'kurikulum' => $kurikulum,
                'kelas' => $kelas->count(),
                'siswa' => Siswa::aktif()->whereIn('id_kelas', $kelas)->count(),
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
        // Kelas nonaktif tidak punya siswa aktif dan bukan tujuan kenaikan.
        $kelas = Kelas::aktif()->with('tingkat')->whereIn('id_kuri', $aktif)->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
        $asal = $kelas->firstWhere('id_kelas', $request->query('kelas'));

        $siswa = collect();
        if ($asal !== null) {
            $siswa = Siswa::aktif()->where('id_kelas', $asal->id_kelas)->orderBy('nama')->get()->map(function (Siswa $s) use ($asal) {
                // Kelas di semester sebelumnya: siswa yang baru datang dari kelas lain
                // (sudah dinaikkan) defaultnya tetap di sini.
                $lalu = RiwayatKelas::where('id_siswa', $s->id_siswa)->where('id_kuri', '!=', $asal->id_kuri)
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

    public function simpanKenaikan(Request $request, KunciRapot $kunci, StatusSiswa $status)
    {
        $request->validate([
            'kelas' => 'required',
            'tujuan' => 'required|array',
            'tanggal_lulus' => 'nullable|date',
        ], ['tanggal_lulus.date' => 'Tanggal lulus tidak valid!']);

        $asal = Kelas::findOrFail($request->input('kelas'));
        $bolehTujuan = Kelas::aktif()->where('id_kuri', $asal->id_kuri)->pluck('id_kelas')->map(fn ($id) => (string) $id);

        $pindah = [];
        $ditolak = [];
        foreach ($request->input('tujuan') as $idSiswa => $idKelas) {
            if ($idKelas === 'tetap' || $idKelas === null || $idKelas === (string) $asal->id_kelas) {
                continue;
            }
            if ($idKelas !== self::LULUS && ! $bolehTujuan->contains((string) $idKelas)) {
                return back()->withErrors(['tujuan' => 'Kelas tujuan harus kelas di semester yang sama.']);
            }

            $siswa = Siswa::aktif()->where('id_kelas', $asal->id_kelas)->find($idSiswa);
            if ($siswa === null) {
                return back()->withErrors(['tujuan' => 'Siswa tidak ada di kelas ini.']);
            }
            if ($this->nilaiTerisi($siswa, $asal->id_kuri) > 0 || $kunci->terkunci($siswa->id_siswa, $asal->id_kuri)) {
                $ditolak[] = $siswa->nama;

                continue;
            }
            $pindah[] = [$siswa, $idKelas];
        }

        if ($ditolak !== []) {
            return back()->withErrors(['tujuan' => 'Sudah punya nilai di semester ini, jadi tidak dinaikkan atau diluluskan dari sini: '
                .implode(', ', $ditolak).'. Tutup semester dulu, atau pakai Pindah kelas atau Lulus/Keluar untuk satu siswa.']);
        }

        $tanggal = $request->input('tanggal_lulus') ?: WaktuSekolah::hariIni()->toDateString();
        $oleh = Auth::guard('user')->user()?->name;
        $jumlahLulus = 0;
        DB::transaction(function () use ($pindah, $status, $tanggal, $oleh, &$jumlahLulus) {
            foreach ($pindah as [$siswa, $idKelas]) {
                if ($idKelas === self::LULUS) {
                    $status->keluarkan($siswa, Siswa::LULUS, $tanggal, null, $oleh);
                    $jumlahLulus++;

                    continue;
                }
                $siswa->id_kelas = $idKelas;
                $siswa->save();
            }
        });

        $pesan = (count($pindah) - $jumlahLulus).' siswa dipindahkan.';
        if ($jumlahLulus > 0) {
            $pesan .= " $jumlahLulus siswa dicatat lulus.";
        }

        return redirect()->route('semester.kenaikan', ['kelas' => $asal->id_kelas])
            ->with('success', $pesan);
    }

    private function nilaiTerisi(Siswa $siswa, ?string $idKuri): int
    {
        return Nilai::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $idKuri)->whereNotNull('nilai')->count();
    }
}
