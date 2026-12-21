<?php

namespace App\Http\Controllers;

use App\Support\SekolahAktif;
use Illuminate\Support\Str;

/**
 * Kebijakan privasi (UU PDP) di /privasi, untuk orang tua, siswa, guru dan
 * calon sekolah. Isinya dari resources/privasi.md, dengan nama sekolah dan
 * data penyedia dari .env.
 *
 * Teks ini templat yang perlu diperiksa ahli hukum. Halamannya baru terbit,
 * dan tautannya baru muncul di halaman login dan halaman produk, setelah
 * SIAKAD_PRIVASI_TERBIT=true. Sebelum itu pengelola bisa melihat
 * pratinjaunya di /pengelola/privasi.
 */
class PrivasiController extends Controller
{
    public static function terbit(): bool
    {
        return (bool) config('siakad.privasi.terbit');
    }

    public function __invoke()
    {
        abort_unless(self::terbit(), 404);

        return view('privasi', ['isi' => self::isi(SekolahAktif::get()?->nama), 'pratinjau' => false]);
    }

    /** Pratinjau untuk pengelola, juga sebelum terbit. */
    public function pratinjau()
    {
        return view('privasi', ['isi' => self::isi(null), 'pratinjau' => true]);
    }

    /** Isi kebijakan dalam HTML. */
    public static function isi(?string $sekolah): string
    {
        $path = resource_path('privasi.md');
        $produk = (string) (config('siakad.produk.nama') ?: 'Siakad');
        $penyedia = (string) (config('siakad.penagih.nama') ?: $produk);
        $kontak = collect([
            $penyedia,
            config('siakad.produk.email'),
            config('siakad.penagih.kontak'),
            config('siakad.penagih.alamat'),
        ])->map(fn ($v) => trim((string) $v))->filter()->unique()->implode(', ');
        $tanggal = config('siakad.privasi.tanggal');

        $teks = strtr(is_file($path) ? (string) file_get_contents($path) : '', [
            ':produk' => $produk,
            ':penyedia' => $penyedia,
            ':sekolah' => $sekolah ?: 'sekolah',
            ':kontak' => $kontak.'.',
            ':tanggal' => $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('j F Y') : '-',
            ':hari_cadangan' => (string) max((int) config('siakad.backup.hari', 14), (int) config('siakad.backup.luar_hari', 30)),
        ]);

        return Str::markdown($teks, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
