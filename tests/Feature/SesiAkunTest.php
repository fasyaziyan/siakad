<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\OrangTua;
use App\Support\ModulSekolah;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Sesi yang sudah login ikut berakhir kalau akunnya dinonaktifkan atau
 * passwordnya diganti di tempat lain. Dulu hanya guru nonaktif yang
 * dikeluarkan; orang tua nonaktif dan akun yang passwordnya dibuat ulang
 * admin tetap login sampai sesinya habis.
 */
class SesiAkunTest extends TestCase
{
    private function login(string $login, string $password = self::PASSWORD)
    {
        return $this->post('/postlogin', ['login' => $login, 'password' => $password]);
    }

    public function test_orang_tua_nonaktif_dikeluarkan_dari_sesinya(): void
    {
        ModulSekolah::simpan($this->sekolah, ['ortu' => true]);
        $akun = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => '081234567890', 'password' => Hash::make(self::PASSWORD), 'aktif' => true]);
        $akun->harus_ganti_password = false;
        $akun->save();
        $akun->anak()->sync([self::SISWA_1]);

        $this->login('081234567890')->assertRedirect('/ortu');
        $this->get('/ortu')->assertOk();

        $akun->forceFill(['aktif' => false])->save();
        $this->app['auth']->forgetGuards(); // request baru membaca akun dari database
        $this->get('/ortu')->assertRedirect('/')->assertSessionHas('nonaktif', 'Akun orang tua ini sudah dinonaktifkan. Hubungi admin sekolah.');
        $this->assertGuest('ortu');
        $this->get('/ortu')->assertRedirect('/login');
    }

    public function test_password_dibuat_ulang_admin_mengeluarkan_sesi_lama(): void
    {
        $this->login(self::NIP_GURU)->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();

        // Admin membuat password baru untuk guru ini (dari sesi lain).
        Guru::whereKey(self::GURU_MAPEL)->update(['password' => Hash::make('password-baru-123')]);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect('/')
            ->assertSessionHas('nonaktif', 'Password akun ini sudah diganti. Silakan login lagi dengan password yang baru.');
        $this->assertGuest('guru');

        $this->login(self::NIP_GURU, 'password-baru-123')->assertRedirect();
        $this->get('/rapot/mapel')->assertOk();
    }

    public function test_ganti_password_sendiri_tetap_login(): void
    {
        $this->login(self::NIP_GURU)->assertRedirect('/dashboard');

        $this->post('/ganti-password', [
            'password_lama' => self::PASSWORD, 'password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1',
        ])->assertSessionHasNoErrors();

        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertOk();
        $this->assertAuthenticated('guru');
    }

    public function test_sesi_lama_tanpa_sidik_tetap_berjalan(): void
    {
        // Sesi yang dibuat sebelum fitur ini (tanpa sidik) tidak dikeluarkan saat deploy.
        $this->actingAs($this->wali, 'guru')->get('/dashboard')->assertOk();
        $this->get('/dashboard')->assertOk();
    }
}
