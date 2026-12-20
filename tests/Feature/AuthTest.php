<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_halaman_login_tampil(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('postlogin'), false);
    }

    public function test_admin_bisa_login(): void
    {
        $this->post('/postlogin', ['email' => 'admin@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->admin, 'user');
        $this->get('/dashboard')->assertOk()->assertSee('Admin Sekolah');
    }

    public function test_guru_bisa_login(): void
    {
        $this->post('/postlogin', ['email' => 'guru@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->guru, 'guru');
        $this->get('/dashboard')->assertOk()->assertSee('Guru Mapel');
    }

    public function test_wali_kelas_bisa_login_dan_melihat_menu_wali(): void
    {
        $this->post('/postlogin', ['email' => 'wali@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->wali, 'guru');
        $this->get('/dashboard')->assertOk()->assertSee(route('wali.index_rapot'), false);
    }

    public function test_siswa_bisa_login(): void
    {
        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard2');

        $this->assertAuthenticatedAs($this->siswa, 'siswa');
        $this->get('/dashboard2')->assertOk()->assertSee('Budi Santoso');
    }

    public function test_password_salah_ditolak(): void
    {
        $this->post('/postlogin', ['email' => 'admin@siakad.test', 'password' => 'salah'])
            ->assertRedirect('/')
            ->assertSessionHas('error');

        $this->assertGuest('user');
        $this->assertGuest('guru');
        $this->assertGuest('siswa');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/siswa/rapot')->assertRedirect(route('login'));
    }

    public function test_logout(): void
    {
        $this->actingAs($this->siswa, 'siswa');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest('siswa');

        // Logout hanya lewat POST (form dengan token CSRF).
        $this->actingAs($this->siswa, 'siswa')->get('/logout')->assertStatus(405);
    }
}
