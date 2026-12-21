<?php

namespace Tests\Feature;

use App\Models\Guru;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Siswa perlu perhatian di dashboard guru: wali kelas melihat semua mapel
 * kelasnya, guru pengajar hanya mapel yang dia ajar di kelas itu, guru lain
 * tidak bisa membuka kelas itu. Dulu semua guru bisa membuka kelas mana pun.
 */
class PerhatianGuruTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Budi di bawah kriteria (75) di Matematika (60) dan Bahasa Indonesia (70).
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->update(['nilai' => 60]);
    }

    private function perhatian(string $guard, $akun)
    {
        return $this->actingAs($akun, $guard)->get('/dashboard/perhatian?id_kelas='.self::KELAS);
    }

    public function test_admin_dan_wali_melihat_semua_mapel(): void
    {
        $admin = $this->perhatian('user', $this->admin)->assertOk()->json();
        $this->assertCount(1, $admin);
        $this->assertSame(2, $admin[0]['di_bawah']);

        $this->app['auth']->forgetGuards();
        $this->assertEquals($admin, $this->perhatian('guru', $this->wali)->assertOk()->json());
    }

    public function test_guru_pengajar_hanya_mapelnya(): void
    {
        $this->assertSame([
            ['nama' => 'Budi Santoso', 'di_bawah' => 1, 'mapel' => 'Bahasa Indonesia', 'alpa' => 0],
        ], $this->perhatian('guru', $this->guru)->assertOk()->json());
    }

    public function test_guru_lain_ditolak_dan_tidak_melihat_kelasnya(): void
    {
        Guru::factory()->create(['id_guru' => '01JGURU0000000000000LAIN01', 'nama_guru' => 'Guru Lain', 'harus_ganti_password' => false]);
        $lain = Guru::findOrFail('01JGURU0000000000000LAIN01');

        $this->perhatian('guru', $lain)->assertForbidden()->assertDontSee('Budi');

        $this->app['auth']->forgetGuards();
        $this->actingAs($lain, 'guru')->get('/dashboard')->assertOk()
            ->assertSee('Belum ada kelasmu')
            ->assertDontSee('value="'.self::KELAS.'"', false);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->guru, 'guru')->get('/dashboard')->assertOk()
            ->assertSee('value="'.self::KELAS.'"', false)
            ->assertSee('Kelas yang kamu walikan');
    }

    public function test_guru_mapel_nonaktif_tidak_lagi_melihat_kelasnya(): void
    {
        DB::table('mapel')->where('id_mapel', self::MAPEL_BINDO)->update(['aktif' => false]);

        $this->perhatian('guru', $this->guru)->assertForbidden();
    }
}
