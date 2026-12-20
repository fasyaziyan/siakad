<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Siswa;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Login dengan email, NISN atau NIP; batas percobaan; ganti password sendiri
 * untuk semua peran; password baru dari admin yang wajib diganti saat login.
 */
class LoginDanPasswordTest extends TestCase
{
    private function login(string $login, string $password = self::PASSWORD)
    {
        return $this->post('/postlogin', ['login' => $login, 'password' => $password]);
    }

    private function keluar(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
    }

    // Login

    public function test_form_login_memakai_email_nisn_atau_nip(): void
    {
        $this->get('/')->assertOk()->assertSee('name="login"', false)->assertSee('Email, NISN atau NIP');
    }

    public function test_siswa_login_dengan_nisn(): void
    {
        $this->login(self::NISN_1)->assertRedirect('/dashboard2');
        $this->assertAuthenticatedAs($this->siswa, 'siswa');
    }

    public function test_guru_login_dengan_nip_atau_email(): void
    {
        $this->login(self::NIP_GURU)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->guru, 'guru');

        $this->keluar();
        $this->login('guru@siakad.test')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->guru, 'guru');
    }

    public function test_admin_login_dengan_email_dan_form_lama_tetap_jalan(): void
    {
        $this->post('/postlogin', ['email' => 'admin@siakad.test', 'password' => self::PASSWORD])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->admin, 'user');
    }

    public function test_siswa_tanpa_email_tetap_bisa_login_dengan_nisn(): void
    {
        DB::table('siswa')->where('id_siswa', self::SISWA_2)->update(['email' => null]);

        $this->login(self::NISN_2)->assertRedirect('/dashboard2');
        $this->assertAuthenticatedAs(Siswa::findOrFail(self::SISWA_2), 'siswa');
    }

    public function test_nisn_nip_atau_password_salah_ditolak(): void
    {
        $this->login(self::NISN_1, 'salah')->assertRedirect('/')->assertSessionHas('error');
        $this->login('9999999999')->assertRedirect('/')->assertSessionHas('error');
        $this->login('')->assertRedirect('/')->assertSessionHas('error');

        // ID internal bukan kunci login.
        $this->login(self::SISWA_1)->assertRedirect('/')->assertSessionHas('error');

        $this->assertGuest('user');
        $this->assertGuest('guru');
        $this->assertGuest('siswa');
    }

    public function test_login_dibatasi_lima_kali_salah_per_menit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->login(self::NISN_1, 'salah'.$i);
        }

        $this->login(self::NISN_1)->assertRedirect('/');
        $this->assertStringStartsWith('Terlalu banyak percobaan.', session('error'));
        $this->assertGuest('siswa');

        // Akun lain tidak ikut terkunci.
        $this->login(self::NISN_2)->assertRedirect('/dashboard2');

        $this->travel(61)->seconds();
        $this->keluar();
        $this->login(self::NISN_1)->assertRedirect('/dashboard2');
    }

    public function test_login_berhasil_mengganti_sesi(): void
    {
        $this->get('/');
        $sebelum = session()->getId();

        $this->login(self::NISN_1);

        $this->assertNotSame($sebelum, session()->getId());
    }

    public function test_guru_nonaktif_tidak_bisa_login(): void
    {
        DB::table('guru')->where('id_guru', self::GURU_MAPEL)->update(['aktif' => false]);

        $this->login(self::NIP_GURU)->assertRedirect('/')
            ->assertSessionHas('nonaktif', 'Akun guru ini sudah dinonaktifkan. Hubungi admin sekolah.');
        $this->assertGuest('guru');
    }

    public function test_guru_yang_dinonaktifkan_keluar_dari_sesinya(): void
    {
        $this->actingAs($this->guru, 'guru')->get('/dashboard')->assertOk();

        DB::table('guru')->where('id_guru', self::GURU_MAPEL)->update(['aktif' => false]);
        $this->app['auth']->forgetGuards();

        $this->actingAs(Guru::findOrFail(self::GURU_MAPEL), 'guru')->get('/dashboard')->assertRedirect('/')->assertSessionHas('nonaktif');
        $this->assertGuest('guru');
    }

    public function test_logout_hanya_lewat_post(): void
    {
        $this->actingAs($this->admin, 'user');
        $this->get('/logout')->assertStatus(405);
        $this->assertAuthenticated('user');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest('user');
    }

    // Ganti password sendiri

    public static function akun(): array
    {
        return ['admin' => ['admin'], 'guru' => ['guru'], 'siswa' => ['siswa']];
    }

    private function akunPeran(string $peran): array
    {
        return match ($peran) {
            'admin' => [$this->admin, 'user', '/dashboard'],
            'guru' => [$this->guru, 'guru', '/dashboard'],
            'siswa' => [$this->siswa, 'siswa', '/dashboard2'],
        };
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('akun')]
    public function test_semua_peran_bisa_ganti_password(string $peran): void
    {
        [$akun, $guard, $dashboard] = $this->akunPeran($peran);

        $this->actingAs($akun, $guard)->get('/ganti-password')->assertOk()->assertSee('Password sekarang');

        $this->actingAs($akun, $guard)->post('/ganti-password', [
            'password_lama' => self::PASSWORD,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect($dashboard)->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru-123', $akun->fresh()->password));
    }

    public function test_ganti_password_dicek(): void
    {
        $this->actingAs($this->siswa, 'siswa');

        $this->post('/ganti-password', ['password_lama' => 'salah', 'password' => 'password-baru-123', 'password_confirmation' => 'password-baru-123'])
            ->assertSessionHasErrors(['password_lama' => 'Password sekarang salah.']);
        $this->post('/ganti-password', ['password_lama' => self::PASSWORD, 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors(['password' => 'Password baru minimal 8 karakter.']);
        $this->post('/ganti-password', ['password_lama' => self::PASSWORD, 'password' => 'password-baru-123', 'password_confirmation' => 'beda-sekali-123'])
            ->assertSessionHasErrors(['password' => 'Konfirmasi password baru tidak sama.']);
        $this->post('/ganti-password', ['password_lama' => self::PASSWORD, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(self::PASSWORD, $this->siswa->fresh()->password));
    }

    public function test_alamat_lama_ganti_password_guru_diarahkan(): void
    {
        $this->actingAs($this->guru, 'guru')->get('/guru/change_password')->assertRedirect('/ganti-password');
    }

    // Password baru dari admin

    public static function resetOlehAdmin(): array
    {
        return [
            'guru' => ['/guru/reset-password/'.self::GURU_MAPEL, 'guru', 'guru@siakad.test'],
            'siswa' => ['/siswa/reset-password/'.self::SISWA_1, 'siswa', self::NISN_1],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('resetOlehAdmin')]
    public function test_admin_membuat_password_baru_yang_wajib_diganti(string $url, string $guard, string $login): void
    {
        $this->actingAs($this->admin, 'user')->from('/halaman-sebelumnya')->post($url)->assertRedirect('/halaman-sebelumnya');

        $akun = session('password_awal');
        $this->assertSame($login, $akun['email']);
        $this->assertSame(10, strlen($akun['password']));

        // Password lama tidak berlaku, password baru wajib diganti dulu.
        $this->keluar();
        $this->login($login)->assertRedirect('/')->assertSessionHas('error');
        $this->login($login, $akun['password']);
        $this->assertAuthenticated($guard);

        $dashboard = $guard === 'siswa' ? '/dashboard2' : '/dashboard';
        $this->get($dashboard)->assertRedirect('/ganti-password');
        $this->get('/ganti-password')->assertOk()->assertSee('Password akunmu dibuat oleh admin');

        $this->post('/ganti-password', ['password_lama' => $akun['password'], 'password' => 'punyaku-sendiri-1', 'password_confirmation' => 'punyaku-sendiri-1'])
            ->assertRedirect($dashboard);
        $this->get($dashboard)->assertOk();
    }

    public function test_akun_baru_dari_admin_wajib_ganti_password(): void
    {
        $this->actingAs($this->admin, 'user')->post('/admin', ['name' => 'Admin Dua', 'email' => 'admin2@siakad.test', 'password' => 'diketik-admin-1']);
        $this->assertTrue(User::where('email', 'admin2@siakad.test')->firstOrFail()->harus_ganti_password);

        $this->keluar();
        $this->login('admin2@siakad.test', 'diketik-admin-1')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/ganti-password');
        $this->get('/guru')->assertRedirect('/ganti-password');

        // Logout tetap bisa.
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest('user');
    }

    public function test_admin_tidak_membuat_password_baru_untuk_dirinya_sendiri(): void
    {
        $sebelum = $this->admin->password;

        $this->actingAs($this->admin, 'user')->post('/admin/reset-password/'.$this->admin->id)->assertSessionHasErrors('password');
        $this->assertSame($sebelum, $this->admin->fresh()->password);
    }

    public function test_guru_dan_siswa_tidak_bisa_membuat_password_baru_akun_lain(): void
    {
        $this->actingAs($this->guru, 'guru')->post('/siswa/reset-password/'.self::SISWA_1)->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->post('/guru/reset-password/'.self::GURU_WALI)->assertForbidden();

        $this->assertTrue(Hash::check(self::PASSWORD, $this->siswa->fresh()->password));
    }

    public function test_halaman_ubah_menampilkan_tombol_password_baru(): void
    {
        $this->actingAs($this->admin, 'user')->get('/guru/edit/'.self::GURU_MAPEL)->assertOk()->assertSee('Buat password baru');
        $this->actingAs($this->admin, 'user')->get('/siswa/edit/'.self::SISWA_1)->assertOk()->assertSee('Buat password baru');
        $this->actingAs($this->admin, 'user')->get('/admin/edit/'.$this->admin->id)->assertOk()->assertDontSee('Buat password baru');
    }
}
