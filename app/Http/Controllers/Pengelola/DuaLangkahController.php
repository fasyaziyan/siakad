<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\LogPengelola;
use App\Models\Pengelola;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi dua langkah pengelola dengan aplikasi authenticator (TOTP):
 *
 * - langkah kedua login: setelah password benar, kode 6 angka dari aplikasi;
 * - Keamanan Akun: pengelola yang belum mengaktifkannya memindai kunci baru
 *   dan mengetik kode pertama. Setelah aktif tidak bisa dimatikan dari
 *   aplikasi; kalau HP hilang, hapus lewat server dengan
 *   `php artisan siakad:pengelola --email=... --reset-dua-langkah`.
 */
class DuaLangkahController extends Controller
{
    /** Kunci sesi akun yang sudah lolos password dan menunggu kode. */
    public const SESI = 'pengelola_dua_langkah';

    /** Kunci sesi kunci rahasia yang sedang disiapkan. */
    public const SESI_BARU = 'pengelola_dua_langkah_baru';

    /** Batas waktu mengetik kode setelah password benar. */
    public const MENIT = 5;

    public function kode(Request $request)
    {
        if ($this->akunMenunggu($request) === null) {
            return redirect()->route('pengelola.login');
        }

        return view('pengelola.kode');
    }

    public function cekKode(Request $request)
    {
        $akun = $this->akunMenunggu($request);
        if ($akun === null) {
            return redirect()->route('pengelola.login')
                ->withErrors(['email' => 'Waktu mengetik kode habis. Login lagi.']);
        }

        $request->validate(['kode' => 'required|string'], ['kode.required' => 'Ketik kode 6 angka dari aplikasi authenticator.']);

        $kunci = 'kode-pengelola:'.$akun->getKey().'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'kode' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        if (! $akun->cekKodeDuaLangkah((string) $request->input('kode'))) {
            RateLimiter::hit($kunci, 60);

            throw ValidationException::withMessages(['kode' => 'Kode salah atau sudah dipakai. Ketik kode yang sedang tampil di aplikasi.']);
        }

        RateLimiter::clear($kunci);

        return LoginController::masuk($request, $akun);
    }

    /** Keamanan Akun: status, atau kunci baru untuk mengaktifkan. */
    public function atur(Request $request)
    {
        /** @var Pengelola $akun */
        $akun = Auth::guard('pengelola')->user();

        $rahasia = null;
        if (! $akun->pakaiDuaLangkah()) {
            $rahasia = $request->session()->get(self::SESI_BARU);
            if (! is_string($rahasia) || $rahasia === '') {
                $rahasia = Totp::rahasiaBaru();
                $request->session()->put(self::SESI_BARU, $rahasia);
            }
        }

        return view('pengelola.keamanan', [
            'akun' => $akun,
            'rahasia' => $rahasia,
            'uri' => $rahasia ? Totp::uri($rahasia, $akun->email) : null,
        ]);
    }

    public function aktifkan(Request $request)
    {
        /** @var Pengelola $akun */
        $akun = Auth::guard('pengelola')->user();
        if ($akun->pakaiDuaLangkah()) {
            return redirect()->route('pengelola.keamanan');
        }

        $request->validate(['kode' => 'required|string'], ['kode.required' => 'Ketik kode 6 angka dari aplikasi authenticator.']);

        $kunci = 'aktifkan-dua-langkah:'.$akun->getKey();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'kode' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.',
            ]);
        }

        $rahasia = (string) $request->session()->get(self::SESI_BARU, '');
        $langkah = $rahasia === '' ? null : Totp::cek($rahasia, (string) $request->input('kode'));
        if ($langkah === null) {
            RateLimiter::hit($kunci, 60);

            throw ValidationException::withMessages(['kode' => 'Kode salah. Pastikan kunci sudah dimasukkan ke aplikasi dan jam HP tepat.']);
        }

        RateLimiter::clear($kunci);
        $akun->aktifkanDuaLangkah($rahasia, $langkah);
        $request->session()->forget(self::SESI_BARU);
        LogPengelola::catat(LogPengelola::DUA_LANGKAH);

        return redirect()->route('pengelola.index')->with('success', 'Verifikasi dua langkah aktif. Login berikutnya meminta kode dari aplikasi authenticator.');
    }

    /** Akun yang sudah lolos password dan masih dalam batas waktu. */
    private function akunMenunggu(Request $request): ?Pengelola
    {
        $sesi = $request->session()->get(self::SESI);
        if (! is_array($sesi) || ($sesi['sampai'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::SESI);

            return null;
        }

        $akun = Pengelola::find($sesi['id'] ?? null);

        return $akun?->pakaiDuaLangkah() ? $akun : null;
    }
}
