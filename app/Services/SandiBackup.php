<?php

namespace App\Services;

use RuntimeException;

/**
 * Enkripsi file backup sebelum disalin ke luar server.
 *
 * Memakai libsodium secretstream (XChaCha20-Poly1305) per potongan 1 MB,
 * jadi file sebesar apa pun bisa dienkripsi tanpa dimuat ke memori, dan
 * file yang diubah atau terpotong ditolak saat dibuka.
 *
 * Kuncinya SIAKAD_BACKUP_KUNCI (32 byte, base64), sengaja terpisah dari
 * APP_KEY: simpan salinannya di luar server, karena tanpa kunci ini
 * backup di penyimpanan luar tidak bisa dibuka.
 *
 * Format file: "SIAKADBK1\n", header secretstream (24 byte), lalu
 * berulang [panjang potongan 4 byte big-endian][potongan terenkripsi].
 */
class SandiBackup
{
    public const PENANDA = "SIAKADBK1\n";

    private const POTONGAN = 1024 * 1024;

    /** Kunci dari config, atau gagal dengan pesan yang jelas. */
    public static function kunci(?string $teks = null): string
    {
        $teks = trim((string) ($teks ?? config('siakad.backup.kunci')));
        if ($teks === '') {
            throw new RuntimeException('SIAKAD_BACKUP_KUNCI belum diisi. Buat dengan php artisan siakad:backup-kunci.');
        }

        $kunci = base64_decode(preg_replace('/^base64:/', '', $teks), true);
        if ($kunci === false || strlen($kunci) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new RuntimeException('SIAKAD_BACKUP_KUNCI tidak valid. Isinya harus 32 byte dalam base64, buat dengan php artisan siakad:backup-kunci.');
        }

        return $kunci;
    }

    public static function kunciBaru(): string
    {
        return 'base64:'.base64_encode(sodium_crypto_secretstream_xchacha20poly1305_keygen());
    }

    public function enkripsi(string $sumber, string $tujuan, string $kunci): void
    {
        $baca = $this->buka($sumber, 'rb');
        $tulis = $this->buka($tujuan, 'wb');

        try {
            [$keadaan, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($kunci);
            fwrite($tulis, self::PENANDA.$header);

            $potongan = fread($baca, self::POTONGAN);
            do {
                $berikut = feof($baca) ? '' : fread($baca, self::POTONGAN);
                $akhir = $berikut === '' || $berikut === false;
                $sandi = sodium_crypto_secretstream_xchacha20poly1305_push(
                    $keadaan,
                    (string) $potongan,
                    '',
                    $akhir ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE,
                );
                fwrite($tulis, pack('N', strlen($sandi)).$sandi);
                $potongan = $berikut;
            } while (! $akhir);
        } finally {
            fclose($baca);
            fclose($tulis);
        }
    }

    public function dekripsi(string $sumber, string $tujuan, string $kunci): void
    {
        $baca = $this->buka($sumber, 'rb');
        $tulis = $this->buka($tujuan, 'wb');

        try {
            if (fread($baca, strlen(self::PENANDA)) !== self::PENANDA) {
                throw new RuntimeException('Bukan file backup siakad terenkripsi.');
            }
            $header = fread($baca, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (strlen((string) $header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
                throw new RuntimeException('File backup terpotong.');
            }
            $keadaan = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $kunci);

            $selesai = false;
            while (! $selesai) {
                $panjang = fread($baca, 4);
                if (strlen((string) $panjang) !== 4) {
                    throw new RuntimeException('File backup terpotong.');
                }
                $n = unpack('N', $panjang)[1];
                $sandi = $n > 0 ? fread($baca, $n) : '';
                if (strlen((string) $sandi) !== $n) {
                    throw new RuntimeException('File backup terpotong.');
                }

                $hasil = sodium_crypto_secretstream_xchacha20poly1305_pull($keadaan, $sandi);
                if ($hasil === false) {
                    throw new RuntimeException('Kunci salah atau file backup rusak.');
                }
                [$isi, $tag] = $hasil;
                fwrite($tulis, $isi);
                $selesai = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
            }

            if (fread($baca, 1) !== '') {
                throw new RuntimeException('Ada data tambahan setelah akhir file backup.');
            }
        } catch (RuntimeException $e) {
            fclose($tulis);
            @unlink($tujuan);
            throw $e;
        } finally {
            fclose($baca);
            if (is_resource($tulis)) {
                fclose($tulis);
            }
        }
    }

    /** @return resource */
    private function buka(string $path, string $mode)
    {
        $f = @fopen($path, $mode);
        if ($f === false) {
            throw new RuntimeException("Tidak bisa membuka {$path}.");
        }

        return $f;
    }
}
