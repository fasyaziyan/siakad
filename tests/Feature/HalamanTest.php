<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman utama tiap role harus terbuka tanpa error (status 200).
 *
 * Halaman yang belum dites ada di tests/README.md.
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
            'edit guru' => ['/guru/edit/'.self::GURU_MAPEL],
            'daftar siswa' => ['/siswa'],
            'tambah siswa' => ['/siswa/create'],
            'edit siswa' => ['/siswa/edit/'.self::SISWA_1],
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
            'rapot semua siswa' => ['/nilai/show'],
            'detail rapot siswa' => ['/nilai/show/'.self::SISWA_1],
            'nilai per mapel' => ['/nilai/mapels'],
            'detail nilai mapel' => ['/nilai/mapel/detail/'.self::MAPEL_MTK],
            'jadwal' => ['/nilai/jadwal'],
            'identitas sekolah' => ['/pengaturan-sekolah'],
            'ganti password' => ['/ganti-password'],
        ];
    }

    public static function halamanGuru(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'profil' => ['/profileguru'],
            'ganti password' => ['/ganti-password'],
            'daftar mapel diajar' => ['/rapot/mapel'],
            'isi nilai mapel' => ['/rapot/mapel/'.self::MAPEL_BINDO],
        ];
    }

    public static function halamanWali(): array
    {
        return [
            'daftar kelas wali' => ['/wali'],
            'detail rapot siswa' => ['/wali/rapot/'.self::SISWA_1],
            'profil siswa' => ['/wali/profil/'.self::SISWA_1],
        ];
    }

    public static function halamanSiswa(): array
    {
        return [
            'dashboard' => ['/dashboard2'],
            'profil' => ['/siswa/profil'],
            'daftar rapot' => ['/siswa/rapot'],
            'detail rapot' => ['/siswa/rapot/'.self::KURIKULUM],
            'ganti password' => ['/ganti-password'],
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

    public function test_siswa_perlu_perhatian_dari_nilai_di_bawah_kriteria(): void
    {
        $response = $this->actingAs($this->admin, 'user')
            ->get('/dashboard/perhatian?id_kelas='.self::KELAS)
            ->assertOk();

        // Kriteria 75: Budi 70 di Bahasa Indonesia. Siti (90, 85) tidak masuk.
        $this->assertSame([
            ['nama' => 'Budi Santoso', 'di_bawah' => 1, 'mapel' => 'Bahasa Indonesia', 'alpa' => 0],
        ], $response->json());
    }
}
