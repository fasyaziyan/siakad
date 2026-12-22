<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Data master (guru, siswa, kelas) yang ditunjuk tabel lain. Selama masih
 * dipakai, datanya tidak boleh dihapus. Sebagian tabel tidak punya foreign
 * key, jadi tanpa pemeriksaan ini barisnya tertinggal tanpa pemilik.
 */
trait PunyaPemakaian
{
    /**
     * Kolom yang menunjuk ke data ini: label untuk pesan => [tabel, kolom].
     *
     * @return array<string, array{0: string, 1: string}>
     */
    abstract public static function kolomPemakaian(): array;

    /**
     * Jumlah baris yang masih menunjuk ke data ini, per jenis. Kosong berarti
     * boleh dihapus.
     *
     * @return array<string, int>
     */
    public function pemakaian(): array
    {
        return collect(static::kolomPemakaian())
            ->map(fn (array $k) => DB::table($k[0])->where($k[1], $this->getKey())->count())
            ->filter()
            ->all();
    }
}
