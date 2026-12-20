<?php

namespace App\Http\Controllers;

use App\Models\Tagihan;
use App\Support\Langganan;
use App\Support\SekolahAktif;

/**
 * Langganan sekolah untuk admin sekolah: status, paket, sampai kapan, tagihan
 * sekolah ini dan cara membayarnya. Hanya baca; tagihan dibuat dan ditandai
 * lunas oleh pengelola siakad.
 */
class LanggananController extends Controller
{
    public function show()
    {
        $sekolah = SekolahAktif::get();

        return view('langganan.show', [
            'sekolah' => $sekolah,
            'langganan' => Langganan::untuk($sekolah),
            'tagihan' => Tagihan::where('sekolah_id', $sekolah->getKey())
                ->where('status', '!=', Tagihan::BATAL)
                ->latest('id')->limit(24)->get(),
            'penagih' => config('siakad.penagih'),
        ]);
    }

    /** Tagihan untuk dicetak atau disimpan sebagai PDF dari browser. */
    public function cetak(int $tagihan)
    {
        $tagihan = Tagihan::where('sekolah_id', SekolahAktif::id())->findOrFail($tagihan);

        return view('tagihan.cetak', ['tagihan' => $tagihan, 'penagih' => config('siakad.penagih')]);
    }
}
