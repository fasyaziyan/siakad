<?php

namespace Tests\Feature;

use App\Models\OrangTua;
use App\Models\PenerbitanRapor;
use App\Models\Siswa;
use App\Services\StatusSiswa;
use App\Support\AksesLulus;
use App\Support\ModulSekolah;
use App\Support\PengaturanRapor;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Siswa lulus atau keluar dan orang tuanya masih bisa membuka dan mencetak
 * rapor yang sudah terbit selama masa akses rapor sekolah (bawaan 1 tahun),
 * tapi hanya rapor. Dashboard siswa tidak lagi menampilkan nilai semester
 * berjalan sebelum rapornya terbit.
 */
class AksesRaporLulusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 09:00:00');
    }

    private function luluskan(string $tanggal = '2027-01-05', string $status = Siswa::LULUS): Siswa
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);
        app(StatusSiswa::class)->keluarkan($siswa, $status, $tanggal, $status === Siswa::KELUAR ? 'Pindah sekolah' : null, 'Admin');

        return $siswa->fresh();
    }

    private function ortu(): OrangTua
    {
        ModulSekolah::simpan($this->sekolah, ['ortu' => true, 'keuangan' => true]);
        $akun = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => '081234567890', 'password' => Hash::make(self::PASSWORD), 'aktif' => true]);
        $akun->harus_ganti_password = false;
        $akun->save();
        $akun->anak()->sync([self::SISWA_1, self::SISWA_2]);

        return $akun;
    }

    public function test_masa_akses_dihitung_dari_tanggal_lulus(): void
    {
        $this->assertNull(AksesLulus::sampai(Siswa::findOrFail(self::SISWA_1)), 'siswa aktif');

        $siswa = $this->luluskan('2027-01-05');
        $this->assertSame('2028-01-05', AksesLulus::sampai($siswa)->toDateString());
        $this->assertTrue(AksesLulus::berlaku($siswa));

        $this->travelTo('2028-01-05 10:00:00'); // 17.00 WIB
        $this->assertTrue(AksesLulus::berlaku($siswa), 'hari terakhir masih bisa');
        $this->travelTo('2028-01-06 08:00:00');
        $this->assertFalse(AksesLulus::berlaku($siswa));

        PengaturanRapor::simpan($this->sekolah, ['akses_lulus' => 0]);
        $this->assertNull(AksesLulus::sampai($siswa));

        // Data lama tanpa tanggal lulus tidak mendapat akses.
        Siswa::whereKey(self::SISWA_2)->update(['status' => Siswa::LULUS, 'tanggal_keluar' => null]);
        PengaturanRapor::simpan($this->sekolah, ['akses_lulus' => 12]);
        $this->assertNull(AksesLulus::sampai(Siswa::findOrFail(self::SISWA_2)));
    }

    public function test_siswa_lulus_login_hanya_untuk_rapor(): void
    {
        $this->luluskan();

        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('siswa.index_rapot'));
        $this->assertAuthenticated('siswa');

        $this->get('/siswa/rapot')->assertOk()
            ->assertSee('Akun kamu sudah tidak aktif karena lulus')
            ->assertSee('5 Januari 2028');
        $this->getJson('/siswa/rapot', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertJsonFragment(['id_kuri' => self::KURIKULUM]);
        $this->get('/siswa/rapot/'.self::KURIKULUM)->assertOk()->assertSee('Matematika');
        $this->get('/siswa/rapot_cetak/'.self::KURIKULUM)->assertOk()->assertHeader('content-type', 'application/pdf');

        // Halaman lain diarahkan ke daftar rapor.
        foreach (['/dashboard2', '/siswa/profil', '/presensi-saya', '/tagihan-saya'] as $url) {
            $this->get($url)->assertRedirect(route('siswa.index_rapot'));
        }

        // Rapor yang belum terbit tetap tertutup.
        PenerbitanRapor::query()->delete();
        $this->get('/siswa/rapot/'.self::KURIKULUM)->assertForbidden();
    }

    public function test_siswa_keluar_juga_bisa_membuka_rapor(): void
    {
        $this->luluskan('2027-01-05', Siswa::KELUAR);

        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('siswa.index_rapot'));
        $this->get('/siswa/rapot')->assertOk()->assertSee('karena keluar');
    }

    public function test_setelah_masa_akses_habis_siswa_tidak_bisa_login_dan_sesinya_ditutup(): void
    {
        $siswa = $this->luluskan('2027-01-05');
        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot')->assertOk();

        $this->travelTo('2028-02-01 09:00:00');
        $this->actingAs(Siswa::findOrFail(self::SISWA_1), 'siswa')->get('/siswa/rapot')
            ->assertRedirect('/')->assertSessionHas('nonaktif');
        $this->assertGuest('siswa');

        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/')->assertSessionHas('nonaktif');
        $this->assertGuest('siswa');
    }

    public function test_orang_tua_masih_bisa_membuka_rapor_anak_yang_lulus(): void
    {
        $akun = $this->ortu();
        $this->luluskan();

        $this->actingAs($akun, 'ortu')->get('/ortu')->assertOk()
            ->assertSee('Sudah lulus atau keluar')
            ->assertSee('rapor bisa dibuka sampai 5 Januari 2028');

        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertOk()
            ->assertSee('Budi Santoso sudah lulus')
            ->assertSee('2026/2027')
            ->assertDontSee('Tagihan');
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM)->assertOk()->assertSee('Matematika');
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM.'/cetak')->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Rapor yang belum terbit tetap tertutup.
        PenerbitanRapor::query()->delete();
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM)->assertForbidden();

        // Setelah masa akses habis, anak itu tidak bisa dibuka lagi.
        $this->travelTo('2028-02-01 09:00:00');
        $this->actingAs($akun, 'ortu')->get('/ortu')->assertOk()->assertDontSee('Sudah lulus atau keluar');
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertNotFound();
    }

    public function test_admin_mengatur_masa_akses_rapor(): void
    {
        $this->actingAs($this->admin, 'user')->get('/pengaturan-rapor')->assertOk()
            ->assertSee('Rapor setelah lulus')->assertSee('1 tahun');

        $this->actingAs($this->admin, 'user')->post('/pengaturan-rapor', ['kertas' => 'a4', 'akses_lulus' => 24])
            ->assertRedirect('/pengaturan-rapor');
        $this->assertSame(24, PengaturanRapor::untuk($this->sekolah->fresh())->aksesLulus());

        // Form lama tanpa isian ini tidak mengubah yang tersimpan.
        $this->actingAs($this->admin, 'user')->post('/pengaturan-rapor', ['kertas' => 'f4'])->assertRedirect('/pengaturan-rapor');
        $this->assertSame(24, PengaturanRapor::untuk($this->sekolah->fresh())->aksesLulus());

        $this->actingAs($this->admin, 'user')->post('/pengaturan-rapor', ['kertas' => 'a4', 'akses_lulus' => 5])
            ->assertSessionHasErrors(['akses_lulus' => 'Pilih lama akses rapor setelah lulus.']);

        $this->actingAs($this->admin, 'user')->post('/pengaturan-rapor', ['kertas' => 'a4', 'akses_lulus' => 0]);
        $this->luluskan();
        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/')->assertSessionHas('nonaktif');
    }

    public function test_dashboard_siswa_menampilkan_rapor_terbit_terakhir_bukan_nilai_semester_berjalan(): void
    {
        PenerbitanRapor::query()->delete();
        $halaman = $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk()
            ->assertSee('Belum ada rapor yang diterbitkan')
            ->assertDontSee('Nilai Rata-Rata')
            ->assertDontSee('myChart');
        $this->assertNull($halaman->viewData('raporTerakhir'));

        PenerbitanRapor::create(['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => today()]);
        $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk()
            ->assertSee('2026/2027')
            ->assertSee(route('siswa.rapot_detail', self::KURIKULUM), false);
    }
}
