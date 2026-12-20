<?php

namespace App\Models\Concerns;

/**
 * Data master (guru, kelas, mapel) yang bisa dinonaktifkan. Data nonaktif
 * tidak muncul di pilihan form dan daftar kerja, tapi nilai, rapot dan
 * riwayat yang menunjuknya tetap utuh. Dipakai sebagai ganti menghapus.
 */
trait BisaNonaktif
{
    public const FILTER_AKTIF = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'semua' => 'Semua'];

    public function initializeBisaNonaktif(): void
    {
        $this->mergeCasts(['aktif' => 'boolean']);
    }

    public function scopeAktif($query)
    {
        return $query->where($query->qualifyColumn('aktif'), true);
    }

    /**
     * Saring daftar admin dengan pilihan ?status=: aktif (bawaan), nonaktif
     * atau semua.
     */
    public function scopeFilterAktif($query, mixed $status)
    {
        return match ($status) {
            'semua' => $query,
            'nonaktif' => $query->where($query->qualifyColumn('aktif'), false),
            default => $query->where($query->qualifyColumn('aktif'), true),
        };
    }

    /**
     * Pilihan untuk form: yang aktif, ditambah baris yang sedang dipilih
     * walaupun sudah nonaktif, supaya form edit lama tetap bisa disimpan.
     */
    public function scopeUntukPilihan($query, mixed $terpilih = null)
    {
        $kolom = $query->qualifyColumn('aktif');
        $kunci = $query->qualifyColumn($this->getKeyName());

        return $query->where(fn ($q) => $q->where($kolom, true)
            ->when($terpilih !== null && $terpilih !== '', fn ($q) => $q->orWhere($kunci, $terpilih)));
    }
}
