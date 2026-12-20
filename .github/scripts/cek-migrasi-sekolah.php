<?php

/**
 * Bukti di MySQL dan MariaDB bahwa migration multi sekolah memindahkan data
 * lama ke sekolah pertama tanpa kehilangan baris, dan migration ID internal
 * menyalin NISN dan NIP lama, data lama tetap aktif, kolom lama terhapus dan
 * KKM lama jadi kriteria bawaan sekolah, dan rapor lama tercatat terbit
 * (dipakai di CI).
 *
 *   php .github/scripts/cek-migrasi-sekolah.php isi   # data lama, sebelum migration
 *   php artisan migrate --force
 *   php .github/scripts/cek-migrasi-sekolah.php cek   # semua baris milik sekolah pertama
 *
 * Isi database dihapus. Jangan dijalankan di database produksi.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$tabel = ['users', 'guru', 'siswa', 'kurikulum', 'tingkat', 'kelas', 'mapel', 'detail_kelas', 'detail_guru',
    'kkm', 'rapot', 'detnilai', 'jadwal', 'riwayat_kelas', 'log_kunci_rapot'];

function gagal(string $pesan): never
{
    fwrite(STDERR, "GAGAL: $pesan\n");
    exit(1);
}

$langkah = $argv[1] ?? '';

if ($langkah === 'isi') {
    if (Schema::hasColumn('siswa', 'sekolah_id')) {
        gagal('Kolom sekolah_id sudah ada. Jalankan migration lama saja dulu.');
    }

    $now = now();
    $w = ['created_at' => $now, 'updated_at' => $now];
    DB::table('users')->insert($w + ['name' => 'Admin', 'email' => 'admin@siakad.test', 'password' => 'x']);
    DB::table('kurikulum')->insert($w + ['id_kuri' => 'KRK-000001', 'tahun_ajaran' => '2025/2026', 'semester' => 'Genap']);
    DB::table('tingkat')->insert($w + ['id_tingkat' => 'TKT-0001', 'nama_tingkat' => 'VII']);
    DB::table('guru')->insert($w + ['nip' => '198701012010011001', 'nama_guru' => 'Wali', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Kediri',
        'tanggal_lahir' => '1987-01-01', 'alamat' => 'Kediri', 'telepon' => '0812', 'agama' => 'Islam', 'pendidikan' => 'S1', 'email' => 'wali@siakad.test']);
    DB::table('kelas')->insert($w + ['id_kelas' => 'KLS-000001', 'nama_kelas' => 'A', 'id_tingkat' => 'TKT-0001', 'id_kuri' => 'KRK-000001', 'nip' => '198701012010011001']);
    DB::table('mapel')->insert($w + ['id_mapel' => 'MPL-000001', 'nama_mapel' => 'Matematika', 'nip' => '198701012010011001', 'id_kelas' => 'KLS-000001']);
    DB::table('siswa')->insert($w + ['nisn' => '0012345678', 'nama' => 'Budi', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'Kediri', 'tanggal_lahir' => '2013-01-01',
        'nama_ayah' => 'A', 'nama_ibu' => 'B', 'alamat' => 'C', 'telepon' => '0812', 'agama' => 'Islam', 'id_kelas' => 'KLS-000001',
        'email' => 'budi@siakad.test', 'password' => 'x']);
    DB::table('detail_kelas')->insert($w + ['nisn' => '0012345678', 'id_kelas' => 'KLS-000001']);
    DB::table('detail_guru')->insert($w + ['nip' => '198701012010011001', 'id_mapel' => 'MPL-000001']);
    DB::table('kkm')->insert($w + ['id' => 1, 'set_kkm' => 75]);
    DB::table('rapot')->insert($w + ['nisn' => '0012345678', 'id_kuri' => 'KRK-000001', 'id_kelas' => 'KLS-000001', 'keterangan' => 'Baik']);
    DB::table('detnilai')->insert($w + ['nisn' => '0012345678', 'id_kelas' => 'KLS-000001', 'id_kuri' => 'KRK-000001', 'id_mapel' => 'MPL-000001', 'nilai' => 80]);
    DB::table('jadwal')->insert($w + ['judul' => 'Input', 'tanggal_mulai' => $now, 'tanggal_selesai' => $now, 'status' => 'Inactive']);
    DB::table('riwayat_kelas')->insert($w + ['nisn' => '0012345678', 'id_kuri' => 'KRK-000001', 'id_kelas' => 'KLS-000001']);
    DB::table('log_kunci_rapot')->insert($w + ['nisn' => '0012345678', 'id_kuri' => 'KRK-000001', 'aksi' => 'kunci']);

    echo "Data lama diisi: satu baris di setiap tabel.\n";
    exit(0);
}

if ($langkah === 'cek') {
    $sekolah = DB::table('sekolah')->get();
    if ($sekolah->count() !== 1 || $sekolah[0]->slug !== 'mtsalfajar' || $sekolah[0]->nama !== 'MTs Al Fajar Kandat') {
        gagal('Harus ada tepat satu sekolah, MTs Al Fajar Kandat (mtsalfajar).');
    }
    $id = $sekolah[0]->id;

    // KKM lama pindah ke pengaturan penilaian sekolah; tabel kkm dihapus.
    if (Schema::hasTable('kkm')) {
        gagal('Tabel kkm seharusnya sudah dihapus.');
    }
    if ((json_decode((string) $sekolah[0]->pengaturan, true)['penilaian']['kriteria'] ?? null) !== 75) {
        gagal('KKM lama (75) harus jadi kriteria bawaan sekolah pertama.');
    }

    // Rapor yang sudah ada tetap terbuka untuk siswa: kelas dan semester
    // lama dicatat terbit.
    if (DB::table('penerbitan_rapor')->where('sekolah_id', $id)->where('id_kelas', 'KLS-000001')->where('id_kuri', 'KRK-000001')->count() !== 1) {
        gagal('Rapor kelas lama harus tercatat terbit.');
    }

    foreach (array_diff($tabel, ['kkm']) as $t) {
        if (DB::table($t)->count() !== 1) {
            gagal("Tabel $t seharusnya tetap berisi 1 baris.");
        }
        if (DB::table($t)->where('sekolah_id', $id)->count() !== 1) {
            gagal("Baris di $t belum milik sekolah pertama.");
        }
    }

    // ID internal: kunci lama tetap, NISN dan NIP disalin ke kolom datanya.
    $siswa = DB::table('siswa')->first();
    if ($siswa->id_siswa !== '0012345678' || $siswa->nisn !== '0012345678') {
        gagal('Siswa lama harus punya id_siswa dan nisn 0012345678.');
    }
    if (DB::table('guru')->value('nip') !== '198701012010011001' || DB::table('kelas')->value('id_wali') !== '198701012010011001'
        || DB::table('mapel')->value('id_guru') !== '198701012010011001') {
        gagal('NIP guru dan penunjuk wali/guru mapel harus tetap.');
    }
    foreach (['detnilai', 'rapot', 'riwayat_kelas', 'log_kunci_rapot', 'detail_kelas'] as $t) {
        if (DB::table($t)->value('id_siswa') !== '0012345678') {
            gagal("$t.id_siswa harus menunjuk siswa lama.");
        }
    }

    // Mapel lama masuk katalog mata pelajaran sekolah pertama.
    $katalog = DB::table('mata_pelajaran')->get();
    if ($katalog->count() !== 1 || $katalog[0]->nama !== 'Matematika' || $katalog[0]->kode !== 'MTK' || (int) $katalog[0]->sekolah_id !== (int) $id
        || (int) DB::table('mapel')->value('id_mata_pelajaran') !== (int) $katalog[0]->id) {
        gagal('Mapel lama harus menunjuk mata pelajaran Matematika (MTK) di katalog sekolah pertama.');
    }

    // Data lama tetap aktif dan tidak dipaksa ganti password; kolom lama sudah dihapus.
    foreach (['guru', 'kelas', 'mapel'] as $t) {
        if (DB::table($t)->where('aktif', true)->count() !== 1) {
            gagal("$t lama harus tetap aktif.");
        }
    }
    foreach (['users', 'guru', 'siswa'] as $t) {
        if (DB::table($t)->where('harus_ganti_password', true)->exists()) {
            gagal("Akun lama di $t tidak boleh dipaksa ganti password.");
        }
        if (Schema::hasColumn($t, 'level')) {
            gagal("Kolom $t.level seharusnya sudah dihapus.");
        }
    }
    if (Schema::hasColumn('rapot', 'n_tik')) {
        gagal('Kolom rapot.n_tik seharusnya sudah dihapus.');
    }

    try {
        DB::table('jadwal')->insert(['judul' => 'Tanpa sekolah', 'tanggal_mulai' => now(), 'tanggal_selesai' => now(), 'status' => 'Inactive']);
        gagal('jadwal.sekolah_id seharusnya wajib diisi.');
    } catch (QueryException) {
        // Ditolak database: benar.
    }

    try {
        DB::table('siswa')->insert(['id_siswa' => 'baru', 'nisn' => '0012345678', 'nama' => 'X', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'X',
            'tanggal_lahir' => 'X', 'nama_ayah' => 'X', 'nama_ibu' => 'X', 'alamat' => 'X', 'telepon' => 'X', 'agama' => 'X',
            'id_kelas' => 'KLS-000001', 'email' => 'x@siakad.test', 'password' => 'x', 'sekolah_id' => $id]);
        gagal('NISN seharusnya unik di satu sekolah.');
    } catch (QueryException) {
        // Ditolak database: benar.
    }

    try {
        DB::table('guru')->insert(['id_guru' => 'baru', 'nip' => '2', 'nama_guru' => 'X', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'X', 'tanggal_lahir' => 'X',
            'alamat' => 'X', 'telepon' => 'X', 'agama' => 'X', 'pendidikan' => 'X', 'email' => 'wali@siakad.test', 'sekolah_id' => $id]);
        gagal('Email guru seharusnya unik di satu sekolah.');
    } catch (QueryException) {
        // Ditolak database: benar.
    }

    echo "Semua baris lama milik sekolah pertama (id $id), NISN dan NIP tersalin.\n";
    exit(0);
}

gagal('Pakai: php .github/scripts/cek-migrasi-sekolah.php isi|cek');
