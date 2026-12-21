<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Support\AksesLulus;
use App\Support\ModulSekolah;
use App\Support\NomorHp;
use App\Support\SekolahAktif;
use App\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Login semua peran dari satu form di sekolah yang sedang dibuka:
 *
 * - dengan email: admin, lalu siswa, lalu guru (seperti dulu);
 * - tanpa @: NISN siswa atau NIP guru, karena banyak siswa tidak punya email.
 *
 * Guru nonaktif tidak bisa login. Siswa lulus atau keluar hanya bisa login
 * selama masa akses rapor sekolah, dan hanya untuk membuka rapornya
 * (AksesLulus, EnsureSiswaAktif). Percobaan yang salah dibatasi 5 kali per
 * menit untuk tiap akun dan alamat IP, dan SIAKAD_LOGIN_BATAS_IP kali
 * (bawaan 50) per 10 menit untuk tiap alamat IP, supaya password tidak bisa
 * ditebak ke banyak NISN dari satu komputer.
 */
class LoginController extends Controller
{
    public const MAKS_PERCOBAAN = 5;

    public function postLogin(Request $request)
    {
        $login = trim((string) $request->input('login', $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($login === '' || $password === '') {
            return redirect('/')->withInput(['login' => $login])->with('error', 'Isi email, NISN atau NIP, dan password.');
        }

        $kunci = 'login:'.SekolahAktif::id().'|'.mb_strtolower($login).'|'.$request->ip();
        $kunciIp = 'login-ip:'.$request->ip();
        foreach ([[$kunci, self::MAKS_PERCOBAAN], [$kunciIp, self::maksPerIp()]] as [$k, $maks]) {
            if (RateLimiter::tooManyAttempts($k, $maks)) {
                return redirect('/')->withInput(['login' => $login])
                    ->with('error', 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($k).' detik.');
            }
        }

        $nonaktif = null;
        foreach ($this->calon($login) as [$guard, $kolom, $nilai]) {
            $creds = [$kolom => $nilai, 'password' => $password];
            if (! Auth::guard($guard)->validate($creds)) {
                continue;
            }

            $akun = Auth::guard($guard)->getLastAttempted();
            if ($alasan = $this->alasanNonaktif($akun)) {
                $nonaktif ??= $alasan;

                continue;
            }

            RateLimiter::clear($kunci);
            $request->session()->regenerate();
            Auth::guard($guard)->login($akun);
            \App\Support\SidikSandi::simpan($request, $guard, $akun);

            if ($akun instanceof OrangTua) {
                $akun->forceFill(['terakhir_login_at' => now()])->save();
            }
            if ($akun instanceof Siswa && ! $akun->isAktif()) {
                return redirect()->route('siswa.index_rapot');
            }

            return redirect(self::beranda($guard));
        }

        RateLimiter::hit($kunci, 60);
        RateLimiter::hit($kunciIp, 600);

        if ($nonaktif !== null) {
            return redirect('/')->with('nonaktif', $nonaktif);
        }

        return redirect('/')->withInput(['login' => $login])->with('error', ModulSekolah::nyala('ortu')
            ? 'Email, NISN, NIP atau nomor HP, atau password salah.'
            : 'Email, NISN atau NIP, atau password salah.');
    }

    /**
     * Batas percobaan salah per alamat IP dalam 10 menit. Satu lab komputer
     * sekolah biasanya keluar lewat satu IP, jadi jangan terlalu kecil.
     */
    public static function maksPerIp(): int
    {
        return max(10, (int) config('siakad.login.batas_ip', 50));
    }

    /** Halaman pertama setelah login. */
    public static function beranda(string $guard): string
    {
        return match ($guard) {
            'siswa' => '/dashboard2',
            'ortu' => '/ortu',
            default => '/dashboard',
        };
    }

    /**
     * Guard dan kolom yang dicoba, berurutan.
     *
     * Orang tua (nomor HP) hanya di sekolah yang menyalakan modul ortu.
     *
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function calon(string $login): array
    {
        if (str_contains($login, '@')) {
            return [['user', 'email', $login], ['siswa', 'email', $login], ['guru', 'email', $login]];
        }

        $calon = [['siswa', 'nisn', $login], ['guru', 'nip', $login]];
        if (ModulSekolah::nyala('ortu') && ($hp = NomorHp::normalkan($login)) !== null) {
            $calon[] = ['ortu', 'telepon', $hp];
        }

        return $calon;
    }

    private function alasanNonaktif(Authenticatable $akun): ?string
    {
        if ($akun instanceof Siswa && ! $akun->isAktif() && ! AksesLulus::berlaku($akun)) {
            return 'Akun siswa ini sudah tidak aktif karena lulus atau keluar. Untuk rapot, hubungi wali kelas atau admin sekolah.';
        }
        if ($akun instanceof Guru && ! $akun->aktif) {
            return 'Akun guru ini sudah dinonaktifkan. Hubungi admin sekolah.';
        }
        if ($akun instanceof OrangTua && ! $akun->aktif) {
            return 'Akun orang tua ini sudah dinonaktifkan. Hubungi admin sekolah.';
        }

        return null;
    }

    public function logout(Request $request)
    {
        // Pengelola yang sedang membantu: catat kapan bantuannya selesai.
        MasukPengelolaController::catatSelesai($request);

        foreach (['user', 'guru', 'siswa', 'ortu'] as $guard) {
            Auth::guard($guard)->logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
