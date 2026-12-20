<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\LogPengelola;
use App\Models\Sekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Masuk sebagai admin sekolah untuk membantu. Pengelola menulis alasannya,
 * lalu diarahkan ke alamat sekolah dengan tautan sekali pakai yang berlaku
 * beberapa menit (lihat App\Http\Controllers\MasukPengelolaController).
 * Sesi pengelola sendiri tidak pernah dibawa ke alamat sekolah.
 */
class MasukSekolahController extends Controller
{
    public function __invoke(Request $request, Sekolah $sekolah)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('sekolah_id', $sekolah->getKey())],
            'alasan' => 'required|string|min:5|max:255',
        ], [
            'user_id.required' => 'Pilih akun admin yang dipakai.',
            'user_id.exists' => 'Akun admin itu bukan milik sekolah ini.',
            'alasan.required' => 'Tulis alasan masuk, misalnya nomor tiket atau permintaan sekolah.',
            'alasan.min' => 'Alasan terlalu pendek.',
        ]);

        if (! $sekolah->aktif) {
            return back()->withErrors(['alasan' => 'Sekolah ini sedang dihentikan. Aktifkan dulu untuk masuk.']);
        }

        $token = Str::random(64);

        LogPengelola::catat(LogPengelola::MASUK_ADMIN, $sekolah, [
            'user_id' => $data['user_id'],
            'alasan' => $data['alasan'],
            'token_hash' => hash('sha256', $token),
            'token_berlaku_sampai' => now()->addMinutes(LogPengelola::MENIT_TOKEN),
        ]);

        return redirect()->away($sekolah->url('/masuk-pengelola/'.$token));
    }
}
