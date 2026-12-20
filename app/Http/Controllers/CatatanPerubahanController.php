<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

/**
 * Catatan perubahan siakad untuk admin sekolah, dari
 * resources/catatan-perubahan.md. Versi yang sedang dipakai ada di
 * config('siakad.versi').
 */
class CatatanPerubahanController extends Controller
{
    public function __invoke()
    {
        $path = resource_path('catatan-perubahan.md');

        return view('catatan_perubahan', [
            'versi' => config('siakad.versi'),
            'isi' => Str::markdown(is_file($path) ? (string) file_get_contents($path) : '', [
                'html_input' => 'escape',
                'allow_unsafe_links' => false,
            ]),
        ]);
    }
}
