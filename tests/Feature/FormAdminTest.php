<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Form admin. Dulu nama kosong berakhir error 500, password kosong diterima,
 * dan admin bisa menghapus akunnya sendiri (sekolah bisa tanpa admin).
 */
class FormAdminTest extends TestCase
{
    private function isian(array $isi = []): array
    {
        return $isi + ['name' => 'Admin Dua', 'email' => 'admin2@siakad.test', 'password' => 'rahasia-1'];
    }

    public static function isianSalah(): array
    {
        return [
            'nama kosong' => ['name', '', 'Nama harus diisi!'],
            'nama terlalu panjang' => ['name', str_repeat('a', 256), 'Nama maksimal 255 karakter!'],
            'password kosong' => ['password', '', 'Password harus diisi!'],
            'password pendek' => ['password', '1234567', 'Password minimal 8 karakter!'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_tambah_admin_dengan_isian_salah_ditolak(string $kolom, string $isi, string $pesan): void
    {
        $this->actingAs($this->admin, 'user')->from('/admin/create')->post('/admin', $this->isian([$kolom => $isi]))
            ->assertRedirect('/admin/create')
            ->assertSessionHasErrors([$kolom => $pesan]);

        $this->assertSame(1, User::count());
    }

    public function test_tambah_admin(): void
    {
        $this->actingAs($this->admin, 'user')->post('/admin', $this->isian())
            ->assertSessionHasNoErrors()->assertRedirect('/admin');

        $baru = User::where('email', 'admin2@siakad.test')->firstOrFail();
        $this->assertSame('Admin Dua', $baru->name);
        $this->assertTrue(Hash::check('rahasia-1', $baru->password));
    }

    public function test_ubah_admin_dengan_nama_kosong_atau_password_pendek_ditolak(): void
    {
        $this->actingAs($this->admin, 'user')->post('/admin/update/1', $this->isian(['name' => '', 'password' => 'pendek']))
            ->assertSessionHasErrors(['name' => 'Nama harus diisi!', 'password' => 'Password minimal 8 karakter!']);

        $this->assertSame('Admin Sekolah', $this->admin->fresh()->name);
        $this->assertTrue(Hash::check(self::PASSWORD, $this->admin->fresh()->password));
    }

    public function test_akun_sendiri_tidak_bisa_dihapus(): void
    {
        User::create(['name' => 'Admin Dua', 'email' => 'admin2@siakad.test', 'password' => Hash::make(self::PASSWORD)]);

        $this->actingAs($this->admin, 'user')->post('/admin/delete/1', [], $this->ajaxHeaders())
            ->assertStatus(422)
            ->assertJsonPath('message', 'Akunmu sendiri tidak bisa dihapus. Minta admin lain yang menghapusnya.');
        $this->actingAs($this->admin, 'user')->from('/admin')->post('/admin/delete/1')
            ->assertRedirect('/admin')->assertSessionHas('gagal');
        $this->actingAs($this->admin, 'user')->withSession(['gagal' => 'Akunmu sendiri'])->get('/admin')->assertSee('Akunmu sendiri');

        $this->assertNotNull(User::find(1));
    }

    public function test_admin_lain_bisa_dihapus(): void
    {
        $lain = User::create(['name' => 'Admin Dua', 'email' => 'admin2@siakad.test', 'password' => Hash::make(self::PASSWORD)]);

        $this->actingAs($this->admin, 'user')->post('/admin/delete/'.$lain->id, [], $this->ajaxHeaders())->assertOk();

        $this->assertNull(User::find($lain->id));
        $this->assertNotNull(User::find(1));
    }
}
