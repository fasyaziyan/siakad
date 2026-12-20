<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Edit admin dulu selalu menimpa password dengan Hash::make(null), karena
 * form edit tidak punya kolom password. Akibatnya admin tidak bisa login
 * lagi dengan password lamanya.
 */
class EditAdminTest extends TestCase
{
    public function test_edit_nama_dan_email_tidak_mengubah_password(): void
    {
        $hashLama = $this->admin->password;

        $this->actingAs($this->admin, 'user')
            ->post('/admin/update/1', ['name' => 'Admin Baru', 'email' => 'baru@siakad.test'])
            ->assertRedirect(route('admin.index'));

        $admin = User::findOrFail(1);
        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame('baru@siakad.test', $admin->email);
        $this->assertSame($hashLama, $admin->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $admin->password));
    }

    public function test_password_kosong_tidak_mengubah_password(): void
    {
        $hashLama = $this->admin->password;

        $this->actingAs($this->admin, 'user')
            ->post('/admin/update/1', ['name' => 'Admin Sekolah', 'email' => 'admin@siakad.test', 'password' => ''])
            ->assertRedirect(route('admin.index'));

        $this->assertSame($hashLama, User::findOrFail(1)->password);
    }

    public function test_password_baru_tetap_bisa_diganti(): void
    {
        $this->actingAs($this->admin, 'user')
            ->post('/admin/update/1', ['name' => 'Admin Sekolah', 'email' => 'admin@siakad.test', 'password' => 'rahasia-baru'])
            ->assertRedirect(route('admin.index'));

        $admin = User::findOrFail(1);
        $this->assertTrue(Hash::check('rahasia-baru', $admin->password));
        $this->assertFalse(Hash::check(self::PASSWORD, $admin->password));
    }

    public function test_admin_masih_bisa_login_setelah_diedit(): void
    {
        $this->actingAs($this->admin, 'user')
            ->post('/admin/update/1', ['name' => 'Admin Baru', 'email' => 'admin@siakad.test']);

        $this->assertTrue(auth('user')->validate(['email' => 'admin@siakad.test', 'password' => self::PASSWORD]));
    }
}
