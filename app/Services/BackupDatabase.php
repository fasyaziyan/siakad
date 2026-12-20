<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Salinan seluruh database ke satu file .sql.gz (MySQL/MariaDB, lewat
 * mysqldump) atau .sqlite.gz (SQLite). Password database dikirim lewat
 * variabel lingkungan MYSQL_PWD, tidak terlihat di daftar proses.
 */
class BackupDatabase
{
    /** Tulis backup ke folder $folder dan kembalikan path file-nya. */
    public function buat(string $folder): string
    {
        $koneksi = config('database.default');
        $config = config('database.connections.'.$koneksi);

        return match ($config['driver'] ?? null) {
            'mysql', 'mariadb' => $this->mysql($config, $folder.'/database.sql.gz'),
            'sqlite' => $this->sqlite($config, $folder.'/database.sqlite.gz'),
            default => throw new RuntimeException('Backup database belum mendukung driver '.($config['driver'] ?? '?').'.'),
        };
    }

    private function mysql(array $config, string $tujuan): string
    {
        $perintah = [
            config('siakad.backup.mysqldump', 'mysqldump'),
            '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces',
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? 3306),
            '--user='.($config['username'] ?? 'root'),
            '--default-character-set=utf8mb4',
            $config['database'],
        ];
        if (! empty($config['unix_socket'])) {
            $perintah[] = '--socket='.$config['unix_socket'];
        }

        $gz = gzopen($tujuan, 'wb6');
        if ($gz === false) {
            throw new RuntimeException("Tidak bisa menulis {$tujuan}.");
        }

        $galat = '';
        $proses = new Process($perintah, null, ['MYSQL_PWD' => (string) ($config['password'] ?? '')], null, 3600);
        $proses->run(function ($jenis, $isi) use ($gz, &$galat) {
            if ($jenis === Process::OUT) {
                gzwrite($gz, $isi);
            } else {
                $galat .= $isi;
            }
        });
        gzclose($gz);

        if (! $proses->isSuccessful()) {
            @unlink($tujuan);
            throw new RuntimeException('mysqldump gagal: '.trim(mb_substr($galat, 0, 500)));
        }

        return $tujuan;
    }

    private function sqlite(array $config, string $tujuan): string
    {
        $sumber = $config['database'] ?? '';
        if ($sumber === ':memory:' || ! is_file($sumber)) {
            throw new RuntimeException('Database SQLite di memori tidak bisa di-backup.');
        }

        $baca = fopen($sumber, 'rb');
        $gz = gzopen($tujuan, 'wb6');
        while (! feof($baca)) {
            gzwrite($gz, fread($baca, 1024 * 1024));
        }
        fclose($baca);
        gzclose($gz);

        return $tujuan;
    }
}
