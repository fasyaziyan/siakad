<?php

namespace Tests\Feature;

use App\Models\OrangTua;
use App\Models\PenerbitanRapor;
use App\Models\Pengumuman;
use App\Models\Siswa;
use App\Support\ModulSekolah;
use App\Support\NomorHp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Akun orang tua (modul ortu): login nomor HP, satu akun banyak anak. */
class AkunOrangTuaTest extends TestCase
{
    private function nyalakan(array $modul = ['ortu' => true]): void
    {
        ModulSekolah::simpan($this->sekolah, $modul);
    }

    private function ortu(string $telepon = '081234567890', array $anak = [self::SISWA_1], bool $gantiPassword = false): OrangTua
    {
        $akun = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => $telepon, 'password' => Hash::make(self::PASSWORD), 'aktif' => true]);
        $akun->harus_ganti_password = $gantiPassword;
        $akun->save();
        $akun->anak()->sync($anak);

        return $akun;
    }

    private function login(string $login, string $password = self::PASSWORD)
    {
        return $this->post('/postlogin', ['login' => $login, 'password' => $password]);
    }

    public function test_nomor_hp_dibakukan(): void
    {
        $this->assertSame('081234567890', NomorHp::normalkan('+62 812-3456-7890'));
        $this->assertSame('081234567890', NomorHp::normalkan('6281234567890'));
        $this->assertSame('081234567890', NomorHp::normalkan('0812 3456 7890'));
        $this->assertSame('081234567890', NomorHp::normalkan('81234567890'));
        $this->assertNull(NomorHp::normalkan('0354411318'));
        $this->assertNull(NomorHp::normalkan('0812'));
        $this->assertNull(NomorHp::normalkan(null));
        $this->assertSame('0812-3456-7890', NomorHp::tampil('081234567890'));
    }

    public function test_orang_tua_login_dengan_nomor_hp_hanya_kalau_modul_nyala(): void
    {
        $this->ortu();

        $this->login('081234567890')->assertRedirect('/')->assertSessionHas('error');
        $this->assertFalse(Auth::guard('ortu')->check());

        $this->nyalakan();
        $this->get('/')->assertSee('Orang tua masuk dengan nomor HP');
        $this->login('+62 812-3456-7890')->assertRedirect('/ortu');
        $this->assertTrue(Auth::guard('ortu')->check());
        $this->assertNotNull(OrangTua::first()->terakhir_login_at);

        $this->get('/ortu')->assertOk()->assertSee('Budi')->assertDontSee('Siti');
        $this->post('/logout')->assertRedirect('/');
        $this->assertFalse(Auth::guard('ortu')->check());
    }

    public function test_akun_nonaktif_dan_wajib_ganti_password(): void
    {
        $this->nyalakan();
        $akun = $this->ortu(gantiPassword: true);

        $this->login('081234567890')->assertRedirect('/ortu');
        $this->get('/ortu')->assertRedirect('/ganti-password');
        $this->post('/ganti-password', ['password_lama' => self::PASSWORD, 'password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'])
            ->assertRedirect('/ortu');
        $this->assertFalse($akun->fresh()->harus_ganti_password);
        $this->post('/logout');

        $akun->update(['aktif' => false]);
        $this->login('081234567890', 'rahasia-baru')->assertRedirect('/')->assertSessionHas('nonaktif');
        $this->assertFalse(Auth::guard('ortu')->check());
    }

    public function test_orang_tua_hanya_melihat_anaknya_dan_rapor_yang_terbit(): void
    {
        $this->nyalakan(['ortu' => true, 'presensi' => true]);
        $akun = $this->ortu();

        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertOk()->assertSee('Budi')->assertSee('Hadir');
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_2)->assertNotFound();
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_2.'/rapor/'.self::KURIKULUM)->assertNotFound();

        // Rapor semester berjalan belum terbit.
        PenerbitanRapor::query()->delete();
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertSee('Belum ada rapor yang diterbitkan');
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM)->assertForbidden();

        PenerbitanRapor::create(['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => today()]);
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertSee('2026/2027');
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM)->assertOk()->assertSee('Matematika')
            // Di HP nilainya tampil sebagai daftar, bukan tabel yang harus digeser.
            ->assertSee('md:hidden', false)->assertSeeInOrder(['Kriteria', 'Predikat']);
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM.'/cetak')->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Anak yang sudah lulus tidak tampil lagi.
        Siswa::whereKey(self::SISWA_1)->update(['status' => Siswa::LULUS]);
        $this->actingAs($akun, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertNotFound();
    }

    public function test_orang_tua_tidak_bisa_membuka_halaman_peran_lain(): void
    {
        $this->nyalakan();
        $akun = $this->ortu();

        $this->actingAs($this->siswa, 'siswa')->get('/ortu')->assertRedirect('/login');
        $this->app['auth']->forgetGuards();
        foreach (['/dashboard', '/dashboard2', '/siswa', '/pengumuman', '/orang-tua', '/wali'] as $url) {
            $this->actingAs($akun, 'ortu')->get($url)->assertRedirect('/login');
        }
    }

    public function test_pengumuman_untuk_orang_tua(): void
    {
        $this->nyalakan(['ortu' => true, 'pengumuman' => true]);
        $akun = $this->ortu();
        $dasar = ['isi' => 'Isi', 'untuk_guru' => false, 'untuk_siswa' => false, 'untuk_ortu' => true, 'tampil_mulai' => today()->toDateString()];
        $untuk = Pengumuman::create($dasar + ['judul' => 'Rapat Wali Murid']);
        $kelasLain = Pengumuman::create($dasar + ['judul' => 'Kelas Lain', 'id_kelas' => 'KLS-LAIN']);
        $siswaSaja = Pengumuman::create(['judul' => 'Untuk Siswa Saja', 'untuk_ortu' => false, 'untuk_siswa' => true] + $dasar);

        $this->actingAs($akun, 'ortu')->get('/ortu')->assertOk()
            ->assertSee('Rapat Wali Murid')->assertDontSee('Kelas Lain')->assertDontSee('Untuk Siswa Saja');
        $this->actingAs($akun, 'ortu')->get('/ortu/pengumuman/'.$untuk->id)->assertOk()->assertSee('Rapat Wali Murid');
        $this->actingAs($akun, 'ortu')->get('/ortu/pengumuman/'.$kelasLain->id)->assertNotFound();
        $this->actingAs($akun, 'ortu')->get('/ortu/pengumuman/'.$siswaSaja->id)->assertNotFound();
    }

    public function test_admin_membuat_akun_dari_data_siswa(): void
    {
        $this->nyalakan();
        // Kakak beradik dengan nomor yang sama (beda tulisan), satu tanpa nomor.
        Siswa::whereKey(self::SISWA_1)->update(['telepon_ortu' => '0812-3456-7890', 'nama_ibu' => 'Siti Aminah']);
        Siswa::whereKey(self::SISWA_2)->update(['telepon_ortu' => '+6281234567890']);

        $this->actingAs($this->admin, 'user')->get('/orang-tua')->assertOk()
            ->assertSee('akun baru')->assertSee('Buat akun');

        $hasil = $this->actingAs($this->admin, 'user')->post('/orang-tua/buat-dari-siswa');
        $hasil->assertRedirect();
        $this->assertSame(1, OrangTua::count());
        $akun = OrangTua::first();
        $this->assertSame('081234567890', $akun->telepon);
        $this->assertSame('Siti Aminah', $akun->nama);
        $this->assertTrue($akun->harus_ganti_password);
        $this->assertEqualsCanonicalizing([self::SISWA_1, self::SISWA_2], $akun->anak->pluck('id_siswa')->all());

        $halaman = $this->actingAs($this->admin, 'user')->get($hasil->headers->get('Location'))->assertOk()->assertSee('081234567890');
        preg_match('/<td class="font-mono">(\w{10})<\/td>/', $halaman->getContent(), $cocok);
        $this->assertTrue(Hash::check($cocok[1], $akun->password));

        $token = basename($hasil->headers->get('Location'));
        $this->actingAs($this->admin, 'user')->get('/orang-tua/password/'.$token)->assertOk()->assertDownload();
        $this->actingAs($this->admin, 'user')->get('/orang-tua/password/'.$token)->assertNotFound();

        // Dijalankan lagi: tidak ada akun ganda.
        $this->actingAs($this->admin, 'user')->post('/orang-tua/buat-dari-siswa')->assertRedirect('/orang-tua')->assertSessionHas('success');
        $this->assertSame(1, OrangTua::count());
    }

    public function test_admin_menambah_mengubah_dan_menghapus_akun(): void
    {
        $this->nyalakan();
        $this->actingAs($this->admin, 'user')->post('/orang-tua', ['nama' => 'Pak Ahmad', 'telepon' => '0812 1111 2222', 'anak' => [self::SISWA_2]])
            ->assertRedirect('/orang-tua')->assertSessionHas('password_awal');
        $akun = OrangTua::firstOrFail();
        $this->assertSame('081211112222', $akun->telepon);
        $this->actingAs($this->admin, 'user')->get('/orang-tua/edit/'.$akun->id)->assertOk()->assertSee('Pak Ahmad');

        $this->actingAs($this->admin, 'user')->post('/orang-tua', ['nama' => 'Lain', 'telepon' => '+6281211112222', 'anak' => [self::SISWA_1]])
            ->assertSessionHasErrors(['telepon' => 'Nomor HP ini sudah dipakai akun orang tua lain. Tautkan anaknya ke akun itu.']);
        $this->actingAs($this->admin, 'user')->post('/orang-tua', ['nama' => 'Lain', 'telepon' => '12345', 'anak' => []])
            ->assertSessionHasErrors(['telepon', 'anak']);

        $this->actingAs($this->admin, 'user')->post('/orang-tua/update/'.$akun->id, [
            'nama' => 'Pak Ahmad', 'telepon' => '081211112222', 'anak' => [self::SISWA_1, self::SISWA_2], 'aktif' => '0',
        ])->assertRedirect('/orang-tua');
        $akun->refresh();
        $this->assertFalse($akun->aktif);
        $this->assertCount(2, $akun->anak);

        $lama = $akun->password;
        $this->actingAs($this->admin, 'user')->post('/orang-tua/reset-password/'.$akun->id)->assertSessionHas('password_awal');
        $this->assertNotSame($lama, $akun->fresh()->password);

        $this->actingAs($this->admin, 'user')->post('/orang-tua/delete/'.$akun->id)->assertRedirect('/orang-tua');
        $this->assertSame(0, OrangTua::count());
        $this->assertSame(0, \DB::table('orang_tua_siswa')->count());
    }

    public function test_hanya_admin_yang_mengelola_akun_orang_tua(): void
    {
        $this->nyalakan();
        $this->actingAs($this->wali, 'guru')->post('/orang-tua/buat-dari-siswa')->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get('/orang-tua')->assertForbidden();
        $this->assertSame(0, OrangTua::count());
    }
}
