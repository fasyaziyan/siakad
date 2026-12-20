<?php

/**
 * Bukti di MySQL dan MariaDB bahwa migration multi sekolah memindahkan data
 * lama ke sekolah pertama tanpa kehilangan baris (dipakai di CI).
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
    DB::table('users')->insert($w + ['name' => 'Admin', 'email' => 'admin@siakad.test', 'password' => 'x', 'level' => 'admin']);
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

    foreach ($tabel as $t) {
        if (DB::table($t)->count() !== 1) {
            gagal("Tabel $t seharusnya tetap berisi 1 baris.");
        }
        if (DB::table($t)->where('sekolah_id', $id)->count() !== 1) {
            gagal("Baris di $t belum milik sekolah pertama.");
        }
    }

    try {
        DB::table('jadwal')->insert(['judul' => 'Tanpa sekolah', 'tanggal_mulai' => now(), 'tanggal_selesai' => now(), 'status' => 'Inactive']);
        gagal('jadwal.sekolah_id seharusnya wajib diisi.');
    } catch (QueryException) {
        // Ditolak database: benar.
    }

    try {
        DB::table('guru')->insert(['nip' => '1', 'nama_guru' => 'X', 'jenis_kelamin' => 'L', 'tempat_lahir' => 'X', 'tanggal_lahir' => 'X',
            'alamat' => 'X', 'telepon' => 'X', 'agama' => 'X', 'pendidikan' => 'X', 'email' => 'wali@siakad.test', 'sekolah_id' => $id]);
        gagal('Email guru seharusnya unik di satu sekolah.');
    } catch (QueryException) {
        // Ditolak database: benar.
    }

    echo "Semua baris lama milik sekolah pertama (id $id).\n";
    exit(0);
}

gagal('Pakai: php .github/scripts/cek-migrasi-sekolah.php isi|cek');
