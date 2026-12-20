<?php

namespace App\Support;

use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data siswa dan guru aktif yang belum lengkap, untuk kotak Kelengkapan data
 * di daftar siswa dan guru. Tiap kunci juga jadi saringan daftar (?kurang=).
 */
class KelengkapanData
{
    public const SISWA = [
        'nisn' => 'NISN bukan 10 angka',
        'nis' => 'NIS kosong',
        'nik' => 'NIK kosong',
        'telepon_ortu' => 'HP orang tua kosong',
        'tanggal_masuk' => 'Tanggal masuk kosong',
    ];

    public const GURU = [
        'nip' => 'NIP kosong',
        'nuptk' => 'NUPTK kosong',
    ];

    /** Saring query siswa ke yang datanya kurang di $kunci. Kunci lain: tanpa saringan. */
    public static function saringSiswa(Builder $query, mixed $kunci): Builder
    {
        return match ($kunci) {
            // Panjang saja yang dicek di database; isinya selalu angka sejak form
            // memakai digits:10, dan cara mengecek angka berbeda di tiap database.
            'nisn' => $query->where(fn ($q) => $q->whereNull('siswa.nisn')->orWhereRaw('LENGTH(TRIM(siswa.nisn)) <> 10')),
            'nis', 'telepon_ortu' => self::kosong($query, 'siswa.'.$kunci),
            'nik', 'tanggal_masuk' => $query->whereNull('siswa.'.$kunci),
            default => $query,
        };
    }

    public static function saringGuru(Builder $query, mixed $kunci): Builder
    {
        return array_key_exists((string) $kunci, self::GURU) ? self::kosong($query, 'guru.'.$kunci) : $query;
    }

    /** @return array<string, array{label: string, jumlah: int}> hanya yang jumlahnya lebih dari 0 */
    public static function ringkasanSiswa(): array
    {
        return self::ringkasan(self::SISWA, fn ($kunci) => self::saringSiswa(Siswa::aktif(), $kunci)->count());
    }

    /** @return array<string, array{label: string, jumlah: int}> */
    public static function ringkasanGuru(): array
    {
        return self::ringkasan(self::GURU, fn ($kunci) => self::saringGuru(Guru::aktif(), $kunci)->count());
    }

    private static function ringkasan(array $daftar, callable $hitung): array
    {
        return collect($daftar)
            ->map(fn ($label, $kunci) => ['label' => $label, 'jumlah' => $hitung($kunci)])
            ->filter(fn ($baris) => $baris['jumlah'] > 0)
            ->all();
    }

    private static function kosong(Builder $query, string $kolom): Builder
    {
        return $query->where(fn ($q) => $q->whereNull($kolom)->orWhere($kolom, ''));
    }
}
