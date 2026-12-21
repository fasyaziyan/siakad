<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\LogPengelola;
use App\Models\Pengelola;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login pengelola dua langkah: email dan password, lalu kode dari aplikasi
 * authenticator (DuaLangkahController). Pengelola yang belum mengaktifkan
 * verifikasi dua langkah masuk dengan password saja, lalu langsung diminta
 * mengaktifkannya (WajibDuaLangkah).
 *
 * Percobaan yang salah dibatasi 5 kali per menit untuk tiap email dan IP,
 * dan 20 kali per 10 menit untuk tiap IP.
 */
class LoginController extends Controller
{
    public const MAKS_PER_IP = 20;

    public function form()
    {
        return view('pengelola.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $kunci = 'login-pengelola:'.strtolower($data['email']).'|'.$request->ip();
        $kunciIp = 'login-pengelola-ip:'.$request->ip();
        foreach ([[$kunci, 5], [$kunciIp, self::MAKS_PER_IP]] as [$k, $maks]) {
            if (RateLimiter::tooManyAttempts($k, $maks)) {
                throw ValidationException::withMessages([
                    'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($k).' detik.',
                ]);
            }
        }

        $guard = Auth::guard('pengelola');
        if (! $guard->validate($data)) {
            RateLimiter::hit($kunci, 60);
            RateLimiter::hit($kunciIp, 600);

            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        RateLimiter::clear($kunci);
        /** @var Pengelola $akun */
        $akun = $guard->getLastAttempted();

        // Password benar: minta kode authenticator sebelum benar-benar masuk.
        if ($akun->pakaiDuaLangkah()) {
            $request->session()->regenerate();
            $request->session()->put(DuaLangkahController::SESI, [
                'id' => $akun->getKey(),
                'sampai' => now()->addMinutes(DuaLangkahController::MENIT)->getTimestamp(),
            ]);

            return redirect()->route('pengelola.login.kode');
        }

        return self::masuk($request, $akun);
    }

    /** Selesaikan login: sesi baru dan catat di log pengelola. */
    public static function masuk(Request $request, Pengelola $akun)
    {
        $request->session()->forget(DuaLangkahController::SESI);
        Auth::guard('pengelola')->login($akun);
        $request->session()->regenerate();
        LogPengelola::catat(LogPengelola::LOGIN);

        return redirect()->intended(route('pengelola.index'));
    }

    public function logout(Request $request)
    {
        Auth::guard('pengelola')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('pengelola.login');
    }
}
