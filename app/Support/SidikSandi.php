<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

/**
 * Sidik password akun yang login, disimpan di sesi. Kalau password akun itu
 * diganti di tempat lain (admin membuat password baru, atau pemiliknya
 * mengganti dari HP lain), sidiknya berbeda dan sesi lama dikeluarkan
 * (EnsureRole). Mirip AuthenticateSession bawaan Laravel, tapi per guard.
 */
final class SidikSandi
{
    private static function kunci(string $guard): string
    {
        return 'sidik_sandi_'.$guard;
    }

    /** Sidik terikat ke akunnya, jadi sesi yang berganti akun mulai dengan sidik baru. */
    private static function sidik(Authenticatable $akun): string
    {
        return hash_hmac('sha256', $akun->getAuthIdentifier().'|'.$akun->getAuthPassword(), (string) config('app.key'));
    }

    private static function pemilik(Authenticatable $akun): string
    {
        return hash('sha256', (string) $akun->getAuthIdentifier());
    }

    /** Simpan sidik password akun ini di sesi (setelah login atau ganti password sendiri). */
    public static function simpan(Request $request, string $guard, Authenticatable $akun): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::kunci($guard), ['akun' => self::pemilik($akun), 'sidik' => self::sidik($akun)]);
        }
    }

    /**
     * Password akun masih sama dengan saat sesi ini dimulai. Sesi yang belum
     * punya sidik untuk akun ini (dibuat sebelum fitur ini) diberi sidik sekarang.
     */
    public static function cocok(Request $request, string $guard, Authenticatable $akun): bool
    {
        if (! $request->hasSession()) {
            return true;
        }
        $tersimpan = $request->session()->get(self::kunci($guard));
        if (! is_array($tersimpan) || ($tersimpan['akun'] ?? null) !== self::pemilik($akun) || ! is_string($tersimpan['sidik'] ?? null)) {
            self::simpan($request, $guard, $akun);

            return true;
        }

        return hash_equals($tersimpan['sidik'], self::sidik($akun));
    }
}
