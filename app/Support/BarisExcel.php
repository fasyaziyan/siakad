<?php

namespace App\Support;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;

/**
 * Baris Excel dari nilai biasa. Bedanya dengan Row::fromValues: teks selalu
 * jadi sel teks. OpenSpout menjadikan teks yang diawali "=" sebagai rumus,
 * jadi nama siswa, mapel atau orang tua seperti "=HYPERLINK(...)" ikut
 * dijalankan Excel saat file dibuka.
 */
final class BarisExcel
{
    /** @param  array<int, string|int|float|bool|null>  $nilai */
    public static function dari(array $nilai, ?Style $gaya = null): Row
    {
        return new Row(array_map(
            fn ($v) => is_string($v) && $v !== '' ? new StringCell($v, $gaya) : Cell::fromValue($v, $gaya),
            array_values($nilai),
        ));
    }
}
