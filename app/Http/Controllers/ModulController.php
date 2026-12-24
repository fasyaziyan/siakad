<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiOrtu;
use App\Support\ModulSekolah;
use App\Support\Paket;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;

/** Modul tambahan yang dipakai sekolah (admin). */
class ModulController extends Controller
{
    public function edit()
    {
        $modul = ModulSekolah::untuk();
        $ringkasanNotifikasi = $modul->pakai('notifikasi') && $modul->pakai('ortu')
            ? app(NotifikasiOrtu::class)->ringkasan(SekolahAktif::get())
            : null;

        $sekolah = SekolahAktif::get();

        return view('modul.edit', compact('modul', 'ringkasanNotifikasi', 'sekolah'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'modul' => 'array',
            'modul.*' => 'boolean',
        ]);

        $sekolah = SekolahAktif::get();

        // Kotak yang tidak dicentang tidak terkirim: dianggap mati. Modul di luar
        // paket tidak disentuh, supaya pilihannya kembali kalau paketnya naik.
        $isi = [];
        foreach (array_keys(ModulSekolah::MODUL) as $modul) {
            if (Paket::termasuk($modul, $sekolah)) {
                $isi[$modul] = (bool) ($data['modul'][$modul] ?? false);
            }
        }
        ModulSekolah::simpan($sekolah, $isi);

        return redirect()->route('modul.edit')->with('success', 'Modul sekolah disimpan.');
    }
}
