<?php

namespace App\Services;

use App\Models\PenerbitanRapor;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Support\PengaturanRapor;
use App\Support\Penilaian;
use Illuminate\Support\Collection;

/**
 * Isi satu rapot: nilai per mapel (gabungan baris mapel, detnilai dan rapot,
 * dengan kriteria dan predikat tiap baris), total, rata-rata, aturan
 * penilaian sekolah, dan baris rapot (catatan wali dan absensi).
 *
 * Catatan diambil terpisah dari nilai, supaya halaman dan PDF rapot tetap
 * bisa dibuka walaupun siswa belum punya nilai sama sekali.
 *
 * label berisi kelas, tingkat, semester, tahun ajaran dan wali kelas rapot
 * itu (bukan kelas siswa sekarang). sekarang = semester yang sedang berjalan,
 * satu-satunya yang catatannya boleh diubah wali kelas, selama belum dikunci.
 * riwayat = kelas siswa di semester itu, dengan status kuncinya.
 * ekskul = kegiatan ekstrakurikuler siswa di semester itu (nama, predikat,
 * keterangan). kokurikuler = kegiatan kokurikuler dengan deskripsi capaiannya.
 * rapor = bentuk rapor sekolah (komponen yang dipakai, kertas, tempat).
 * penerbitan = rapor kelas itu di semester itu sudah diterbitkan admin
 * (tampil ke siswa), dengan tanggal rapornya; null kalau belum.
 */
final class RapotData
{
    public function __construct(
        public readonly Collection $nilai,
        public readonly int|float $total,
        public readonly int|float $rataRata,
        public readonly Penilaian $penilaian,
        public readonly ?Rapot $catatan = null,
        public readonly array $label = [],
        public readonly ?string $idKuri = null,
        public readonly bool $sekarang = true,
        public readonly ?RiwayatKelas $riwayat = null,
        public readonly Collection $ekskul = new Collection(),
        public readonly Collection $kokurikuler = new Collection(),
        public readonly ?PengaturanRapor $rapor = null,
        public readonly ?PenerbitanRapor $penerbitan = null,
    ) {
    }

    /** Rapor sudah diterbitkan admin, jadi boleh dibuka siswa. */
    public function terbit(): bool
    {
        return $this->penerbitan !== null;
    }

    public function terkunci(): bool
    {
        return $this->riwayat?->terkunci() ?? false;
    }

    /**
     * Semester lalu yang kuncinya dibuka admin: nilai dan catatan boleh
     * dikoreksi admin.
     */
    public function bolehDikoreksi(): bool
    {
        return ! $this->sekarang && ($this->riwayat?->exists ?? false) && $this->riwayat->dibuka();
    }

    /**
     * Variabel untuk view, dengan nama yang sama seperti sebelumnya.
     */
    public function toView(): array
    {
        return [
            'nilai' => $this->nilai,
            'total' => $this->total,
            'rata_rata' => $this->rataRata,
            'penilaian' => $this->penilaian,
            'catatan' => $this->catatan,
            'label' => $this->label,
            'id_kuri' => $this->idKuri,
            'semester_sekarang' => $this->sekarang,
            'rapot_terkunci' => $this->terkunci(),
            'rapot_dibuka' => $this->riwayat?->dibuka() ?? false,
            'boleh_koreksi' => $this->bolehDikoreksi(),
            'riwayat' => $this->riwayat,
            'ekskul' => $this->ekskul,
            'kokurikuler' => $this->kokurikuler,
            'rapor' => $this->rapor ?? PengaturanRapor::untuk(),
            'penerbitan' => $this->penerbitan,
            'tanggal_rapor' => $this->penerbitan?->tanggalRapor(),
        ];
    }
}
