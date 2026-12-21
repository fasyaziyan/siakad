<?php

namespace Tests\Feature;

use App\Support\ModulSekolah;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Pesan validasi bawaan Laravel tampil dalam bahasa Indonesia
 * (resources/lang/id), bukan "The nama may not be greater than 255 characters".
 */
class BahasaIndonesiaTest extends TestCase
{
    public function test_bahasa_aplikasi_indonesia(): void
    {
        $this->assertSame('id', app()->getLocale());
    }

    public function test_pesan_validasi_bawaan_berbahasa_indonesia(): void
    {
        $pesan = Validator::make(
            ['nama' => str_repeat('a', 300), 'piket' => 'satu', 'email' => 'bukan-email'],
            ['nama' => 'max:255', 'piket' => 'array', 'email' => 'email', 'predikat' => 'required', 'id_kelas' => 'required'],
        )->errors();

        $this->assertSame('Nama tidak boleh lebih dari 255 karakter.', $pesan->first('nama'));
        $this->assertSame('Guru piket harus berupa daftar.', $pesan->first('piket'));
        $this->assertSame('Email harus berupa alamat email yang valid.', $pesan->first('email'));
        $this->assertSame('Predikat wajib diisi.', $pesan->first('predikat'));
        $this->assertSame('Kelas wajib diisi.', $pesan->first('id_kelas'));
    }

    public function test_pesan_validasi_lewat_form_berbahasa_indonesia(): void
    {
        // Form guru piket tidak menulis pesannya sendiri, jadi memakai pesan bawaan.
        ModulSekolah::simpan($this->sekolah, ['presensi' => true]);

        $this->actingAs($this->admin, 'user')
            ->from('/presensi')
            ->post('/presensi/piket', ['piket' => 'satu'])
            ->assertSessionHasErrors(['piket' => 'Guru piket harus berupa daftar.']);
    }

    public function test_semua_pesan_bawaan_sudah_diterjemahkan(): void
    {
        $en = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
        $id = require resource_path('lang/id/validation.php');

        $kunci = fn (array $baris) => collect(Arr::dot(Arr::except($baris, ['custom', 'attributes'])))->keys()->sort()->values()->all();

        $this->assertSame([], array_values(array_diff($kunci($en), $kunci($id))));
    }
}
