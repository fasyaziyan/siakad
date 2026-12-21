<?php

namespace App\Support;

use App\Models\Sekolah;
use Illuminate\Support\Carbon;

/**
 * Status langganan satu sekolah, dihitung dari sekolah.langganan_sampai:
 *
 * - tanpa_batas: langganan_sampai kosong (sekolah lama, atau belum diatur).
 * - aktif: sampai hari terakhir langganan.
 * - segera_habis: aktif, tapi tinggal SIAKAD_LANGGANAN_PERINGATAN hari atau kurang
 *   (admin melihat peringatan).
 * - tenggang: sudah lewat, tapi masih dalam SIAKAD_LANGGANAN_TENGGANG hari
 *   (semua tetap bisa dipakai, admin melihat peringatan).
 * - baca_saja: tenggang sudah lewat. Semua orang masih bisa login, melihat
 *   dan mencetak, tapi tidak bisa mengubah data (middleware BacaSaja).
 */
final class Langganan
{
    public const TANPA_BATAS = 'tanpa_batas';
    public const AKTIF = 'aktif';
    public const SEGERA_HABIS = 'segera_habis';
    public const TENGGANG = 'tenggang';
    public const BACA_SAJA = 'baca_saja';

    public const NAMA = [
        self::TANPA_BATAS => 'Tanpa batas',
        self::AKTIF => 'Aktif',
        self::SEGERA_HABIS => 'Segera habis',
        self::TENGGANG => 'Masa tenggang',
        self::BACA_SAJA => 'Baca saja',
    ];

    private function __construct(
        public readonly string $status,
        public readonly ?Carbon $sampai,
        public readonly ?Carbon $tenggangSampai,
        private readonly ?Sekolah $sekolah = null,
    ) {
    }

    public static function tenggangHari(): int
    {
        return max(0, (int) config('siakad.langganan.tenggang_hari', 14));
    }

    public static function peringatanHari(): int
    {
        return max(0, (int) config('siakad.langganan.peringatan_hari', 30));
    }

    public static function untuk(?Sekolah $sekolah = null): self
    {
        $sekolah ??= SekolahAktif::get();
        $sampai = $sekolah?->langganan_sampai ? Carbon::parse($sekolah->langganan_sampai)->startOfDay() : null;

        if ($sampai === null) {
            return new self(self::TANPA_BATAS, null, null, $sekolah);
        }

        $hariIni = WaktuSekolah::hariIni($sekolah);
        $tenggang = $sampai->copy()->addDays(self::tenggangHari());

        $status = match (true) {
            $hariIni->lte($sampai) && $hariIni->diffInDays($sampai) <= self::peringatanHari() => self::SEGERA_HABIS,
            $hariIni->lte($sampai) => self::AKTIF,
            $hariIni->lte($tenggang) => self::TENGGANG,
            default => self::BACA_SAJA,
        };

        return new self($status, $sampai, $tenggang, $sekolah);
    }

    public function bacaSaja(): bool
    {
        return $this->status === self::BACA_SAJA;
    }

    public function nama(): string
    {
        return self::NAMA[$this->status];
    }

    /** Warna badge daisyUI. */
    public function warna(): string
    {
        return match ($this->status) {
            self::AKTIF, self::TANPA_BATAS => 'badge-success',
            self::SEGERA_HABIS => 'badge-info',
            self::TENGGANG => 'badge-warning',
            self::BACA_SAJA => 'badge-error',
        };
    }

    /** Hari tersisa sampai hari terakhir langganan (0 di hari terakhir). */
    public function sisaHari(): ?int
    {
        $hariIni = WaktuSekolah::hariIni($this->sekolah);

        return $this->sampai && $hariIni->lte($this->sampai) ? (int) $hariIni->diffInDays($this->sampai) : null;
    }
}
