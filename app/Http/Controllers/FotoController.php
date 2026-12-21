<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Support\FotoProfil;
use App\User;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Foto profil siswa dan guru, hanya untuk akun sekolah yang sama yang boleh
 * melihat orangnya. Siswa dan guru dicari lewat route model binding, jadi
 * foto sekolah lain membalas 404.
 */
class FotoController extends Controller
{
    public function siswa(Siswa $siswa): BinaryFileResponse
    {
        // Akun dari guard yang dipilih middleware role.
        $akun = Auth::user();
        $boleh = match (true) {
            $akun instanceof User => true,
            $akun instanceof Guru => $akun->can('wali', $siswa),
            $akun instanceof Siswa => (string) $akun->getKey() === (string) $siswa->getKey(),
            $akun instanceof OrangTua => $akun->anak()->whereKey($siswa->getKey())->exists(),
            default => false,
        };
        abort_unless($boleh, 403);

        return $this->kirim(FotoProfil::path('siswa', $siswa->foto));
    }

    public function guru(Guru $guru): BinaryFileResponse
    {
        $akun = Auth::user();
        $boleh = $akun instanceof User
            || ($akun instanceof Guru && (string) $akun->getKey() === (string) $guru->getKey());
        abort_unless($boleh, 403);

        return $this->kirim(FotoProfil::path('guru', $guru->foto));
    }

    private function kirim(?string $path): BinaryFileResponse
    {
        abort_if($path === null, 404);

        // Hanya browser pengguna yang boleh menyimpan foto ini, bukan proxy atau CDN.
        return response()->file($path, ['X-Content-Type-Options' => 'nosniff'])
            ->setPrivate()->setMaxAge(86400);
    }
}
