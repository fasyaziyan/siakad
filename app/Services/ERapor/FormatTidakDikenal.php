<?php

namespace App\Services\ERapor;

use RuntimeException;

/** File yang diunggah bukan format nilai e-Rapor yang didukung. Pesannya ditampilkan ke guru. */
class FormatTidakDikenal extends RuntimeException
{
}
