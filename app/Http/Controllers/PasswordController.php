<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Siswa;
use App\Support\PasswordAwal;
use App\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Ganti password sendiri (admin, guru dan siswa), dan password baru dari
 * admin untuk akun yang lupa password. Password dari admin wajib diganti
 * pemiliknya saat login berikutnya (middleware WajibGantiPassword).
 */
class PasswordController extends Controller
{
    public function edit()
    {
        [$akun] = self::akunLogin();

        return view('akun.password', ['wajib' => (bool) $akun->harus_ganti_password]);
    }

    public function update(Request $request)
    {
        [$akun, $guard] = self::akunLogin();

        $request->validate([
            'password_lama' => ['required', 'current_password:'.$guard],
            'password' => ['required', 'confirmed', Password::min(8), 'different:password_lama'],
        ], [
            'password_lama.required' => 'Password sekarang harus diisi.',
            'password_lama.current_password' => 'Password sekarang salah.',
            'password.required' => 'Password baru harus diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password sekarang.',
        ]);

        $akun->password = Hash::make($request->input('password'));
        $akun->harus_ganti_password = false;
        $akun->setRememberToken(Str::random(60));
        $akun->save();

        $request->session()->regenerate();
        // Sesi ini tetap login; sesi lain akun ini keluar (EnsureRole).
        \App\Support\SidikSandi::simpan($request, $guard, $akun);

        return redirect(LoginController::beranda($guard))->with('success', 'Password berhasil diganti.');
    }

    /** Admin: password baru untuk guru, siswa atau admin lain, ditampilkan sekali. */
    public function resetGuru(Guru $guru)
    {
        return $this->reset($guru, $guru->email ?: $guru->nip);
    }

    public function resetSiswa(Siswa $siswa)
    {
        return $this->reset($siswa, $siswa->nisn ?: $siswa->email);
    }

    public function resetAdmin(User $admin)
    {
        if ($admin->is(Auth::guard('user')->user())) {
            return back()->withErrors(['password' => 'Untuk akunmu sendiri, pakai menu Ganti password.']);
        }

        return $this->reset($admin, $admin->email);
    }

    private function reset(Model $akun, ?string $login)
    {
        $password = PasswordAwal::buat();
        $akun->password = Hash::make($password);
        $akun->harus_ganti_password = true;
        $akun->setRememberToken(Str::random(60));
        $akun->save();

        return back()
            ->with('edit', 'Password baru dibuat. Password lama tidak berlaku lagi.')
            ->with('password_awal', ['email' => (string) $login, 'password' => $password]);
    }

    /**
     * Akun yang sedang login dan guard-nya.
     *
     * @return array{0: Authenticatable&Model, 1: string}
     */
    public static function akunLogin(): array
    {
        foreach (['user', 'guru', 'siswa', 'ortu'] as $guard) {
            if ($akun = Auth::guard($guard)->user()) {
                return [$akun, $guard];
            }
        }

        abort(403);
    }
}
