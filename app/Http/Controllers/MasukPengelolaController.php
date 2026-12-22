<?php

namespace App\Http\Controllers;

use App\Models\LogPengelola;
use App\Support\SekolahAktif;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Di alamat sekolah: terima tautan sekali pakai dari halaman pengelola dan
 * login sebagai admin sekolah yang dipilih. Selama itu ada spanduk di atas
 * halaman, dan tombol Selesai mencatat kapan bantuan berakhir.
 */
class MasukPengelolaController extends Controller
{
    public const SESI = 'dibantu_pengelola';

    public function masuk(Request $request, string $token)
    {
        $log = LogPengelola::where('aksi', LogPengelola::MASUK_ADMIN)
            ->where('token_hash', hash('sha256', $token))
            ->where('sekolah_id', SekolahAktif::id())
            ->whereNull('mulai_at')
            ->first();

        if ($log === null || $log->token_berlaku_sampai === null || $log->token_berlaku_sampai->isPast()) {
            abort(403, 'Tautan masuk ini sudah dipakai, kedaluwarsa, atau bukan untuk sekolah ini. Buat tautan baru dari halaman pengelola.');
        }

        // User dicari lewat SekolahScope: hanya admin sekolah yang sedang dibuka.
        $admin = User::findOrFail($log->user_id);

        // Tandai dipakai dulu supaya tautan yang sama tidak bisa dipakai dua kali.
        $dipakai = LogPengelola::whereKey($log->getKey())->whereNull('mulai_at')
            ->update(['mulai_at' => now(), 'token_hash' => null]);
        if ($dipakai !== 1) {
            abort(403, 'Tautan masuk ini sudah dipakai.');
        }

        foreach (['user', 'guru', 'siswa', 'ortu'] as $guard) {
            Auth::guard($guard)->logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Auth::guard('user')->login($admin);
        \App\Support\SidikSandi::simpan($request, 'user', $admin);
        $request->session()->put(self::SESI, $log->getKey());

        return redirect('/dashboard');
    }

    public function selesai(Request $request)
    {
        self::catatSelesai($request);

        Auth::guard('user')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->away(self::urlPengelola());
    }

    /** Catat akhir bantuan kalau sesi ini dibuka lewat halaman pengelola. */
    public static function catatSelesai(Request $request): void
    {
        $id = $request->session()->pull(self::SESI);
        if ($id !== null) {
            LogPengelola::whereKey($id)->whereNull('selesai_at')->update(['selesai_at' => now()]);
        }
    }

    public static function urlPengelola(): string
    {
        $host = config('siakad.host_pengelola');

        return $host ? request()->getScheme().'://'.$host.'/pengelola' : url('/pengelola');
    }
}
