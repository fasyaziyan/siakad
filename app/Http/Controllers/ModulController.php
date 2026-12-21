<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiOrtu;
use App\Support\ModulSekolah;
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

        return view('modul.edit', compact('modul', 'ringkasanNotifikasi'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'modul' => 'array',
            'modul.*' => 'boolean',
        ]);

        // Kotak yang tidak dicentang tidak terkirim: dianggap mati.
        $isi = [];
        foreach (array_keys(ModulSekolah::MODUL) as $modul) {
            $isi[$modul] = (bool) ($data['modul'][$modul] ?? false);
        }
        ModulSekolah::simpan(SekolahAktif::get(), $isi);

        return redirect()->route('modul.edit')->with('success', 'Modul sekolah disimpan.');
    }
}
