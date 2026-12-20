<?php

namespace App\Console\Commands;

use App\Models\Scopes\SekolahScope;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\Guru;
use Illuminate\Console\Command;

/**
 * Daftar sekolah dengan alamat, status dan jumlah guru dan siswa aktifnya.
 */
class DaftarSekolahCommand extends Command
{
    protected $signature = 'siakad:sekolah';

    protected $description = 'Daftar sekolah di siakad';

    public function handle(): int
    {
        $sekolah = Sekolah::orderBy('id')->get();
        if ($sekolah->isEmpty()) {
            $this->info('Belum ada sekolah. Tambah dengan php artisan siakad:sekolah-baru.');

            return self::SUCCESS;
        }

        $guru = Guru::withoutGlobalScope(SekolahScope::class)->groupBy('sekolah_id')->selectRaw('sekolah_id, COUNT(*) as jumlah')->pluck('jumlah', 'sekolah_id');
        $siswa = Siswa::withoutGlobalScope(SekolahScope::class)->aktif()->groupBy('sekolah_id')->selectRaw('sekolah_id, COUNT(*) as jumlah')->pluck('jumlah', 'sekolah_id');
        $domain = config('siakad.domain');

        $this->table(['ID', 'Nama', 'Alamat', 'Aktif', 'Guru', 'Siswa aktif'], $sekolah->map(fn (Sekolah $s) => [
            $s->id,
            $s->nama,
            collect([$domain ? $s->slug.'.'.$domain : null, $s->domain])->filter()->implode(', ') ?: '(slug '.$s->slug.')',
            $s->aktif ? 'ya' : 'tidak',
            (int) ($guru[$s->id] ?? 0),
            (int) ($siswa[$s->id] ?? 0),
        ])->all());

        return self::SUCCESS;
    }
}
