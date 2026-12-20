<?php

namespace Tests\Feature;

use App\Livewire\GuruChangePassword;
use App\Models\Guru;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Komponen Livewire ganti password di halaman guru. */
class GantiPasswordGuruTest extends TestCase
{
    public function test_halaman_ganti_password_memuat_komponen_livewire(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->get('/guru/change_password')
            ->assertOk()
            ->assertSeeLivewire(GuruChangePassword::class);
    }

    public function test_guru_bisa_ganti_password(): void
    {
        Livewire::actingAs($this->guru, 'guru')
            ->test(GuruChangePassword::class)
            ->set('oldPassword', self::PASSWORD)
            ->set('newPassword', 'passwordbaru')
            ->set('newPasswordConfirmation', 'passwordbaru')
            ->call('changePassword')
            ->assertHasNoErrors()
            ->assertDispatched('swal:modal', title: 'Berhasil', icon: 'success');

        $this->assertTrue(Hash::check('passwordbaru', Guru::find(self::GURU_MAPEL)->password));
    }

    public function test_password_lama_salah_ditolak(): void
    {
        Livewire::actingAs($this->guru, 'guru')
            ->test(GuruChangePassword::class)
            ->set('oldPassword', 'bukanpassword')
            ->set('newPassword', 'passwordbaru')
            ->set('newPasswordConfirmation', 'passwordbaru')
            ->call('changePassword')
            ->assertHasErrors(['oldPassword'])
            ->assertNotDispatched('swal:modal');

        $this->assertTrue(Hash::check(self::PASSWORD, Guru::find(self::GURU_MAPEL)->password));
    }

    public function test_validasi_saat_mengetik(): void
    {
        Livewire::actingAs($this->guru, 'guru')
            ->test(GuruChangePassword::class)
            ->set('newPassword', 'pendek')
            ->assertHasErrors(['newPassword' => 'min'])
            ->set('newPassword', 'cukuppanjang')
            ->set('newPasswordConfirmation', 'beda')
            ->assertHasErrors(['newPasswordConfirmation' => 'same']);
    }
}
