<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Endpoint ajax yang dipanggil DataTables (Yajra) di halaman daftar.
 * Tiap endpoint harus membalas JSON DataTables dengan jumlah baris yang benar.
 */
class DataTablesTest extends TestCase
{
    public static function endpointAdmin(): array
    {
        return [
            'admin' => ['/admin', 1],
            'guru' => ['/guru', 2],
            'siswa' => ['/siswa', 2],
            'kelas' => ['/kelas', 1],
            'mapel' => ['/mapel', 2],
            'kurikulum' => ['/kurikulum', 1],
            'tingkat' => ['/tingkat', 1],
            'rapot semua siswa' => ['/nilai/show', 2],
            'mapel per kelas' => ['/nilai/showmapel/'.self::KELAS, 2],
            'jadwal' => ['/nilai/jadwal', 1],
        ];
    }

    #[DataProvider('endpointAdmin')]
    public function test_datatables_admin(string $url, int $jumlah): void
    {
        $this->actingAs($this->admin, 'user')
            ->get($url, $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('recordsTotal', $jumlah)
            ->assertJsonCount($jumlah, 'data');
    }

    public function test_datatables_siswa_memuat_relasi_kelas_dan_tingkat(): void
    {
        $this->actingAs($this->admin, 'user')
            ->get('/siswa', $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Budi Santoso')
            ->assertJsonPath('data.0.kelas.nama_kelas', 'A')
            ->assertJsonPath('data.0.kelas.tingkat.nama_tingkat', 'VII');
    }

    public function test_datatables_mapel_yang_diajar_guru(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->get('/rapot/mapel', $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.nama_mapel', 'Bahasa Indonesia');
    }

    public function test_datatables_siswa_di_kelas_wali(): void
    {
        $this->actingAs($this->wali, 'guru')
            ->get('/wali/'.self::KELAS, $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('data.0.nama', 'Budi Santoso')
            ->assertJsonPath('data.1.nama', 'Siti Aminah');
    }

    public function test_datatables_daftar_rapot_siswa(): void
    {
        $this->actingAs($this->siswa, 'siswa')
            ->get('/siswa/rapot', $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.id_kuri', self::KURIKULUM)
            ->assertJsonPath('data.0.kurikulum.tahun_ajaran', '2026/2027');
    }
}
