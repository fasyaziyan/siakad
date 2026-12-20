<?php

namespace App\Http\Middleware;

use App\Support\Langganan;
use App\Support\SekolahAktif;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sekolah yang langganannya sudah lewat masa tenggang jadi baca saja: semua
 * halaman masih bisa dibuka dan dicetak, tapi tidak ada yang bisa menyimpan,
 * mengubah atau menghapus data. Login, logout, ganti password dan bantuan
 * pengelola tetap jalan. Halaman pengelola tidak terpengaruh.
 */
class BacaSaja
{
    /** Route yang tetap boleh dikirim (POST) saat baca saja. */
    public const BOLEH = ['postlogin', 'logout', 'password.update', 'masuk-pengelola.selesai'];

    public const PESAN = 'Sekolah ini sedang dalam mode baca saja karena masa langganannya sudah berakhir. Data masih bisa dilihat dan dicetak, tapi tidak bisa diubah.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()
            || SekolahAktif::get() === null
            || ! Langganan::untuk()->bacaSaja()
            || $request->routeIs(...self::BOLEH)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::PESAN], 403);
        }

        return back()->withInput($request->except(['password', 'password_confirmation', 'password_lama']))
            ->withErrors(['baca_saja' => self::PESAN]);
    }
}
