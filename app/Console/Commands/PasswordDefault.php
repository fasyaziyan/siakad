<?php

namespace App\Console\Commands;

use App\Models\Guru;
use App\Models\Siswa;
use App\Support\PasswordAwal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Mencari akun guru dan siswa yang masih memakai password awal lama
 * (nama depan + "123"). Dengan --reset, password akun itu diganti dengan
 * password acak dan daftarnya ditampilkan sekali di terminal.
 */
class PasswordDefault extends Command
{
    protected $signature = 'siakad:password-default {--reset : Ganti password akun yang ditemukan dengan password acak}';

    protected $description = 'Cari akun guru dan siswa yang masih memakai password awal nama depan + 123';

    public function handle(): int
    {
        $baris = [];

        foreach (Guru::all() as $guru) {
            if ($this->masihPasswordLama($guru->nama_guru, $guru->password)) {
                $baris[] = $this->proses($guru, 'Guru', $guru->nama_guru);
            }
        }

        foreach (Siswa::all() as $siswa) {
            if ($this->masihPasswordLama($siswa->nama, $siswa->password)) {
                $baris[] = $this->proses($siswa, 'Siswa', $siswa->nama);
            }
        }

        if ($baris === []) {
            $this->info('Tidak ada akun yang memakai password awal lama.');

            return self::SUCCESS;
        }

        $header = ['Role', 'Nama', 'Email'];
        if ($this->option('reset')) {
            $header[] = 'Password baru';
        }
        $this->table($header, $baris);

        if ($this->option('reset')) {
            $this->warn(count($baris).' password sudah diganti. Daftar ini hanya tampil sekali, catat sebelum menutup terminal.');
        } else {
            $this->warn(count($baris).' akun masih memakai password awal lama. Jalankan dengan --reset untuk menggantinya dengan password acak.');
        }

        return self::SUCCESS;
    }

    private function masihPasswordLama(?string $nama, ?string $hash): bool
    {
        return $nama && $hash && Hash::check(PasswordAwal::polaLama($nama), $hash);
    }

    private function proses(Guru|Siswa $akun, string $role, string $nama): array
    {
        $baris = [$role, $nama, $akun->email];

        if ($this->option('reset')) {
            $password = PasswordAwal::buat();
            $akun->password = Hash::make($password);
            $akun->save();
            $baris[] = $password;
        }

        return $baris;
    }
}
