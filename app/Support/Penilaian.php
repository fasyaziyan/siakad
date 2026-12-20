<?php

namespace App\Support;

use App\Models\Sekolah;

/**
 * Aturan penilaian satu sekolah, dari sekolah.pengaturan['penilaian']:
 *
 * - kriteria: kriteria ketercapaian bawaan (0-100). Mata pelajaran boleh
 *   punya kriteria sendiri (mata_pelajaran.kriteria); yang kosong memakai ini.
 *   Menggantikan satu KKM untuk semua mapel (tabel kkm lama).
 * - predikat: batas bawah predikat A, B dan C; di bawah C adalah D.
 *
 * Sekolah yang belum mengaturnya memakai BAWAAN.
 */
final class Penilaian
{
    public const BAWAAN = [
        'kriteria' => 75,
        // Sama dengan batas yang dulu ditulis langsung di cetak rapor.
        'predikat' => ['A' => 90, 'B' => 75, 'C' => 70],
    ];

    /** Predikat dari yang tertinggi; di bawah batas C adalah D. */
    public const PREDIKAT = ['A', 'B', 'C'];

    private function __construct(private readonly array $data)
    {
    }

    /** Aturan penilaian sekolah itu; tanpa sekolah: sekolah aktif. */
    public static function untuk(?Sekolah $sekolah = null): self
    {
        $sekolah ??= SekolahAktif::get();

        return self::dari($sekolah?->pengaturan['penilaian'] ?? []);
    }

    public static function untukId(?int $sekolahId): self
    {
        return self::untuk($sekolahId === null ? null : Sekolah::find($sekolahId));
    }

    /** Dari isian tersimpan; kunci yang tidak ada diisi bawaan. */
    public static function dari(array $data): self
    {
        $predikat = array_merge(self::BAWAAN['predikat'], array_intersect_key((array) ($data['predikat'] ?? []), self::BAWAAN['predikat']));

        return new self([
            'kriteria' => (int) ($data['kriteria'] ?? self::BAWAAN['kriteria']),
            'predikat' => array_map('intval', $predikat),
        ]);
    }

    /** Kriteria bawaan sekolah. */
    public function kriteria(): int
    {
        return $this->data['kriteria'];
    }

    /** Kriteria satu mata pelajaran: miliknya sendiri, atau bawaan sekolah. */
    public function kriteriaMapel(mixed $kriteriaMapel): int
    {
        return $kriteriaMapel === null || $kriteriaMapel === '' ? $this->kriteria() : (int) $kriteriaMapel;
    }

    /** @return array{A: int, B: int, C: int} */
    public function batasPredikat(): array
    {
        return $this->data['predikat'];
    }

    /** Predikat A sampai D untuk satu nilai; null kalau nilainya kosong. */
    public function predikat(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '' || ! is_numeric($nilai)) {
            return null;
        }

        foreach ($this->data['predikat'] as $huruf => $batas) {
            if ($nilai >= $batas) {
                return $huruf;
            }
        }

        return 'D';
    }

    /** Untuk disimpan di sekolah.pengaturan['penilaian']. */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Simpan ke pengaturan sekolah. Kunci yang tidak dikirim tetap seperti
     * yang tersimpan; pengaturan lain sekolah tidak diubah.
     */
    public static function simpan(Sekolah $sekolah, array $data): void
    {
        $pengaturan = $sekolah->pengaturan ?? [];
        $lama = $pengaturan['penilaian'] ?? [];
        if (isset($data['predikat'])) {
            $data['predikat'] = array_merge((array) ($lama['predikat'] ?? []), (array) $data['predikat']);
        }
        $pengaturan['penilaian'] = array_merge($lama, self::dari(array_merge($lama, $data))->toArray());
        $sekolah->pengaturan = $pengaturan;
        $sekolah->save();
    }
}
