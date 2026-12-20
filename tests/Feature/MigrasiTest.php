<?php

namespace Tests\Feature;

use App\Models\Nilai;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Migration baseline dan unique index detnilai/rapot. Skema tes sendiri juga
 * dibuat dari migration (RefreshDatabase), jadi semua tes lain ikut
 * membuktikan bahwa migration jalan di database kosong.
 */
class MigrasiTest extends TestCase
{
    private const BASELINE = '0001_01_01_000000_create_siakad_baseline.php';
    private const UNIQUE = '2026_12_20_000000_add_unique_index_detnilai_rapot.php';

    public function test_migration_membuat_semua_tabel_di_database_kosong(): void
    {
        foreach (['users', 'password_resets', 'failed_jobs', 'guru', 'kurikulum', 'tingkat', 'kelas', 'mapel',
            'siswa', 'detail_kelas', 'detail_guru', 'rapot', 'detnilai', 'jadwal', 'mata_pelajaran'] as $tabel) {
            $this->assertTrue(Schema::hasTable($tabel), "Tabel $tabel tidak ada");
        }

        // KKM global diganti kriteria per mata pelajaran (pengaturan sekolah).
        $this->assertFalse(Schema::hasTable('kkm'));
        $this->assertTrue(Schema::hasColumn('mata_pelajaran', 'kriteria'));
        $this->assertFalse(Schema::hasColumn('kelas', 'tingkat'));
        $this->assertFalse(Schema::hasColumn('users', 'id_siswa'));
        $this->assertTrue(Schema::hasIndex('detnilai', ['id_siswa', 'id_mapel', 'id_kuri'], 'unique'));
        $this->assertTrue(Schema::hasIndex('rapot', ['id_siswa', 'id_kelas', 'id_kuri'], 'unique'));
    }

    public function test_baseline_tidak_mengubah_tabel_yang_sudah_ada_dan_rollback_tidak_menghapus(): void
    {
        $baseline = $this->migration(self::BASELINE);

        $baseline->up();
        $baseline->down();

        $this->assertTrue(Schema::hasTable('siswa'));
        $this->assertSame(2, DB::table('siswa')->count());
        $this->assertSame(4, DB::table('detnilai')->count());
    }

    public function test_nilai_ganda_ditolak_database(): void
    {
        $this->expectException(QueryException::class);

        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'id_mapel' => self::MAPEL_MTK, 'nilai' => 60,
        ]);
    }

    public function test_rapot_ganda_ditolak_database(): void
    {
        $this->expectException(QueryException::class);

        DB::table('rapot')->insert(['sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM]);
    }

    public function test_nilai_tanpa_mapel_boleh_lebih_dari_satu(): void
    {
        // Mapel yang dihapus membuat id_mapel jadi NULL (nullOnDelete); baris seperti itu tidak bentrok.
        foreach ([1, 2] as $_) {
            DB::table('detnilai')->insert([
                'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'id_mapel' => null,
            ]);
        }

        $this->assertSame(2, DB::table('detnilai')->whereNull('id_mapel')->count());
    }

    public function test_simpan_nilai_ulang_memperbarui_baris_yang_sama(): void
    {
        Nilai::updateOrCreate(
            ['id_siswa' => self::SISWA_1, 'id_mapel' => self::MAPEL_MTK, 'id_kuri' => self::KURIKULUM],
            ['id_kelas' => self::KELAS, 'nilai' => 95],
        );

        $this->assertSame(4, DB::table('detnilai')->count());
        $this->assertSame(95, (int) DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->value('nilai'));
    }

    public function test_migration_unique_berhenti_kalau_masih_ada_baris_ganda(): void
    {
        $unique = $this->migration(self::UNIQUE);
        $unique->down();
        $this->assertFalse(Schema::hasIndex('detnilai', ['id_siswa', 'id_mapel', 'id_kuri'], 'unique'));

        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'id_mapel' => self::MAPEL_MTK, 'nilai' => 60,
        ]);

        try {
            $unique->up();
            $this->fail('Migration seharusnya berhenti karena ada baris ganda.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('detnilai: 1 kelompok', $e->getMessage());
            $this->assertStringContainsString('siakad:baris-ganda', $e->getMessage());
        }

        // Tidak ada index yang dipasang setengah jalan.
        $this->assertFalse(Schema::hasIndex('detnilai', ['id_siswa', 'id_mapel', 'id_kuri'], 'unique'));
        $this->assertFalse(Schema::hasIndex('rapot', ['id_siswa', 'id_kelas', 'id_kuri'], 'unique'));

        DB::table('detnilai')->where('nilai', 60)->delete();
        $unique->up();
        $this->assertTrue(Schema::hasIndex('detnilai', ['id_siswa', 'id_mapel', 'id_kuri'], 'unique'));
    }

    private function migration(string $file): object
    {
        return require database_path('migrations/'.$file);
    }
}
