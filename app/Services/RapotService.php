<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KKM;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Rapot;
use App\Models\Siswa;
use App\Support\NamaFilePdf;
use Barryvdh\DomPDF\Facade\Pdf;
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
     * Rapot siswa di kelas dan kurikulum yang sedang berjalan.
     */
    public function kelasSekarang(Siswa $siswa): RapotData
    {
        return $this->untuk($siswa, $siswa->id_kelas, $this->kurikulumSekarang($siswa));
    }

    /**
     * Rapot siswa di kelasnya sekarang untuk kurikulum tertentu.
     */
    public function kurikulum(Siswa $siswa, string $idKuri): RapotData
    {
        return $this->untuk($siswa, $siswa->id_kelas, $idKuri);
    }

    /**
     * Pastikan baris detnilai (satu per mapel kelas) dan baris rapot siswa
     * ada untuk kurikulum sekarang, supaya halaman rapot menampilkan semua
     * mapel walaupun nilainya belum diisi. Tidak mengubah nilai yang sudah ada.
     */
    public function siapkanBaris(Siswa $siswa): void
    {
        $idKuri = $this->kurikulumSekarang($siswa);

        foreach (Mapel::where('id_kelas', $siswa->id_kelas)->pluck('id_mapel') as $idMapel) {
            Nilai::firstOrCreate(
                ['nisn' => $siswa->nisn, 'id_mapel' => $idMapel, 'id_kuri' => $idKuri],
                ['id_kelas' => $siswa->id_kelas],
            );
        }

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
     * Stream PDF rapot. Judul file memakai kelas dan semester siswa sekarang.
     */
    public function cetak(Siswa $siswa, RapotData $rapot): Response
    {
        $kelas = $siswa->kelas;
        $judul = $kelas->tingkat->nama_tingkat.'-'.$kelas->nama_kelas.'_'.$siswa->nama.'_'.$kelas->kurikulum->semester;

        $pdf = Pdf::loadView('rapot.cetak', $rapot->toView() + ['siswa' => $siswa, 'no' => 1]);

        return $pdf->stream(NamaFilePdf::aman($judul.'.pdf'));
    }

    private function untuk(Siswa $siswa, ?string $idKelas, ?string $idKuri): RapotData
    {
        $nilai = Mapel::leftJoin('detnilai', 'mapel.id_mapel', '=', 'detnilai.id_mapel')
            ->leftJoin('rapot', 'rapot.nisn', '=', 'detnilai.nisn')
            ->where('mapel.id_kelas', '=', $idKelas)
            ->where('detnilai.nisn', '=', $siswa->nisn)
            ->where('detnilai.id_kuri', '=', $idKuri)
            ->where('rapot.nisn', '=', $siswa->nisn)
            ->where('rapot.id_kuri', '=', $idKuri)
            ->where('rapot.id_kelas', '=', $idKelas)
            ->get();

        $total = $nilai->sum('nilai');
        $rataRata = $nilai->isEmpty() ? 0 : $total / $nilai->count();

        $catatan = Rapot::where('nisn', $siswa->nisn)
            ->where('id_kelas', $idKelas)
            ->where('id_kuri', $idKuri)
            ->first();

        return new RapotData($nilai, $total, $rataRata, $this->kkm(), $catatan);
    }
}
