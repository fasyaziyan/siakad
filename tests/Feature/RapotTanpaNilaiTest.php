<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Services\RapotService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rapot siswa yang belum punya nilai sama sekali dulu error, karena view
 * membaca catatan dan absensi dari $data, variabel loop nilai yang tidak
 * pernah terisi. Sekarang tabel menampilkan "Belum ada nilai untuk semester
 * ini." dan catatan diambil dari baris rapot.
 */
class RapotTanpaNilaiTest extends TestCase
{
    private const PESAN = 'Belum ada nilai untuk semester ini.';

    /** Siswa Budi belum punya baris nilai; baris rapot (catatan) tetap ada. */
    private function hapusNilaiBudi(): void
    {
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->delete();
    }

    /** Kelas tanpa mapel, jadi halaman admin/wali juga tidak membuat baris nilai. */
    private function kosongkanMapelKelas(): void
    {
        DB::table('detnilai')->delete();
        DB::table('mapel')->update(['id_kelas' => null]);
    }

    public function test_data_rapot_kosong_tetap_membawa_catatan(): void
    {
        $this->hapusNilaiBudi();

        $data = app(RapotService::class)->kelasSekarang(Siswa::findOrFail(self::SISWA_1));

        $this->assertTrue($data->nilai->isEmpty());
        $this->assertEquals(0, $data->total);
        $this->assertEquals(0, $data->rataRata);
        $this->assertSame('Pertahankan prestasimu.', $data->catatan->keterangan);
        $this->assertEquals(1, $data->catatan->sakit);
    }

    public function test_halaman_rapot_siswa_tanpa_nilai(): void
    {
        $this->hapusNilaiBudi();

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee(self::PESAN)
            ->assertSee('Pertahankan prestasimu.');
    }

    public function test_halaman_rapot_admin_dan_wali_kelas_tanpa_mapel(): void
    {
        $this->kosongkanMapelKelas();

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()->assertSee(self::PESAN)->assertSee('Pertahankan prestasimu.');
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)
            ->assertOk()->assertSee(self::PESAN)->assertSee('Pertahankan prestasimu.');
    }

    public function test_cetak_pdf_siswa_tanpa_nilai(): void
    {
        $this->hapusNilaiBudi();

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot_cetak/'.self::KURIKULUM)
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->wali, 'guru')->get('/wali/cetak/'.self::SISWA_1)
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_cetak_pdf_tanpa_nilai_dan_tanpa_baris_rapot(): void
    {
        $this->hapusNilaiBudi();
        DB::table('rapot')->where('id_siswa', self::SISWA_1)->delete();

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot_cetak/'.self::KURIKULUM)
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_isi_cetak_rapot_tanpa_nilai(): void
    {
        $this->hapusNilaiBudi();
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $data = app(RapotService::class)->kelasSekarang($siswa);

        $html = view('rapot.cetak', $data->toView() + ['siswa' => $siswa, 'no' => 1])->render();

        $this->assertStringContainsString(self::PESAN, $html);
        $this->assertStringContainsString('Pertahankan prestasimu.', $html);
        $this->assertStringNotContainsString('Pendidikan Agama', $html);
    }

    public function test_isi_cetak_rapot_dengan_nilai_tidak_berubah(): void
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $data = app(RapotService::class)->kelasSekarang($siswa);

        $html = view('rapot.cetak', $data->toView() + ['siswa' => $siswa, 'no' => 1])->render();

        $this->assertStringNotContainsString(self::PESAN, $html);
        $this->assertStringContainsString('INTRAKURIKULER', $html);
        $this->assertStringContainsString('CAPAIAN KOMPETENSI', $html);
        $this->assertStringContainsString('Matematika', $html);
        $this->assertStringContainsString('Pertahankan prestasimu.', $html);
    }
}
