<?php

namespace App\Support;

use App\Models\Sekolah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Logo dan warna satu sekolah, dari sekolah.pengaturan['tampilan']:
 *
 * - logo: nama file di folder logo ({SIAKAD_FOTO_FOLDER}/logo). Tampil di
 *   menu, halaman login, tab browser, rapor dan kuitansi. Tanpa logo dipakai
 *   Sekolah::logo() bawaan, dan cetakan tidak memakai gambar.
 * - warna: salah satu WARNA. Pilihannya tetap, bukan warna bebas, supaya
 *   tulisan putih di tombol selalu terbaca.
 */
final class TampilanSekolah
{
    public const WARNA_BAWAAN = 'hijau';

    /**
     * Warna utama, tiga warna latar halaman login dan sambutan (gelap ke
     * terang), dan nama yang ditampilkan. Hijau sama dengan tema di app.css.
     */
    public const WARNA = [
        'hijau' => ['nama' => 'Hijau', 'utama' => '#00854a', 'latar' => ['#047857', '#059669', '#14b8a6']],
        'toska' => ['nama' => 'Toska', 'utama' => '#0f766e', 'latar' => ['#115e59', '#0f766e', '#0891b2']],
        'biru' => ['nama' => 'Biru', 'utama' => '#1d4ed8', 'latar' => ['#1e40af', '#1d4ed8', '#0284c7']],
        'biru_tua' => ['nama' => 'Biru tua', 'utama' => '#1e3a5f', 'latar' => ['#172554', '#1e3a5f', '#33608f']],
        'ungu' => ['nama' => 'Ungu', 'utama' => '#6d28d9', 'latar' => ['#5b21b6', '#6d28d9', '#a855f7']],
        'marun' => ['nama' => 'Marun', 'utama' => '#881337', 'latar' => ['#6b0f2b', '#881337', '#be3455']],
        'jingga' => ['nama' => 'Jingga', 'utama' => '#b45309', 'latar' => ['#92400e', '#b45309', '#d97706']],
    ];

    /** Sisi terpanjang logo yang disimpan, dalam piksel. */
    private const UKURAN_LOGO = 400;

    private function __construct(private readonly array $data)
    {
    }

    /** Tampilan sekolah itu; tanpa sekolah: sekolah aktif. */
    public static function untuk(?Sekolah $sekolah = null): self
    {
        $sekolah ??= SekolahAktif::get();

        return new self((array) ($sekolah?->pengaturan['tampilan'] ?? []));
    }

    public function warna(): string
    {
        $warna = $this->data['warna'] ?? null;

        return is_string($warna) && isset(self::WARNA[$warna]) ? $warna : self::WARNA_BAWAAN;
    }

    public function warnaUtama(): string
    {
        return self::WARNA[$this->warna()]['utama'];
    }

    /** Variabel CSS untuk <style> di halaman, atau null untuk warna bawaan. */
    public function css(): ?string
    {
        if ($this->warna() === self::WARNA_BAWAAN) {
            return null;
        }

        [$gelap, $tengah, $terang] = self::WARNA[$this->warna()]['latar'];

        return "[data-theme='siakad']{--color-primary:{$this->warnaUtama()};--color-primary-content:#fff;"
            ."--latar-gelap:{$gelap};--latar-tengah:{$tengah};--latar-terang:{$terang}}";
    }

    /** Path file logo di server, atau null kalau belum diunggah. */
    public function pathLogo(): ?string
    {
        $file = basename((string) ($this->data['logo'] ?? ''));
        $path = self::folder().'/'.$file;

        return $file !== '' && is_file($path) ? $path : null;
    }

    /** Alamat logo untuk halaman; berganti kalau logonya diganti. */
    public function urlLogo(): ?string
    {
        return $this->pathLogo() === null ? null
            : route('sekolah.logo', ['v' => substr(md5((string) $this->data['logo']), 0, 8)]);
    }

    /** Logo sebagai data URI untuk PDF. */
    public function logoCetak(): ?string
    {
        $path = $this->pathLogo();

        return $path === null ? null : 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
    }

    public static function simpanWarna(Sekolah $sekolah, string $warna): void
    {
        self::simpan($sekolah, ['warna' => $warna]);
    }

    /** Simpan logo baru dan hapus logo lama. */
    public static function simpanLogo(Sekolah $sekolah, UploadedFile $file): void
    {
        $nama = Str::lower((string) Str::ulid()).'.png';
        File::ensureDirectoryExists(self::folder(), 0750);
        self::tulisPng($file, self::folder().'/'.$nama);

        $lama = self::untuk($sekolah)->pathLogo();
        self::simpan($sekolah, ['logo' => $nama]);
        self::buang($lama);
    }

    public static function hapusLogo(Sekolah $sekolah): void
    {
        $lama = self::untuk($sekolah)->pathLogo();
        self::simpan($sekolah, ['logo' => null]);
        self::buang($lama);
    }

    public static function folder(): string
    {
        return FotoProfil::folder().'/logo';
    }

    private static function simpan(Sekolah $sekolah, array $data): void
    {
        $pengaturan = $sekolah->pengaturan ?? [];
        $pengaturan['tampilan'] = array_filter(
            array_merge((array) ($pengaturan['tampilan'] ?? []), $data),
            fn ($nilai) => $nilai !== null,
        );
        $sekolah->forceFill(['pengaturan' => $pengaturan])->save();
    }

    private static function buang(?string $path): void
    {
        if ($path !== null) {
            @unlink($path);
        }
    }

    /**
     * Gambar ditulis ulang sebagai PNG kecil. Data lain di file unggahan
     * (lokasi foto, isi tersembunyi) tidak ikut tersimpan, dan PDF tetap ringan.
     */
    private static function tulisPng(UploadedFile $file, string $tujuan): void
    {
        $asal = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($asal === false) {
            throw new RuntimeException('Logo tidak bisa dibaca.');
        }

        [$lebar, $tinggi] = [imagesx($asal), imagesy($asal)];
        $skala = min(1, self::UKURAN_LOGO / max($lebar, $tinggi));
        [$w, $h] = [max(1, (int) round($lebar * $skala)), max(1, (int) round($tinggi * $skala))];

        $hasil = imagecreatetruecolor($w, $h);
        imagealphablending($hasil, false);
        imagesavealpha($hasil, true);
        imagefill($hasil, 0, 0, imagecolorallocatealpha($hasil, 255, 255, 255, 127));
        imagecopyresampled($hasil, $asal, 0, 0, 0, 0, $w, $h, $lebar, $tinggi);

        if (! imagepng($hasil, $tujuan, 9)) {
            throw new RuntimeException('Logo tidak bisa disimpan.');
        }
    }
}
