<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KKM;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Support\NamaFilePdf;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Satu-satunya tempat logika rapot: baris nilai per mapel, total, rata-rata,
 * KKM, dan cetak PDF. Dipakai oleh halaman rapot admin, wali kelas dan siswa.
 */
class RapotService
{
    /**
     * Kurikulum kelas siswa sekarang.
     */
    public function kurikulumSekarang(Siswa $siswa): ?string
    {
        return Kelas::where('id_kelas', $siswa->id_kelas)->value('id_kuri');
    }

    /**
     * Kelas siswa di satu semester (kurikulum), dari riwayat_kelas.
     *
     * Kalau belum tercatat: semester sekarang dicatat dari kelas siswa
     * sekarang; semester lalu ditebak dari kelas di baris nilai dan rapotnya
     * tanpa menulis apa pun (untuk data sebelum `siakad:riwayat --jalankan`).
     * Null kalau siswa tidak punya jejak di semester itu.
     */
    public function riwayat(Siswa $siswa, ?string $idKuri): ?RiwayatKelas
    {
        if ($idKuri === null) {
            return null;
        }

        $riwayat = RiwayatKelas::where('nisn', $siswa->nisn)->where('id_kuri', $idKuri)->first();
        if ($riwayat !== null) {
            return $riwayat;
        }

        if ($idKuri === $this->kurikulumSekarang($siswa)) {
            return RiwayatKelas::catatSekarang($siswa);
        }

        $idKelas = $this->tebakKelas($siswa->nisn, $idKuri);

        return $idKelas === null ? null : new RiwayatKelas([
            'nisn' => $siswa->nisn, 'id_kuri' => $idKuri, 'id_kelas' => $idKelas, 'status' => RiwayatKelas::SELESAI,
        ]);
    }

    /**
     * Semua semester siswa (yang tercatat di riwayat, yang punya nilai, dan
     * semester sekarang), urut tahun ajaran lalu semester.
     *
     * @return Collection<int, RiwayatKelas>
     */
    public function daftarSemester(Siswa $siswa): Collection
    {
        $tercatat = RiwayatKelas::with('kelas.tingkat', 'kelas.guru', 'kurikulum')
            ->where('nisn', $siswa->nisn)
            ->get()
            ->keyBy('id_kuri');

        $lainnya = Nilai::where('nisn', $siswa->nisn)->distinct()->pluck('id_kuri')
            ->push($this->kurikulumSekarang($siswa))
            ->filter()
            ->unique()
            ->reject(fn ($idKuri) => $tercatat->has($idKuri));

        foreach ($lainnya as $idKuri) {
            $idKelas = $idKuri === $this->kurikulumSekarang($siswa) ? $siswa->id_kelas : $this->tebakKelas($siswa->nisn, $idKuri);
            if ($idKelas !== null) {
                $tercatat[$idKuri] = new RiwayatKelas(['nisn' => $siswa->nisn, 'id_kuri' => $idKuri, 'id_kelas' => $idKelas]);
            }
        }

        $urutSemester = fn (?string $semester) => match (strtolower((string) $semester)) {
            'ganjil' => 1,
            'genap' => 2,
            default => 3,
        };

        return $tercatat->values()->sort(function (RiwayatKelas $a, RiwayatKelas $b) use ($urutSemester) {
            return [$a->tahunAjaran(), $urutSemester($a->namaSemester()), $a->id_kuri]
                <=> [$b->tahunAjaran(), $urutSemester($b->namaSemester()), $b->id_kuri];
        })->values();
    }

    /**
     * Rapot siswa di semester yang sedang berjalan.
     */
    public function kelasSekarang(Siswa $siswa): RapotData
    {
        $idKuri = $this->kurikulumSekarang($siswa);
        $riwayat = $this->riwayat($siswa, $idKuri);

        return $this->untuk($siswa, $riwayat, $idKuri, true);
    }

    /**
     * Rapot siswa di semester tertentu, dengan kelas siswa di semester itu.
     * Tanpa semester: semester sekarang. 404 kalau siswa tidak punya jejak di
     * semester itu.
     */
    public function semester(Siswa $siswa, ?string $idKuri): RapotData
    {
        $sekarang = $this->kurikulumSekarang($siswa);
        if ($idKuri === null || $idKuri === $sekarang) {
            return $this->kelasSekarang($siswa);
        }

        $riwayat = $this->riwayat($siswa, $idKuri);
        abort_if($riwayat === null, 404);

        return $this->untuk($siswa, $riwayat, $idKuri, false);
    }

    /**
     * Sama dengan semester(); nama lama.
     */
    public function kurikulum(Siswa $siswa, string $idKuri): RapotData
    {
        return $this->semester($siswa, $idKuri);
    }

    /**
     * Pastikan baris detnilai (satu per mapel kelas) dan baris rapot siswa
     * ada untuk kurikulum sekarang, supaya halaman rapot menampilkan semua
     * mapel walaupun nilainya belum diisi. Tidak mengubah nilai yang sudah ada.
     */
    public function siapkanBaris(Siswa $siswa): void
    {
        $idKuri = $this->kurikulumSekarang($siswa);

        Nilai::siapkanBaris(
            [$siswa->nisn],
            Mapel::where('id_kelas', $siswa->id_kelas)->pluck('id_mapel'),
            $idKuri,
            $siswa->id_kelas,
        );

        $this->siapkanBarisRapot($siswa, $idKuri);
    }

    /**
     * Pastikan baris rapot (catatan dan absensi) ada untuk kurikulum ini.
     */
    public function siapkanBarisRapot(Siswa $siswa, ?string $idKuri): void
    {
        Rapot::firstOrCreate(['nisn' => $siswa->nisn, 'id_kelas' => $siswa->id_kelas, 'id_kuri' => $idKuri]);
    }

    /**
     * Simpan catatan wali dan absensi di rapot kurikulum sekarang.
     */
    public function simpanCatatan(Siswa $siswa, array $catatan): void
    {
        Rapot::updateOrCreate(
            ['nisn' => $siswa->nisn, 'id_kelas' => $siswa->id_kelas, 'id_kuri' => $this->kurikulumSekarang($siswa)],
            $catatan,
        );
    }

    /**
     * KKM sekolah.
     */
    public function kkm(): mixed
    {
        return KKM::first()->set_kkm;
    }

    /**
     * Stream PDF rapot. Judul file memakai kelas dan semester rapot itu.
     */
    public function cetak(Siswa $siswa, RapotData $rapot): Response
    {
        $label = $rapot->label;
        $judul = $label['tingkat'].'-'.$label['kelas'].'_'.$siswa->nama.'_'.$label['semester'];

        $pdf = Pdf::loadView('rapot.cetak', $rapot->toView() + ['siswa' => $siswa, 'no' => 1]);

        return $pdf->stream(NamaFilePdf::aman($judul.'.pdf'));
    }

    private function untuk(Siswa $siswa, ?RiwayatKelas $riwayat, ?string $idKuri, bool $sekarang): RapotData
    {
        $idKelas = $riwayat?->id_kelas ?? $siswa->id_kelas;

        // Nilai dibaca dari baris detnilai siswa di kelas dan semester itu, jadi
        // tetap terbaca setelah siswa pindah kelas. Baris rapot (catatan wali)
        // ikut digabung kalau ada, seperti dulu.
        $nilai = Mapel::join('detnilai', 'mapel.id_mapel', '=', 'detnilai.id_mapel')
            ->leftJoin('rapot', function ($join) use ($idKelas, $idKuri) {
                $join->on('rapot.nisn', '=', 'detnilai.nisn')
                    ->where('rapot.id_kuri', '=', $idKuri)
                    ->where('rapot.id_kelas', '=', $idKelas);
            })
            ->where('detnilai.id_kelas', '=', $idKelas)
            ->where('detnilai.nisn', '=', $siswa->nisn)
            ->where('detnilai.id_kuri', '=', $idKuri)
            ->get();

        $total = $nilai->sum('nilai');
        $rataRata = $nilai->isEmpty() ? 0 : $total / $nilai->count();

        $catatan = Rapot::where('nisn', $siswa->nisn)
            ->where('id_kelas', $idKelas)
            ->where('id_kuri', $idKuri)
            ->first();

        return new RapotData($nilai, $total, $rataRata, $this->kkm(), $catatan, $this->label($siswa, $riwayat), $idKuri, $sekarang);
    }

    /**
     * Label header rapot: dari riwayat (beku untuk semester lalu), atau dari
     * kelas siswa sekarang kalau semester belum tercatat.
     *
     * @return array{tingkat: ?string, kelas: ?string, semester: ?string, tahun_ajaran: ?string, wali: ?string}
     */
    private function label(Siswa $siswa, ?RiwayatKelas $riwayat): array
    {
        if ($riwayat !== null) {
            return [
                'tingkat' => $riwayat->namaTingkat(),
                'kelas' => $riwayat->namaKelas(),
                'semester' => $riwayat->namaSemester(),
                'tahun_ajaran' => $riwayat->tahunAjaran(),
                'wali' => $riwayat->namaWali(),
            ];
        }

        $kelas = $siswa->kelas;

        return [
            'tingkat' => $kelas?->tingkat?->nama_tingkat,
            'kelas' => $kelas?->nama_kelas,
            'semester' => $kelas?->kurikulum?->semester,
            'tahun_ajaran' => $kelas?->kurikulum?->tahun_ajaran,
            'wali' => $kelas?->guru?->nama_guru,
        ];
    }

    /**
     * Kelas siswa di semester lalu yang belum tercatat di riwayat: kelas yang
     * paling banyak nilainya terisi, lalu yang paling banyak baris nilainya,
     * lalu kelas di baris rapot yang ada isinya.
     */
    private function tebakKelas(string $nisn, string $idKuri): ?string
    {
        $dariNilai = Nilai::where('nisn', $nisn)->where('id_kuri', $idKuri)
            ->whereNotNull('id_kelas')
            ->selectRaw('id_kelas, SUM(CASE WHEN nilai IS NULL THEN 0 ELSE 1 END) AS terisi, COUNT(*) AS baris')
            ->groupBy('id_kelas')
            ->orderByDesc('terisi')->orderByDesc('baris')->orderBy('id_kelas')
            ->toBase()
            ->first();
        if ($dariNilai !== null) {
            return $dariNilai->id_kelas;
        }

        return Rapot::where('nisn', $nisn)->where('id_kuri', $idKuri)
            ->where(function ($query) {
                $query->whereNotNull('keterangan')->where('keterangan', '!=', '')
                    ->orWhereNotNull('sakit')->orWhereNotNull('izin')->orWhereNotNull('alpa')->orWhereNotNull('n_tik');
            })
            ->orderBy('id')
            ->value('id_kelas');
    }
}
