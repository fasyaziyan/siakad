<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Validasi form master data sekarang lewat FormRequest, dan parameter route
 * memakai route model binding. Pesan error dan URL tidak berubah.
 */
class ValidasiDanRouteTest extends TestCase
{
    public static function formKosong(): array
    {
        return [
            'tambah guru' => ['/guru/create', '/guru', ['nip' => 'NIP harus diisi!', 'nama_guru' => 'Nama harus diisi!']],
            'ubah guru' => ['/guru/edit/'.self::GURU_MAPEL, '/guru/update/'.self::GURU_MAPEL, ['nama_guru' => 'Nama harus diisi!']],
            'tambah siswa' => ['/siswa/create', '/siswa', ['nisn' => 'NISN harus diisi!', 'id_kelas' => 'Kelas harus diisi!']],
            'ubah siswa' => ['/siswa/edit/'.self::SISWA_1, '/siswa/update/'.self::SISWA_1, ['nama' => 'Nama harus diisi!']],
            'tambah kelas' => ['/kelas/create', '/kelas', ['nama_kelas' => 'Nama Kelas harus diisi!', 'id_wali' => 'Wali kelas harus dipilih!']],
            'ubah kelas' => ['/kelas/edit/'.self::KELAS, '/kelas/update/'.self::KELAS, ['nama_kelas' => 'Nama Kelas harus diisi!']],
            'tambah mapel' => ['/mapel/create', '/mapel', ['nama_mapel' => 'Nama mapel harus diisi!']],
            'ubah mapel' => ['/mapel/edit/'.self::MAPEL_MTK, '/mapel/update/'.self::MAPEL_MTK, ['id_kelas' => 'Kelas harus diisi!']],
            'tambah kurikulum' => ['/kurikulum/create', '/kurikulum', ['semester' => 'Semester harus diisi']],
            'ubah kurikulum' => ['/kurikulum/edit/'.self::KURIKULUM, '/kurikulum/update/'.self::KURIKULUM, ['tahun_ajaran1' => 'Tahun ajaran 1 harus diisi']],
            'tambah tingkat' => ['/tingkat/create', '/tingkat', ['nama_tingkat' => 'Nama tingkat harus diisi!']],
            'ubah tingkat' => ['/tingkat/edit/'.self::TINGKAT, '/tingkat/update/'.self::TINGKAT, ['nama_tingkat' => 'Nama tingkat harus diisi!']],
        ];
    }

    #[DataProvider('formKosong')]
    public function test_form_kosong_kembali_dengan_pesan_yang_sama(string $dari, string $kirim, array $pesan): void
    {
        $this->actingAs($this->admin, 'user')
            ->from($dari)
            ->post($kirim, [])
            ->assertRedirect($dari)
            ->assertSessionHasErrors($pesan);
    }

    public function test_ubah_mapel_yang_valid_tetap_tersimpan(): void
    {
        // Tambah data baru memakai IdGenerator yang hanya jalan di MySQL/MariaDB,
        // jadi yang dites di SQLite adalah ubah data.
        $this->actingAs($this->admin, 'user')
            ->post('/mapel/update/'.self::MAPEL_MTK, ['id_mapel' => self::MAPEL_MTK, 'nama_mapel' => 'Matematika Wajib', 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS])
            ->assertRedirect(route('mapel.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mapel', ['id_mapel' => self::MAPEL_MTK, 'nama_mapel' => 'Matematika Wajib', 'id_guru' => self::GURU_MAPEL]);
    }

    public function test_ubah_kurikulum_lewat_route_model_binding(): void
    {
        // Kurikulum yang belum dipakai (yang sudah punya nilai dikunci, lihat PenjagaDataTest).
        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => 'KRK-000002', 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'user')
            ->post('/kurikulum/update/KRK-000002', ['tahun_ajaran1' => '2027', 'tahun_ajaran2' => '2028', 'semester' => 'Genap', 'id_kuri' => 'KRK-000002'])
            ->assertRedirect(route('kurikulum.index'));

        $this->assertDatabaseHas('kurikulum', ['id_kuri' => 'KRK-000002', 'tahun_ajaran' => '2027/2028', 'semester' => 'Genap']);
    }

    public static function idTidakAda(): array
    {
        return [
            'edit kelas' => ['/kelas/edit/KLS-999999'],
            'detail kelas' => ['/kelas/show/KLS-999999'],
            'absen kelas' => ['/kelas/absen/KLS-999999'],
            'edit guru' => ['/guru/edit/1'],
            'edit siswa' => ['/siswa/edit/9999999999'],
            'edit mapel' => ['/mapel/edit/MPL-999999'],
            'edit kurikulum' => ['/kurikulum/edit/KRK-999999'],
            'edit tingkat' => ['/tingkat/edit/TKT-9999'],
            'edit admin' => ['/admin/edit/999'],
            'detail rapot' => ['/nilai/show/9999999999'],
            'nilai per mapel' => ['/nilai/mapel/detail/MPL-999999'],
        ];
    }

    #[DataProvider('idTidakAda')]
    public function test_id_yang_tidak_ada_menjadi_404(string $url): void
    {
        $this->actingAs($this->admin, 'user')->get($url)->assertNotFound();
    }

    public function test_role_lain_tetap_403_untuk_id_yang_tidak_ada(): void
    {
        // Cek role berjalan sebelum route model binding, jadi siswa tidak bisa
        // menebak id mana yang ada dari beda 403 dan 404.
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/edit/9999999999')->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/wali/rapot/9999999999')->assertForbidden();
    }

    public function test_wali_kelas_mendapat_404_untuk_siswa_yang_tidak_ada(): void
    {
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/9999999999')->assertNotFound();
        $this->actingAs($this->wali, 'guru')->get('/wali/cetak/9999999999')->assertNotFound();
    }
}
