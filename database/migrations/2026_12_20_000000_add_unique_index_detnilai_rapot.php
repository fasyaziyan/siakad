<?php

use App\Support\BarisGanda;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unique index komposit:
 * - detnilai (nisn, id_mapel, id_kuri): satu nilai per siswa, mapel dan kurikulum.
 * - rapot (nisn, id_kelas, id_kuri): satu rapot per siswa, kelas dan kurikulum.
 *
 * Tanpa index ini, dua request yang jalan bersamaan bisa membuat baris ganda
 * lewat updateOrCreate, dan rapot menghitung nilai dua kali.
 *
 * Kalau database sudah punya baris ganda, migration ini berhenti sebelum
 * mengubah apa pun. Lihat dan bereskan dulu dengan `php artisan siakad:baris-ganda`.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ganda = array_filter(BarisGanda::ringkasan());

        if ($ganda !== []) {
            $rincian = collect($ganda)->map(fn ($jumlah, $tabel) => "$tabel: $jumlah kelompok")->implode(', ');

            throw new RuntimeException(
                "Unique index belum bisa dipasang karena masih ada baris ganda ($rincian). ".
                'Jalankan `php artisan siakad:baris-ganda` untuk melihatnya, lalu `php artisan siakad:baris-ganda --hapus` '.
                'untuk membereskannya, kemudian ulangi `php artisan migrate`. Belum ada yang diubah di database.'
            );
        }

        foreach (array_keys(BarisGanda::KUNCI) as $tabel) {
            $kolom = BarisGanda::kunci($tabel);
            if (! Schema::hasIndex($tabel, $kolom, 'unique')) {
                Schema::table($tabel, function (Blueprint $table) use ($tabel, $kolom) {
                    $table->unique($kolom, BarisGanda::NAMA_INDEX[$tabel]);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (BarisGanda::NAMA_INDEX as $tabel => $nama) {
            if (! Schema::hasIndex($tabel, $nama)) {
                continue;
            }

            // MySQL/MariaDB memakai unique index ini untuk foreign key nisn
            // (index bawaan foreign key-nya dibuang saat unique dipasang), jadi
            // pasang index nisn biasa dulu supaya unique boleh di-drop.
            // (nisn, atau id_siswa setelah migration ID internal)
            $siswa = BarisGanda::kunci($tabel)[0];
            if (! Schema::hasIndex($tabel, [$siswa])) {
                Schema::table($tabel, function (Blueprint $table) use ($siswa) {
                    $table->index($siswa);
                });
            }

            Schema::table($tabel, function (Blueprint $table) use ($nama) {
                $table->dropUnique($nama);
            });
        }
    }
};
