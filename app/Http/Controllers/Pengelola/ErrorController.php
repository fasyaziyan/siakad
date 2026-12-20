<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\LogError;
use Illuminate\Http\Request;

/**
 * Menu Error di halaman pengelola: error aplikasi dari semua sekolah,
 * digabung per hari, dengan jumlah kejadian. Pengelola menandai yang sudah
 * ditangani sebagai selesai; kalau terjadi lagi, tandanya hilang.
 */
class ErrorController extends Controller
{
    public function index(Request $request)
    {
        $semua = $request->boolean('semua');

        return view('pengelola.error', [
            'error' => LogError::with('sekolah')
                ->when(! $semua, fn ($q) => $q->whereNull('selesai_at'))
                ->latest('terakhir_at')->latest('id')
                ->paginate(50)->withQueryString(),
            'semua' => $semua,
            'hari' => LogError::HARI,
        ]);
    }

    public function selesai(LogError $error)
    {
        $error->forceFill(['selesai_at' => now()])->save();

        return back()->with('success', 'Error ditandai selesai.');
    }

    public function selesaiSemua()
    {
        $jumlah = LogError::whereNull('selesai_at')->update(['selesai_at' => now()]);

        return back()->with('success', "{$jumlah} error ditandai selesai.");
    }
}
