<?php

namespace App\Console\Commands;

use App\Models\Sekolah;
use App\Services\BuatSekolah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Tambah sekolah baru beserta akun admin pertamanya. Password admin dibuat
 * acak dan ditampilkan sekali di terminal. Sama dengan tombol Tambah sekolah
 * di halaman pengelola (/pengelola).
 */
class SekolahBaruCommand extends Command
{
    protected $signature = 'siakad:sekolah-baru
        {--nama= : Nama sekolah, misalnya "SMP Negeri 1 Kandat"}
        {--slug= : Subdomain sekolah: huruf kecil, angka dan tanda minus}
        {--jenjang= : sd, smp, sma atau smk}
        {--naungan= : kemendikdasmen atau kemenag}
        {--admin-nama= : Nama admin sekolah}
        {--admin-email= : Email login admin sekolah}';

    protected $description = 'Tambah sekolah baru dan akun admin pertamanya';

    public function handle(): int
    {
        $data = [
            'nama' => $this->option('nama') ?? $this->ask('Nama sekolah'),
            'slug' => $this->option('slug') ?? $this->ask('Subdomain (slug), misalnya smpn1kandat'),
            'jenjang' => $this->option('jenjang') ?? $this->choice('Jenjang', array_keys(Sekolah::JENJANG)),
            'naungan' => $this->option('naungan') ?? $this->choice('Naungan', array_keys(Sekolah::NAUNGAN)),
            'admin_nama' => $this->option('admin-nama') ?? $this->ask('Nama admin sekolah'),
            'admin_email' => $this->option('admin-email') ?? $this->ask('Email login admin sekolah'),
        ];

        $validator = Validator::make($data, BuatSekolah::aturan(), BuatSekolah::pesan());

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $sekolahSebelumnya = Sekolah::count();
        [$sekolah, , $password] = app(BuatSekolah::class)->buat($data);

        $this->info("Sekolah {$sekolah->nama} dibuat.");
        $this->table(['', ''], [
            ['Alamat', config('siakad.domain') ? $sekolah->slug.'.'.config('siakad.domain') : '(atur SIAKAD_DOMAIN atau domain sekolah)'],
            ['Email admin', $data['admin_email']],
            ['Password admin', $password],
        ]);
        $this->line('Password ini hanya ditampilkan sekali. Minta admin sekolah menggantinya setelah login.');

        if ($sekolahSebelumnya === 1 && ! config('siakad.sekolah_bawaan')) {
            $this->warn('Sekarang ada lebih dari satu sekolah. Alamat yang bukan subdomain sekolah tidak lagi membuka sekolah pertama. '
                .'Atur SIAKAD_SEKOLAH_BAWAAN di .env (misalnya slug sekolah pertama) supaya alamat lama tetap terbuka.');
        }

        return self::SUCCESS;
    }
}
