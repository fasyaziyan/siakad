<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Siakad untuk banyak sekolah dalam satu database.
 *
 * - Tabel sekolah: identitas tiap sekolah (nama, jenjang, naungan, kop dan
 *   kepala sekolah untuk rapor) dan alamat yang membukanya (slug untuk
 *   subdomain, atau domain sendiri).
 * - Kolom sekolah_id (wajib, foreign key ke sekolah) di semua tabel data
 *   sekolah. Aplikasi menyaring semua query dengan kolom ini.
 * - Email admin dan guru unik per sekolah, bukan di seluruh aplikasi.
 *
 * Database yang sudah berisi data (MTs Al Fajar Kandat): migration ini
 * membuat sekolah pertama dengan identitas yang selama ini ditulis di kode
 * (sidebar, login, kop rapor), lalu mengisi sekolah_id semua baris yang ada
 * dengan sekolah itu. Tidak ada baris yang dihapus atau diubah selain kolom
 * baru ini. Database kosong tidak mendapat sekolah apa pun; buat dengan
 * `php artisan siakad:sekolah-baru`.
 */
return new class extends Migration
{
    /** Tabel yang datanya milik satu sekolah. */
    public const TABEL = [
        'users', 'guru', 'siswa', 'kurikulum', 'tingkat', 'kelas', 'mapel', 'detail_kelas', 'detail_guru',
        'kkm', 'rapot', 'detnilai', 'jadwal', 'riwayat_kelas', 'log_kunci_rapot',
    ];

    /** Identitas sekolah pertama, sama dengan teks yang dulu ditulis di view. */
    public const SEKOLAH_PERTAMA = [
        'slug' => 'mtsalfajar',
        'nama' => 'MTs Al Fajar Kandat',
        'jenjang' => 'smp',
        'naungan' => 'kemenag',
        'instansi_induk' => 'KEMENTRIAN AGAMA',
        'yayasan' => 'YAYASAN PENDIDIKAN ISLAM AL FAJAR',
        'alamat' => 'Raya No. 252 B Kandat Kediri',
        'telepon' => '(0354) 411318',
        'kepala_sekolah' => 'INDAH INDIASTUTIK, S.Si',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('sekolah')) {
            Schema::create('sekolah', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 63)->unique();
                $table->string('domain')->nullable()->unique();
                $table->string('nama');
                $table->string('npsn', 20)->nullable();
                $table->string('jenjang', 10);
                $table->string('naungan', 20);
                $table->string('instansi_induk')->nullable();
                $table->string('yayasan')->nullable();
                $table->string('alamat')->nullable();
                $table->string('telepon', 30)->nullable();
                $table->string('email')->nullable();
                $table->string('kepala_sekolah')->nullable();
                $table->string('nip_kepala_sekolah', 30)->nullable();
                $table->json('pengaturan')->nullable();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        $tabel = array_values(array_filter(self::TABEL, fn ($t) => Schema::hasTable($t) && ! Schema::hasColumn($t, 'sekolah_id')));
        if ($tabel === []) {
            return;
        }

        $adaData = collect($tabel)->contains(fn ($t) => DB::table($t)->exists());
        $idSekolah = null;
        if ($adaData) {
            $idSekolah = DB::table('sekolah')->orderBy('id')->value('id')
                ?? DB::table('sekolah')->insertGetId(self::SEKOLAH_PERTAMA + ['aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
        }

        foreach ($tabel as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->unsignedBigInteger('sekolah_id')->nullable();
            });

            if ($idSekolah !== null) {
                DB::table($t)->update(['sekolah_id' => $idSekolah]);
            }

            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->unsignedBigInteger('sekolah_id')->nullable(false)->change();
                $table->index('sekolah_id', $t.'_sekolah_id_index');
                $table->foreign('sekolah_id', $t.'_sekolah_id_foreign')->references('id')->on('sekolah');
            });
        }

        // Email login unik per sekolah: admin dan guru di sekolah lain boleh
        // memakai email yang sama.
        foreach (['users', 'guru'] as $t) {
            if (in_array($t, $tabel, true)) {
                Schema::table($t, function (Blueprint $table) use ($t) {
                    $table->dropUnique($t.'_email_unique');
                    $table->unique(['sekolah_id', 'email'], $t.'_sekolah_id_email_unique');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['users', 'guru'] as $t) {
            if (Schema::hasIndex($t, $t.'_sekolah_id_email_unique')) {
                Schema::table($t, function (Blueprint $table) use ($t) {
                    $table->unique('email', $t.'_email_unique');
                    $table->dropUnique($t.'_sekolah_id_email_unique');
                });
            }
        }

        foreach (array_reverse(self::TABEL) as $t) {
            if (! Schema::hasTable($t) || ! Schema::hasColumn($t, 'sekolah_id')) {
                continue;
            }

            Schema::table($t, function (Blueprint $table) use ($t) {
                // Nama foreign key dari nama kolom: {tabel}_sekolah_id_foreign.
                $table->dropForeign(['sekolah_id']);
            });
            Schema::table($t, function (Blueprint $table) use ($t) {
                $table->dropIndex($t.'_sekolah_id_index');
                $table->dropColumn('sekolah_id');
            });
        }

        Schema::dropIfExists('sekolah');
    }
};
