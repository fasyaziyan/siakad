<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tabel riwayat_kelas, pencatatan otomatis saat siswa atau kelas berubah, dan
 * perintah siakad:riwayat yang mengisi riwayat dari data lama.
 */
class RiwayatKelasTest extends TestCase
{
    private const KURIKULUM_2 = 'KRK-000002';
    private const TINGKAT_8 = 'TKT-000002';
    private const KELAS_8 = 'KLS-000002';
    private const KELAS_LAIN = 'KLS-000003';

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();
        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => self::KURIKULUM_2, 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('tingkat')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_tingkat' => self::TINGKAT_8, 'nama_tingkat' => 'VIII', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('kelas')->insert([
            ['sekolah_id' => $this->sekolahId(), 'id_kelas' => self::KELAS_8, 'nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT_8,
                'id_kuri' => self::KURIKULUM_2, 'id_wali' => self::GURU_MAPEL, 'created_at' => $now, 'updated_at' => $now],
            ['sekolah_id' => $this->sekolahId(), 'id_kelas' => self::KELAS_LAIN, 'nama_kelas' => 'C', 'id_tingkat' => self::TINGKAT,
                'id_kuri' => self::KURIKULUM, 'id_wali' => self::GURU_MAPEL, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /** Seperti data produksi lama: siswa dipindah tanpa riwayat (langsung di database). */
    private function naikKelasTanpaRiwayat(): void
    {
        DB::table('siswa')->update(['id_kelas' => self::KELAS_8]);
    }

    private function riwayat(string $nisn, string $idKuri): ?RiwayatKelas
    {
        return RiwayatKelas::where('id_siswa', $nisn)->where('id_kuri', $idKuri)->first();
    }

    // Migration

    public function test_migration_bisa_dibatalkan_dan_diulang(): void
    {
        $migration = require database_path('migrations/2026_12_21_000000_create_riwayat_kelas_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('riwayat_kelas'));
        $this->assertTrue(Schema::hasTable('detnilai'));
        $this->assertSame(4, DB::table('detnilai')->count());

        $migration->up();
        $migration->up();
        $this->assertTrue(Schema::hasTable('riwayat_kelas'));
    }

    public function test_satu_riwayat_per_siswa_per_semester(): void
    {
        RiwayatKelas::create(['id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'id_kelas' => self::KELAS]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        RiwayatKelas::create(['id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'id_kelas' => self::KELAS_LAIN]);
    }

    // Pencatatan otomatis

    public function test_siswa_baru_langsung_punya_riwayat_semester_sekarang(): void
    {
        $siswa = new Siswa;
        $siswa->forceFill([
            'id_siswa' => '0099999999', 'nama' => 'Andi', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-01-01', 'nama_ayah' => 'A', 'nama_ibu' => 'B', 'alamat' => 'C',
            'telepon' => '0812', 'agama' => 'Islam', 'id_kelas' => self::KELAS, 'email' => 'andi@siakad.test',
            'password' => 'x', 'level' => 'siswa',
        ])->save();

        $riwayat = $this->riwayat('0099999999', self::KURIKULUM);
        $this->assertSame(self::KELAS, $riwayat->id_kelas);
        $this->assertSame(RiwayatKelas::AKTIF, $riwayat->status);
        $this->assertNull($riwayat->nama_kelas);
    }

    public function test_naik_kelas_menutup_semester_lama_dengan_label_beku(): void
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $siswa->id_kelas = self::KELAS_8;
        $siswa->save();

        $lama = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertSame(self::KELAS, $lama->id_kelas);
        $this->assertSame(RiwayatKelas::SELESAI, $lama->status);
        $this->assertSame(['A', 'VII', 'Wali Kelas', '2026/2027', 'Ganjil'],
            [$lama->nama_kelas, $lama->nama_tingkat, $lama->nama_wali, $lama->tahun_ajaran, $lama->semester]);

        $baru = $this->riwayat(self::SISWA_1, self::KURIKULUM_2);
        $this->assertSame(self::KELAS_8, $baru->id_kelas);
        $this->assertSame(RiwayatKelas::AKTIF, $baru->status);
    }

    public function test_pindah_kelas_di_semester_yang_sama_dicatat_di_kelas_baru(): void
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $siswa->id_kelas = self::KELAS_LAIN;
        $siswa->save();

        $this->assertSame(1, RiwayatKelas::where('id_siswa', self::SISWA_1)->count());
        $riwayat = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertSame(self::KELAS_LAIN, $riwayat->id_kelas);
        $this->assertSame(RiwayatKelas::AKTIF, $riwayat->status);
        $this->assertNull($riwayat->nama_kelas);
    }

    public function test_ganti_kurikulum_kelas_menutup_semester_lama_semua_siswanya(): void
    {
        $kelas = Kelas::findOrFail(self::KELAS);
        $kelas->id_kuri = self::KURIKULUM_2;
        $kelas->save();

        foreach ([self::SISWA_1, self::SISWA_2] as $nisn) {
            $this->assertSame('Ganjil', $this->riwayat($nisn, self::KURIKULUM)->semester);
            $this->assertSame(RiwayatKelas::SELESAI, $this->riwayat($nisn, self::KURIKULUM)->status);
            $this->assertSame(RiwayatKelas::AKTIF, $this->riwayat($nisn, self::KURIKULUM_2)->status);
            $this->assertSame(self::KELAS, $this->riwayat($nisn, self::KURIKULUM_2)->id_kelas);
        }
    }

    public function test_edit_nisn_tidak_mengubah_riwayat_dan_hapus_siswa_menghapusnya(): void
    {
        $siswa = new Siswa;
        $siswa->forceFill([
            'id_siswa' => '0099999999', 'nisn' => '0099999999', 'nama' => 'Andi', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-01-01', 'nama_ayah' => 'A', 'nama_ibu' => 'B', 'alamat' => 'C',
            'telepon' => '0812', 'agama' => 'Islam', 'id_kelas' => self::KELAS, 'email' => 'andi@siakad.test',
            'password' => 'x', 'level' => 'siswa',
        ])->save();

        // NISN hanya data: riwayat tetap menunjuk ID internal siswa.
        $siswa->nisn = '0099999998';
        $siswa->save();
        $this->assertNotNull($this->riwayat('0099999999', self::KURIKULUM));

        $siswa->delete();
        $this->assertSame(0, RiwayatKelas::where('id_siswa', '0099999999')->count());
    }

    // Perintah siakad:riwayat

    public function test_tanpa_opsi_hanya_laporan(): void
    {
        $this->naikKelasTanpaRiwayat();

        $this->artisan('siakad:riwayat')
            ->expectsOutputToContain('Riwayat yang akan dibuat')
            ->expectsOutputToContain('Ini hanya laporan')
            ->assertSuccessful();

        $this->assertSame(0, RiwayatKelas::count());
    }

    public function test_jalankan_mengisi_semester_lalu_dan_sekarang(): void
    {
        $this->naikKelasTanpaRiwayat();

        $this->artisan('siakad:riwayat --jalankan')->expectsOutputToContain('4 riwayat ditulis.')->assertSuccessful();

        $lalu = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertSame(self::KELAS, $lalu->id_kelas);
        $this->assertSame(RiwayatKelas::SELESAI, $lalu->status);
        $this->assertSame('migrasi_perkiraan', $lalu->sumber);
        $this->assertSame(['A', 'VII', 'Ganjil'], [$lalu->nama_kelas, $lalu->nama_tingkat, $lalu->semester]);

        $sekarang = $this->riwayat(self::SISWA_1, self::KURIKULUM_2);
        $this->assertSame(self::KELAS_8, $sekarang->id_kelas);
        $this->assertSame(RiwayatKelas::AKTIF, $sekarang->status);
        $this->assertSame('migrasi', $sekarang->sumber);
        $this->assertNull($sekarang->nama_kelas);

        // Data lain tidak diubah.
        $this->assertSame(4, DB::table('detnilai')->count());
        $this->assertSame(2, DB::table('rapot')->count());
    }

    public function test_rapot_lama_terbuka_dengan_label_beku_setelah_diisi(): void
    {
        $this->naikKelasTanpaRiwayat();
        $this->artisan('siakad:riwayat --jalankan')->assertSuccessful();

        DB::table('kelas')->where('id_kelas', self::KELAS)->update(['nama_kelas' => 'Z']);

        $this->actingAs(Siswa::findOrFail(self::SISWA_1), 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('<th class="text-center">150</th>', false)
            ->assertSee('VII - A')
            ->assertDontSee('VII - Z');
    }

    public function test_jalankan_dua_kali_tidak_membuat_baris_ganda(): void
    {
        $this->naikKelasTanpaRiwayat();

        $this->artisan('siakad:riwayat --jalankan')->assertSuccessful();
        $this->artisan('siakad:riwayat --jalankan')->expectsOutputToContain('0 riwayat ditulis.')->assertSuccessful();

        $this->assertSame(4, RiwayatKelas::count());
    }

    public function test_konflik_tidak_diisi_dan_dilaporkan(): void
    {
        $this->naikKelasTanpaRiwayat();
        // Budi juga punya nilai terisi di kelas lain pada semester Ganjil.
        DB::table('mapel')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_mapel' => 'MPL-000009', 'nama_mapel' => 'IPA', 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS_LAIN,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS_LAIN, 'id_kuri' => self::KURIKULUM,
            'id_mapel' => 'MPL-000009', 'nilai' => 88, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $csv = tempnam(sys_get_temp_dir(), 'riwayat');
        $this->artisan('siakad:riwayat --jalankan --csv='.$csv)
            ->expectsOutputToContain('Konflik')
            ->expectsOutputToContain('3 riwayat ditulis.')
            ->assertSuccessful();

        $this->assertNull($this->riwayat(self::SISWA_1, self::KURIKULUM));
        $this->assertStringContainsString(
            'konflik,'.self::SISWA_1.','.self::KURIKULUM.',"'.self::KELAS.', '.self::KELAS_LAIN.'","nilai terisi di lebih dari satu kelas"',
            file_get_contents($csv),
        );
        unlink($csv);
    }

    public function test_baris_rapot_kosong_tidak_dipakai(): void
    {
        $this->naikKelasTanpaRiwayat();
        // Baris yang dulu terbentuk saat siswa membuka rapot Ganjil dari kelas barunya.
        DB::table('rapot')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'id_kelas' => self::KELAS_8,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->artisan('siakad:riwayat --jalankan')
            ->expectsOutputToContain('Baris rapot kosong di kelas lain')
            ->assertSuccessful();

        $this->assertSame(self::KELAS, $this->riwayat(self::SISWA_1, self::KURIKULUM)->id_kelas);
    }

    public function test_sebelum_diisi_rapot_lama_tetap_terbuka_tanpa_menulis(): void
    {
        $this->naikKelasTanpaRiwayat();

        $this->actingAs(Siswa::findOrFail(self::SISWA_1), 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('<th class="text-center">150</th>', false)
            ->assertSee('VII - A');

        $this->assertNull($this->riwayat(self::SISWA_1, self::KURIKULUM));
    }

    public function test_tanpa_tabel_riwayat_perintah_berhenti(): void
    {
        (require database_path('migrations/2026_12_21_000000_create_riwayat_kelas_table.php'))->down();

        $this->artisan('siakad:riwayat')->expectsOutputToContain('php artisan migrate')->assertFailed();
    }
}
