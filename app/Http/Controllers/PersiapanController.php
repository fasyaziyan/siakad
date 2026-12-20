<?php

namespace App\Http\Controllers;

use App\Services\PersiapanSekolah;
use App\Support\SekolahAktif;

/**
 * Halaman Persiapan Sekolah: langkah menyiapkan sekolah baru dari identitas
 * sampai mapel dan guru tiap kelas.
 */
class PersiapanController extends Controller
{
    public function index(PersiapanSekolah $persiapan)
    {
        $sekolah = SekolahAktif::get();
        abort_if($sekolah === null, 404);

        return view('persiapan.index', ['langkah' => $persiapan->langkah($sekolah), 'sekolah' => $sekolah]);
    }

    public function tingkat(PersiapanSekolah $persiapan)
    {
        $jumlah = $persiapan->buatTingkat(SekolahAktif::get());

        return redirect()->route('persiapan.index')->with('success', $jumlah ? "$jumlah tingkat dibuat." : 'Semua tingkat sudah ada.');
    }

    public function katalog(PersiapanSekolah $persiapan)
    {
        $jumlah = $persiapan->isiKatalog(SekolahAktif::get());

        return redirect()->route('persiapan.index')->with('success', $jumlah
            ? "$jumlah mata pelajaran ditambahkan ke katalog. Cek dan sesuaikan di menu Mata Pelajaran."
            : 'Semua mata pelajaran bawaan sudah ada di katalog.');
    }
}
