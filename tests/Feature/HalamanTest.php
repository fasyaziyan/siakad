<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman utama tiap role harus terbuka tanpa error (status 200).
 *
 * Halaman yang sudah rusak sejak sebelum upgrade tidak dimasukkan di sini;
 * daftarnya ada di tests/README.md.
 */
class HalamanTest extends TestCase
{
    public static function halamanAdmin(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'home' => ['/home'],
            'daftar admin' => ['/admin'],
            'tambah admin' => ['/admin/create'],
            'edit admin' => ['/admin/edit/1'],
            'daftar guru' => ['/guru'],
            'tambah guru' => ['/guru/create'],
            'edit guru' => ['/guru/edit/'.self::NIP_GURU],
            'daftar siswa' => ['/siswa'],
            'tambah siswa' => ['/siswa/create'],
            'edit siswa' => ['/siswa/edit/'.self::NISN_1],
            'daftar kelas' => ['/kelas'],
            'tambah kelas' => ['/kelas/create'],
            'edit kelas' => ['/kelas/edit/'.self::KELAS],
            'detail kelas' => ['/kelas/show/'.self::KELAS],
            'daftar mapel' => ['/mapel'],
            'tambah mapel' => ['/mapel/create'],
            'edit mapel' => ['/mapel/edit/'.self::MAPEL_MTK],
            'daftar kurikulum' => ['/kurikulum'],
            'tambah kurikulum' => ['/kurikulum/create'],
            'edit kurikulum' => ['/kurikulum/edit/'.self::KURIKULUM],
            'daftar tingkat' => ['/tingkat'],
            'tambah tingkat' => ['/tingkat/create'],
            'edit tingkat' => ['/tingkat/edit/'.self::TINGKAT],
            'input rapot kelas VII' => ['/rapot/create'],
            'input rapot kelas VIII' => ['/rapot/create2'],
            'input rapot kelas IX' => ['/rapot/create3'],
            'rapot semua siswa' => ['/nilai/show'],
            'detail rapot siswa' => ['/nilai/show/'.self::NISN_1],
            'nilai per mapel' => ['/nilai/mapels'],
            'detail nilai mapel' => ['/nilai/mapel/detail/'.self::MAPEL_MTK],
            'jadwal' => ['/nilai/jadwal'],
            'spp' => ['/spp'],
            'staff' => ['/staff'],
            'users' => ['/users'],
        ];
    }

    public static function halamanGuru(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'profil' => ['/profileguru'],
            'ganti password' => ['/guru/change_password'],
            'daftar mapel diajar' => ['/rapot/mapel'],
            'isi nilai mapel' => ['/rapot/mapel/'.self::MAPEL_BINDO],
        ];
    }

    public static function halamanWali(): array
    {
        return [
            'daftar kelas wali' => ['/wali'],
            'detail rapot siswa' => ['/wali/rapot/'.self::NISN_1],
            'profil siswa' => ['/wali/profil/'.self::NISN_1],
        ];
    }

    public static function halamanSiswa(): array
    {
        return [
            'dashboard' => ['/dashboard2'],
            'profil' => ['/siswa/profil'],
            'daftar rapot' => ['/siswa/rapot'],
            'detail rapot' => ['/siswa/rapot/'.self::KURIKULUM],
        ];
    }

    #[DataProvider('halamanAdmin')]
    public function test_halaman_admin(string $url): void
    {
        $this->actingAs($this->admin, 'user')->get($url)->assertOk();
    }

    #[DataProvider('halamanGuru')]
    public function test_halaman_guru(string $url): void
    {
        $this->actingAs($this->guru, 'guru')->get($url)->assertOk();
    }

    #[DataProvider('halamanWali')]
    public function test_halaman_wali_kelas(string $url): void
    {
        $this->actingAs($this->wali, 'guru')->get($url)->assertOk();
    }

    #[DataProvider('halamanSiswa')]
    public function test_halaman_siswa(string $url): void
    {
        $this->actingAs($this->siswa, 'siswa')->get($url)->assertOk();
    }

    public function test_detail_rapot_siswa_menampilkan_nilai(): void
    {
        $this->actingAs($this->siswa, 'siswa')
            ->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('Matematika')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('Budi Santoso');
    }

    public function test_peringkat_kelas_urut_dari_nilai_tertinggi(): void
    {
        $response = $this->actingAs($this->admin, 'user')
            ->get('/dashboard/peringkat?id_kelas='.self::KELAS)
            ->assertOk();

        // Siti: 90 + 85 = 175, Budi: 80 + 70 = 150.
        $this->assertSame(['Siti Aminah' => 175, 'Budi Santoso' => 150], $response->json());
    }
}
