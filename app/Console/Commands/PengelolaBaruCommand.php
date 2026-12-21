<?php

namespace App\Console\Commands;

use App\Models\Pengelola;
use App\Support\PasswordAwal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Buat akun pengelola siakad (super admin), atau buat password baru untuk
 * akun yang sudah ada dengan --password-baru. Password dibuat acak dan
 * ditampilkan sekali di terminal. Akun pengelola hanya dibuat dari sini.
 *
 * --reset-dua-langkah menghapus verifikasi dua langkah akun itu (misalnya HP
 * hilang). Saat login berikutnya pengelola diminta mengaktifkannya lagi.
 */
class PengelolaBaruCommand extends Command
{
    protected $signature = 'siakad:pengelola
        {--nama= : Nama pengelola}
        {--email= : Email login pengelola}
        {--password-baru : Buat password baru untuk akun yang sudah ada}
        {--reset-dua-langkah : Hapus verifikasi dua langkah akun yang sudah ada}';

    protected $description = 'Buat akun pengelola siakad (super admin) atau password barunya';

    public function handle(): int
    {
        $email = $this->option('email') ?? $this->ask('Email login pengelola');
        $pengelola = Pengelola::where('email', $email)->first();

        if ($this->option('reset-dua-langkah')) {
            if ($pengelola === null) {
                $this->error("Belum ada pengelola dengan email {$email}.");

                return self::FAILURE;
            }

            $pengelola->hapusDuaLangkah();
            $pengelola->setRememberToken(Str::random(60));
            $pengelola->save();
            $this->info('Verifikasi dua langkah dihapus. Saat login berikutnya, pengelola diminta mengaktifkannya lagi dengan kunci baru.');

            return self::SUCCESS;
        }

        if ($this->option('password-baru')) {
            if ($pengelola === null) {
                $this->error("Belum ada pengelola dengan email {$email}.");

                return self::FAILURE;
            }

            return $this->tampilkan($pengelola, $this->gantiPassword($pengelola), 'Password baru dibuat. Password lama tidak berlaku lagi.');
        }

        if ($pengelola !== null) {
            $this->error("Pengelola {$email} sudah ada. Pakai --password-baru kalau lupa password.");

            return self::FAILURE;
        }

        $data = ['nama' => $this->option('nama') ?? $this->ask('Nama pengelola'), 'email' => $email];
        $validator = Validator::make($data, [
            'nama' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:pengelola,email',
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $pengelola = new Pengelola(['nama' => $data['nama'], 'email' => $data['email']]);

        return $this->tampilkan($pengelola, $this->gantiPassword($pengelola), 'Akun pengelola dibuat.');
    }

    private function gantiPassword(Pengelola $pengelola): string
    {
        // Lebih panjang dari password awal guru dan siswa: akun ini membuka semua sekolah.
        $password = PasswordAwal::buat().Str::password(6, symbols: false);
        $pengelola->password = Hash::make($password);
        $pengelola->setRememberToken(Str::random(60));
        $pengelola->save();

        return $password;
    }

    private function tampilkan(Pengelola $pengelola, string $password, string $judul): int
    {
        $this->info($judul);
        $this->table(['', ''], [
            ['Halaman', config('siakad.host_pengelola') ? config('siakad.host_pengelola').'/pengelola' : '/pengelola'],
            ['Email', $pengelola->email],
            ['Password', $password],
        ]);
        $this->line('Password ini hanya ditampilkan sekali. Simpan di pengelola password.');

        return self::SUCCESS;
    }
}
