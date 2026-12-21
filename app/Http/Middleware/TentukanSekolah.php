<?php

namespace App\Http\Middleware;

use App\Models\Sekolah;
use App\Support\SekolahAktif;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tentukan sekolah dari alamat yang dibuka, sebelum login dan route model
 * binding, supaya semua query hanya membaca data sekolah itu:
 *
 * 1. subdomain {slug}.{SIAKAD_DOMAIN}, misalnya mtsalfajar.siakad.id;
 * 2. domain sekolah sendiri (kolom sekolah.domain);
 * 3. sekolah bawaan (SIAKAD_SEKOLAH_BAWAAN);
 * 4. kalau baru ada satu sekolah, sekolah itu.
 *
 * Alamat yang tidak cocok dengan sekolah mana pun membalas 404. Sekolah yang
 * dinonaktifkan membalas 403.
 *
 * Alamat halaman produk (SIAKAD_HOST_PRODUK, misalnya siakad.id) menampilkan
 * halaman penjelasan siakad untuk calon sekolah dan tidak membuka sekolah
 * mana pun. /privasi juga terbuka di sana.
 *
 * Halaman pengelola (/pengelola) tidak memakai sekolah: di sana semua sekolah
 * terlihat. Alamat pengelola (SIAKAD_HOST_PENGELOLA) tidak membuka sekolah
 * mana pun dan diarahkan ke /pengelola.
 */
class TentukanSekolah
{
    public function handle(Request $request, Closure $next): Response
    {
        if (self::areaPengelola($request)) {
            SekolahAktif::set(null);

            return $next($request);
        }

        // Halaman produk untuk calon sekolah di domain utama (SIAKAD_HOST_PRODUK).
        if (self::hostProduk($request)) {
            SekolahAktif::set(null);
            // Kebijakan privasi juga terbuka di halaman produk.
            if ($request->is('privasi') && $request->isMethodSafe()) {
                return $next($request);
            }
            abort_unless($request->is('/') && $request->isMethodSafe(), 404);

            return response()->view('produk', ['produk' => config('siakad.produk')]);
        }

        $hostPengelola = strtolower((string) config('siakad.host_pengelola'));
        if ($hostPengelola !== '' && strtolower($request->getHost()) === $hostPengelola) {
            return redirect('/pengelola');
        }

        $sekolah = self::dariHost($request->getHost());

        if ($sekolah === null) {
            // Instal baru: belum ada sekolah sama sekali. Beri tahu langkahnya,
            // bukan halaman 404 kosong.
            if (! Sekolah::query()->exists()) {
                return response()->view('belum-ada-sekolah', [], 404);
            }
            abort(404, 'Sekolah untuk alamat ini tidak ditemukan.');
        }
        if (! $sekolah->aktif) {
            abort(403, 'Sekolah ini sedang tidak aktif. Hubungi pengelola siakad.');
        }

        SekolahAktif::set($sekolah);

        return $next($request);
    }

    /** Alamat halaman produk: salah satu host di SIAKAD_HOST_PRODUK. */
    public static function hostProduk(Request $request): bool
    {
        $host = collect(explode(',', (string) config('siakad.produk.host')))
            ->map(fn ($h) => strtolower(trim($h)))->filter();

        return $host->contains(strtolower($request->getHost()));
    }

    public static function areaPengelola(Request $request): bool
    {
        return $request->is('pengelola', 'pengelola/*');
    }

    public static function dariHost(string $host): ?Sekolah
    {
        $host = strtolower($host);
        $domain = strtolower((string) config('siakad.domain'));

        if ($domain !== '' && str_ends_with($host, '.'.$domain)) {
            $slug = substr($host, 0, -strlen('.'.$domain));
            if ($slug !== '' && ! str_contains($slug, '.')) {
                // Subdomain yang tidak terdaftar tidak jatuh ke sekolah bawaan.
                return Sekolah::where('slug', $slug)->first();
            }
        }

        if ($sekolah = Sekolah::where('domain', $host)->first()) {
            return $sekolah;
        }

        if ($bawaan = config('siakad.sekolah_bawaan')) {
            return Sekolah::where('slug', $bawaan)->first();
        }

        // Baru satu sekolah (seperti server sebelum ada sekolah kedua).
        $semua = Sekolah::orderBy('id')->limit(2)->get();

        return $semua->count() === 1 ? $semua->first() : null;
    }
}
