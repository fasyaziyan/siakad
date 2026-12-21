<?php

namespace App\Support;

use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Foto profil siswa dan guru.
 *
 * Foto disimpan di storage/app/foto/{siswa|guru}/ (SIAKAD_FOTO_FOLDER), di
 * luar folder public, dan hanya dibuka lewat route foto.siswa dan foto.guru
 * yang mengecek login dan sekolah. Dulu foto disimpan di public/img/, yang
 * bisa dibuka siapa pun tanpa login; foto lama di sana dipindah dengan
 * `php artisan siakad:pindah-foto`. Sampai dipindah, foto lama tetap dibaca
 * dari public/img/ supaya tidak hilang.
 *
 * Nama file di kolom foto tidak berubah. default.png berarti tanpa foto.
 */
final class FotoProfil
{
    public const JENIS = ['siswa', 'guru'];

    public const TANPA_FOTO = 'default.png';

    public static function folder(?string $jenis = null): string
    {
        $folder = rtrim((string) (config('siakad.foto.folder') ?: storage_path('app/foto')), '/');

        return $jenis === null ? $folder : $folder.'/'.self::jenis($jenis);
    }

    /** Folder lama di public, hanya dibaca sampai foto dipindah. */
    public static function folderLama(string $jenis): string
    {
        return public_path('img/'.self::jenis($jenis));
    }

    /** Nama file aman (tanpa folder), atau null kalau tidak ada foto. */
    public static function nama(?string $file): ?string
    {
        $file = basename((string) $file);

        return $file === '' || $file === '.' || $file === self::TANPA_FOTO ? null : $file;
    }

    /** Path file foto yang ada di server, di folder baru atau folder lama. */
    public static function path(string $jenis, ?string $file): ?string
    {
        if (($file = self::nama($file)) === null) {
            return null;
        }

        foreach ([self::folder($jenis), self::folderLama($jenis)] as $folder) {
            if (is_file($folder.'/'.$file)) {
                return $folder.'/'.$file;
            }
        }

        return null;
    }

    /** Simpan foto unggahan dengan nama acak, kembalikan nama filenya. */
    public static function simpan(UploadedFile $file, string $jenis): string
    {
        $nama = Str::lower((string) Str::ulid()).'.'.$file->extension();
        File::ensureDirectoryExists(self::folder($jenis), 0750);
        $file->move(self::folder($jenis), $nama);

        return $nama;
    }

    /** Hapus foto dari folder baru dan folder lama. default.png tidak pernah dihapus. */
    public static function hapus(string $jenis, ?string $file): void
    {
        if (($file = self::nama($file)) === null) {
            return;
        }

        foreach ([self::folder($jenis), self::folderLama($jenis)] as $folder) {
            if (is_file($folder.'/'.$file)) {
                @unlink($folder.'/'.$file);
            }
        }
    }

    /** Alamat foto untuk <img>, atau null kalau tidak ada foto. */
    public static function url(Siswa|Guru $akun): ?string
    {
        $jenis = $akun instanceof Siswa ? 'siswa' : 'guru';
        if (self::path($jenis, $akun->foto) === null) {
            return null;
        }

        // v= berganti kalau fotonya diganti, supaya browser tidak memakai foto lama dari cache.
        return route('foto.'.$jenis, [$jenis => $akun->getKey(), 'v' => substr(md5((string) $akun->foto), 0, 8)]);
    }

    private static function jenis(string $jenis): string
    {
        if (! in_array($jenis, self::JENIS, true)) {
            throw new \InvalidArgumentException("Jenis foto tidak dikenal: {$jenis}");
        }

        return $jenis;
    }
}
