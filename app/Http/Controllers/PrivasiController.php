<?php

namespace App\Http\Controllers;

use App\Models\LogAkses;
use App\Models\LogPengelola;
use App\Models\Sekolah;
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

        return view('privasi', ['isi' => self::isi(SekolahAktif::get()), 'pratinjau' => false]);
    }

    /** Pratinjau untuk pengelola, juga sebelum terbit. */
    public function pratinjau()
    {
        return view('privasi', ['isi' => self::isi(null), 'pratinjau' => true]);
    }

    /** Isi kebijakan dalam HTML. Tanpa sekolah (halaman produk, pratinjau) kontak sekolahnya umum. */
    public static function isi(?Sekolah $sekolah): string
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
        $kontakSekolah = $sekolah === null
            ? 'hubungi sekolah masing-masing'
            : collect([$sekolah->nama, $sekolah->telepon, $sekolah->email, $sekolah->alamat])
                ->map(fn ($v) => trim((string) $v))->filter()->implode(', ');
        $tanggal = config('siakad.privasi.tanggal');

        $teks = strtr(is_file($path) ? (string) file_get_contents($path) : '', [
            ':produk' => $produk,
            ':penyedia' => $penyedia,
            ':sekolah' => $sekolah?->nama ?: 'sekolah',
            ':kontak_sekolah' => $kontakSekolah.'.',
            ':kontak' => $kontak.'.',
            ':tanggal' => $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->translatedFormat('j F Y') : '-',
            ':hari_cadangan' => (string) max((int) config('siakad.backup.hari', 14), (int) config('siakad.backup.luar_hari', 30)),
            ':hari_log_akses' => (string) LogAkses::hari(),
            ':hari_log_pengelola' => (string) LogPengelola::hari(),
            ':hari_log_server' => (string) max(1, (int) config('siakad.privasi.log_server_hari', 14)),
            ':hosting' => trim((string) config('siakad.privasi.hosting')) ?: 'penyedia hosting yang tertulis di perjanjian dengan sekolah',
            ':email_notifikasi' => config('siakad.notifikasi.email')
                ? 'Email notifikasi dikirim lewat penyedia email yang tertulis di perjanjian dengan sekolah.'
                : 'Email notifikasi tidak dikirim.',
            // Paling sedikit 30 hari, sama dengan Notifikasi::prunable().
            ':hari_notifikasi' => (string) max(30, (int) config('siakad.notifikasi.simpan_hari', 180)),
        ]);

        return Str::markdown($teks, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
