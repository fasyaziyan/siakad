<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Services\RapotService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Logika rapot yang dulu ditulis ulang di 5 controller sekarang ada di
 * RapotService. Tes ini mengunci hasil hitungnya dan memastikan halaman
 * admin, wali kelas dan siswa memakai angka yang sama.
 */
class RapotServiceTest extends TestCase
{
    private function rapot(): RapotService
    {
        return app(RapotService::class);
    }

    public function test_menghitung_nilai_total_rata_rata_kriteria_dan_predikat(): void
    {
        $data = $this->rapot()->kelasSekarang(Siswa::findOrFail(self::SISWA_2));

        // Urutan dari katalog: Bahasa Indonesia (90) sebelum Matematika (100).
        $this->assertSame(['Bahasa Indonesia', 'Matematika'], $data->nilai->pluck('nama_mapel')->all());
        $this->assertEquals(175, $data->total);
        $this->assertEquals(87.5, $data->rataRata);
        $this->assertSame(75, $data->penilaian->kriteria());
        $this->assertSame([75, 75], $data->nilai->pluck('kriteria')->all());
        // Bahasa Indonesia 85 (B), Matematika 90 (A).
        $this->assertSame(['B', 'A'], $data->nilai->pluck('predikat')->all());
        $this->assertSame('Pertahankan prestasimu.', $data->nilai->first()->keterangan);
        $this->assertSame(['nilai', 'total', 'rata_rata', 'penilaian', 'catatan', 'label', 'id_kuri', 'semester_sekarang',
            'rapot_terkunci', 'rapot_dibuka', 'boleh_koreksi', 'riwayat', 'ekskul', 'kokurikuler', 'rapor', 'penerbitan', 'tanggal_rapor'], array_keys($data->toView()));
    }

    public function test_rapot_per_kurikulum_sama_dengan_kurikulum_sekarang(): void
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);

        $sekarang = $this->rapot()->kelasSekarang($siswa)->toView();
        $perKurikulum = $this->rapot()->kurikulum($siswa, self::KURIKULUM)->toView();

        // Riwayat yang sama, hanya yang pertama baru saja dibuat.
        $this->assertSame($sekarang['riwayat']->id, $perKurikulum['riwayat']->id);
        unset($sekarang['riwayat'], $perKurikulum['riwayat']);
        $this->assertEquals($sekarang, $perKurikulum);
    }

    public function test_siapkan_baris_membuat_baris_kosong_tanpa_menimpa_nilai(): void
    {
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_BINDO)->delete();
        DB::table('rapot')->where('id_siswa', self::SISWA_1)->delete();

        $this->rapot()->siapkanBaris(Siswa::findOrFail(self::SISWA_1));
        $this->rapot()->siapkanBaris(Siswa::findOrFail(self::SISWA_1));

        $this->assertDatabaseHas('detnilai', ['id_siswa' => self::SISWA_1, 'id_mapel' => self::MAPEL_MTK, 'nilai' => 80]);
        $this->assertDatabaseHas('detnilai', ['id_siswa' => self::SISWA_1, 'id_mapel' => self::MAPEL_BINDO, 'nilai' => null]);
        $this->assertSame(2, DB::table('detnilai')->where('id_siswa', self::SISWA_1)->count());
        $this->assertSame(1, DB::table('rapot')->where('id_siswa', self::SISWA_1)->count());
    }

    public function test_simpan_catatan_di_kurikulum_sekarang(): void
    {
        $this->rapot()->simpanCatatan(Siswa::findOrFail(self::SISWA_1), [
            'keterangan' => 'Tingkatkan lagi.', 'sakit' => 2, 'izin' => 1, 'alpa' => 0,
        ]);

        $this->assertDatabaseHas('rapot', [
            'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'keterangan' => 'Tingkatkan lagi.', 'sakit' => 2, 'izin' => 1,
        ]);
        $this->assertSame(1, DB::table('rapot')->where('id_siswa', self::SISWA_1)->count());
    }

    public function test_admin_wali_dan_siswa_melihat_total_yang_sama(): void
    {
        $total = '<th class="text-center">150</th>';
        $rata = '<th class="text-center">75</th>';

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()->assertSee($total, false)->assertSee($rata, false);
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)
            ->assertOk()->assertSee($total, false)->assertSee($rata, false);
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()->assertSee('150')->assertSee('Budi Santoso');
    }

    public function test_detail_rapot_admin_menampilkan_semua_mapel_walaupun_nilai_belum_ada(): void
    {
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->delete();
        DB::table('rapot')->where('id_siswa', self::SISWA_1)->delete();

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Matematika')
            ->assertSee('Bahasa Indonesia');

        $this->assertSame(2, DB::table('detnilai')->where('id_siswa', self::SISWA_1)->count());
    }
}
