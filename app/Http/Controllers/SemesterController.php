<?php

namespace App\Http\Controllers;

use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;

use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\AkhirSemester;
use App\Services\KunciRapot;
use App\Services\StatusSiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Akhir Semester (langkahnya dihitung App\Services\AkhirSemester),
 * tutup semester dan kenaikan kelas (admin).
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

    /**
     * Halaman Akhir Semester: langkah berurutan untuk semester berjalan.
     * ?lewati=1 membuka langkah 3 dan 4 walaupun belum semua rapor terbit,
     * untuk sekolah yang tidak membagikan rapor lewat siakad.
     */
    public function index(Request $request, AkhirSemester $akhir)
    {
        if ($menunggu = $akhir->kenaikanMenunggu()) {
            return view('semester.menunggu_kenaikan', ['menunggu' => $menunggu]);
        }

        $berjalan = $akhir->semesterBerjalan();
        $semester = $berjalan->first();
        if ($semester === null) {
            return view('semester.index', ['semester' => null, 'berjalan' => $berjalan]);
        }

        $kelas = $akhir->kelas($semester->id_kuri);
        $wajib = $kelas->where('siswa', '>', 0);
        $terbit = $wajib->whereNotNull('terbit')->count();
        $inputTerbuka = $akhir->inputTerbuka();
        $selesai = [
            1 => $inputTerbuka === null,
            2 => $wajib->isNotEmpty() && $terbit === $wajib->count(),
            3 => $akhir->sudahDisiapkan($semester),
        ];
        $lewati = $request->boolean('lewati');
        $terbuka = [
            1 => true,
            2 => $selesai[1],
            3 => $selesai[1] && ($selesai[2] || $lewati),
            4 => $selesai[1] && ($selesai[2] || $lewati) && $selesai[3],
        ];

        return view('semester.index', [
            'semester' => $semester,
            'berjalan' => $berjalan,
            'kelas' => $kelas,
            'jumlahKelas' => $wajib->count(),
            'terbit' => $terbit,
            'inputTerbuka' => $inputTerbuka,
            'jadwalTerakhir' => $akhir->jadwalTerakhir(),
            'selesai' => $selesai,
            'terbuka' => $terbuka,
            'lewati' => $lewati,
            'berikutnya' => $akhir->berikutnya($semester),
            'tujuan' => $akhir->tujuan($semester),
            'adaNilai' => Nilai::where('id_kuri', $semester->id_kuri)->whereNotNull('nilai')->exists(),
        ]);
    }

    /** Langkah 1: tutup input nilai guru sekarang juga. */
    public function tutupInput(AkhirSemester $akhir)
    {
        $akhir->tutupInput();

        return redirect()->route('semester.index')->with('success', 'Input nilai ditutup. Guru tidak bisa mengubah nilai sampai ada jadwal baru.');
    }

    /** Langkah 3: buat semester berikutnya. */
    public function siapkan(Request $request, AkhirSemester $akhir)
    {
        $asal = $akhir->semesterBerjalan()->firstWhere('id_kuri', $request->input('asal'));
        abort_if($asal === null, 404);
        $baru = $akhir->siapkan($asal);
        $kembali = redirect()->route('semester.index', $request->boolean('lewati') ? ['lewati' => 1] : []);

        return $baru === null
            ? $kembali->withErrors(['asal' => 'Semester setelah '.$asal->tahun_ajaran.' '.$asal->semester.' tidak bisa dibuat otomatis. Buat lewat Pengaturan, Tahun Ajaran.'])
            : $kembali->with('success', "Semester {$baru->semester} {$baru->tahun_ajaran} siap dipakai.");
    }

    /** Langkah 4: tutup semester. */
    public function tutup(Request $request, KunciRapot $kunci, AkhirSemester $akhir)
    {
        $request->validate(['konfirmasi' => 'accepted'], ['konfirmasi.accepted' => 'Centang konfirmasi dulu.']);
        // Jadwal yang masih terbuka akan membuka nilai semester baru, dan
        // siswa yang sudah punya nilai tidak bisa dinaikkan.
        if ($akhir->inputTerbuka() !== null) {
            return back()->withErrors(['asal' => 'Input nilai masih dibuka. Tutup input nilai dulu.']);
        }

        $asal = Kurikulum::find($request->input('asal'));
        $hasil = $kunci->tutupSemester($request->input('asal'), $request->input('tujuan'), Auth::guard('user')->user()?->name);

        return redirect()->route('semester.index')->with('success',
            "Semester ditutup: {$hasil['dikunci']} rapot dikunci, {$hasil['kelas']} kelas pindah ke semester baru."
            .($asal?->semester === 'Genap' ? ' Lanjutkan dengan kenaikan kelas.' : ''));
    }

    /** Langkah 5 selesai: siswa yang tersisa memang tetap di kelasnya. */
    public function selesaiKenaikan(AkhirSemester $akhir)
    {
        if ($menunggu = $akhir->kenaikanMenunggu()) {
            $akhir->tandaiKenaikanSelesai(SekolahAktif::get(), $menunggu->sekarang);
        }

        return redirect()->route('semester.index')->with('success', 'Kenaikan kelas selesai.');
    }

    public function kenaikan(Request $request, KunciRapot $kunci)
    {
        $aktif = $kunci->semesterAktif();
        // Kelas nonaktif tidak punya siswa aktif dan bukan tujuan kenaikan.
        $kelas = Kelas::aktif()->with('tingkat')->whereIn('id_kuri', $aktif)->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->urutan() ?? 99, $k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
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
