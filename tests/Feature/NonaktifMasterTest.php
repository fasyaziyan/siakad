<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Guru, kelas dan mapel yang tidak dipakai lagi dinonaktifkan, bukan dihapus:
 * hilang dari pilihan dan daftar kerja, tapi nilai dan rapot lama tetap utuh.
 */
class NonaktifMasterTest extends TestCase
{
    private const GURU_BARU = '01JGURU000000000000BARU001';
    private const KELAS_KOSONG = 'KLS-000009';

    protected function setUp(): void
    {
        parent::setUp();

        // Guru tanpa kelas dan mapel, dan kelas tanpa siswa.
        Guru::factory()->create(['id_guru' => self::GURU_BARU, 'nip' => '199501012020011001', 'nama_guru' => 'Guru Baru', 'email' => 'baru@siakad.test']);
        DB::table('kelas')->insert([
            'id_kelas' => self::KELAS_KOSONG, 'nama_kelas' => 'Z', 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_WALI, 'sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function nonaktifkan(string $tabel, string $kunci, string $id): void
    {
        DB::table($tabel)->where($kunci, $id)->update(['aktif' => false]);
    }

    // Guru

    public function test_nonaktifkan_guru_ditolak_selama_masih_wali_atau_mengajar(): void
    {
        $this->actingAs($this->admin, 'user')->from('/guru/edit/'.self::GURU_MAPEL)
            ->post('/guru/aktif/'.self::GURU_MAPEL, ['aktif' => 0])
            ->assertRedirect('/guru/edit/'.self::GURU_MAPEL)
            ->assertSessionHasErrors('status_master');
        $this->assertTrue(Guru::findOrFail(self::GURU_MAPEL)->aktif);

        // Setelah mapelnya dipegang guru lain, boleh.
        DB::table('mapel')->where('id_mapel', self::MAPEL_BINDO)->update(['id_guru' => self::GURU_WALI]);
        $this->actingAs($this->admin, 'user')->post('/guru/aktif/'.self::GURU_MAPEL, ['aktif' => 0])->assertSessionHas('status_master');
        $this->assertFalse(Guru::findOrFail(self::GURU_MAPEL)->aktif);

        $this->actingAs($this->admin, 'user')->post('/guru/aktif/'.self::GURU_MAPEL, ['aktif' => 1]);
        $this->assertTrue(Guru::findOrFail(self::GURU_MAPEL)->aktif);
    }

    public function test_guru_nonaktif_tidak_muncul_di_pilihan_tapi_tetap_di_form_lamanya(): void
    {
        $this->nonaktifkan('guru', 'id_guru', self::GURU_BARU);

        $this->actingAs($this->admin, 'user')->get('/kelas/create')->assertOk()->assertDontSee('Guru Baru');
        $this->actingAs($this->admin, 'user')->get('/mapel/create')->assertOk()->assertDontSee('Guru Baru')->assertSee('Guru Mapel');

        // Kelas yang walinya sudah nonaktif tetap bisa disimpan tanpa mengganti wali.
        DB::table('kelas')->where('id_kelas', self::KELAS_KOSONG)->update(['id_wali' => self::GURU_BARU]);
        $this->actingAs($this->admin, 'user')->get('/kelas/edit/'.self::KELAS_KOSONG)->assertOk()->assertSee('Guru Baru');
        $this->actingAs($this->admin, 'user')->post('/kelas/update/'.self::KELAS_KOSONG, [
            'nama_kelas' => 'Z', 'id_wali' => self::GURU_BARU, 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
        ])->assertSessionHasNoErrors()->assertRedirect(route('kelas.index'));

        // Tapi guru nonaktif tidak bisa dipilih jadi wali kelas lain.
        $this->actingAs($this->admin, 'user')->post('/kelas/update/'.self::KELAS, [
            'nama_kelas' => 'A', 'id_wali' => self::GURU_BARU, 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
        ])->assertSessionHasErrors(['id_wali' => 'Guru tidak ditemukan di sekolah ini atau sudah nonaktif.']);
        $this->actingAs($this->admin, 'user')->post('/mapel', ['id_mata_pelajaran' => $this->mataPelajaranBaru('IPA', 'IPA'), 'id_guru' => self::GURU_BARU, 'id_kelas' => self::KELAS])
            ->assertSessionHasErrors('id_guru');
    }

    // Kelas

    public function test_nonaktifkan_kelas_ditolak_selama_ada_siswa_aktif(): void
    {
        $this->actingAs($this->admin, 'user')->post('/kelas/aktif/'.self::KELAS, ['aktif' => 0])->assertSessionHasErrors('status_master');
        $this->assertTrue(Kelas::findOrFail(self::KELAS)->aktif);

        $this->actingAs($this->admin, 'user')->post('/kelas/aktif/'.self::KELAS_KOSONG, ['aktif' => 0])->assertSessionHas('status_master');
        $this->assertFalse(Kelas::findOrFail(self::KELAS_KOSONG)->aktif);
    }

    public function test_kelas_nonaktif_tidak_bisa_dipilih_untuk_siswa_dan_mapel(): void
    {
        DB::table('kelas')->where('id_kelas', self::KELAS_KOSONG)->update(['nama_kelas' => 'Kelas Lama', 'aktif' => false]);

        $this->actingAs($this->admin, 'user')->get('/siswa/create')->assertOk()->assertDontSee('Kelas Lama');
        $this->actingAs($this->admin, 'user')->get('/mapel/create')->assertOk()->assertDontSee('Kelas Lama');
        $this->actingAs($this->admin, 'user')->get('/siswa/pindah/'.self::SISWA_1)->assertOk()->assertDontSee('Kelas Lama');
        $this->actingAs($this->admin, 'user')->get('/semester/kenaikan')->assertOk()->assertDontSee('Kelas Lama');

        $this->actingAs($this->admin, 'user')->post('/mapel', ['id_mata_pelajaran' => $this->mataPelajaranBaru('IPA', 'IPA'), 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS_KOSONG])
            ->assertSessionHasErrors(['id_kelas' => 'Kelas tidak ditemukan di sekolah ini atau sudah nonaktif.']);
        $this->actingAs($this->admin, 'user')->post('/siswa/pindah/'.self::SISWA_1, ['id_kelas' => self::KELAS_KOSONG])
            ->assertSessionHasErrors('id_kelas');
        $this->assertSame(self::KELAS, DB::table('siswa')->where('id_siswa', self::SISWA_1)->value('id_kelas'));
    }

    // Mapel

    public function test_mapel_nonaktif_hilang_dari_daftar_guru_dan_tidak_bisa_diisi(): void
    {
        $this->nonaktifkan('mapel', 'id_mapel', self::MAPEL_BINDO);

        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel', $this->ajaxHeaders())
            ->assertOk()->assertJsonPath('recordsTotal', 0);
        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)->assertForbidden();
        $this->actingAs($this->guru, 'guru')->post('/rapot/mapel/create', [
            'id_mapel' => [self::MAPEL_BINDO], 'id_siswa' => [self::SISWA_1], 'nilai' => [99],
        ])->assertForbidden();

        $this->assertSame(70, (int) DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_BINDO)->value('nilai'));
    }

    public function test_nilai_mapel_nonaktif_tetap_di_rapot_dan_mapel_baru_nonaktif_tidak_ditambahkan(): void
    {
        $this->nonaktifkan('mapel', 'id_mapel', self::MAPEL_BINDO);
        DB::table('mapel')->insert([
            'id_mapel' => 'MPL-000009', 'nama_mapel' => 'Mapel Lama Kosong', 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS,
            'aktif' => false, 'sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()->assertSee('Bahasa Indonesia')->assertDontSee('Mapel Lama Kosong');
        $this->assertFalse(DB::table('detnilai')->where('id_mapel', 'MPL-000009')->exists());
    }

    public function test_mapel_aktif_lagi(): void
    {
        $this->actingAs($this->admin, 'user')->post('/mapel/aktif/'.self::MAPEL_BINDO, ['aktif' => 0])->assertSessionHas('status_master');
        $this->assertFalse(Mapel::findOrFail(self::MAPEL_BINDO)->aktif);
        $this->actingAs($this->admin, 'user')->post('/mapel/aktif/'.self::MAPEL_BINDO, ['aktif' => 1]);
        $this->assertTrue(Mapel::findOrFail(self::MAPEL_BINDO)->aktif);
    }

    // Daftar dan dashboard

    public static function daftar(): array
    {
        return [
            'guru' => ['/guru', 'guru', 'id_guru', self::GURU_BARU, 'nama_guru', 'Guru Baru'],
            'kelas' => ['/kelas', 'kelas', 'id_kelas', self::KELAS_KOSONG, 'nama_kelas', 'Z'],
            'mapel' => ['/mapel', 'mapel', 'id_mapel', self::MAPEL_BINDO, 'nama_mapel', 'Bahasa Indonesia'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('daftar')]
    public function test_daftar_admin_bisa_disaring_aktif_nonaktif_semua(string $url, string $tabel, string $kunci, string $id, string $kolom, string $nama): void
    {
        $this->nonaktifkan($tabel, $kunci, $id);
        $total = DB::table($tabel)->where('sekolah_id', $this->sekolahId())->count();

        $aktif = $this->actingAs($this->admin, 'user')->get($url, $this->ajaxHeaders())->assertOk();
        $this->assertSame($total - 1, $aktif->json('recordsTotal'));

        $nonaktif = $this->actingAs($this->admin, 'user')->get($url.'?status=nonaktif', $this->ajaxHeaders())->assertOk();
        $this->assertSame(1, $nonaktif->json('recordsTotal'));
        $this->assertSame($id, $nonaktif->json('data.0.'.$kunci));
        $this->assertSame($nama, $nonaktif->json('data.0.'.$kolom));
        $this->assertFalse($nonaktif->json('data.0.aktif'));

        $this->assertSame($total, $this->actingAs($this->admin, 'user')->get($url.'?status=semua', $this->ajaxHeaders())->json('recordsTotal'));
    }

    public function test_dashboard_tidak_menghitung_data_nonaktif(): void
    {
        $sebelum = $this->actingAs($this->admin, 'user')->get('/dashboard')->viewData('guru');
        $this->nonaktifkan('guru', 'id_guru', self::GURU_BARU);

        $this->assertSame($sebelum - 1, $this->actingAs($this->admin, 'user')->get('/dashboard')->viewData('guru'));
    }

    public function test_halaman_ubah_menampilkan_status(): void
    {
        $this->actingAs($this->admin, 'user')->get('/guru/edit/'.self::GURU_BARU)->assertOk()->assertSee('Nonaktifkan guru');
        $this->nonaktifkan('kelas', 'id_kelas', self::KELAS_KOSONG);
        $this->actingAs($this->admin, 'user')->get('/kelas/edit/'.self::KELAS_KOSONG)->assertOk()->assertSee('Aktifkan lagi');
        $this->actingAs($this->admin, 'user')->get('/mapel/edit/'.self::MAPEL_MTK)->assertOk()->assertSee('Nonaktifkan mapel');
    }

    public function test_hanya_admin_yang_bisa_menonaktifkan(): void
    {
        $this->actingAs($this->guru, 'guru')->post('/kelas/aktif/'.self::KELAS_KOSONG, ['aktif' => 0])->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->post('/mapel/aktif/'.self::MAPEL_MTK, ['aktif' => 0])->assertForbidden();
        $this->assertTrue(Kelas::findOrFail(self::KELAS_KOSONG)->aktif);
    }
}
