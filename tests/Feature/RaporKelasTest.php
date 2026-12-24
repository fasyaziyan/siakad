<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\NilaiKokurikuler;
use App\Models\PenerbitanRapor;
use App\Models\Rapot;
use App\Services\RaporKelas;
use App\Support\PengaturanRapor;
use App\Support\SekolahAktif;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/** Penerbitan rapor per kelas, kelengkapan, cetak satu kelas dan leger. */
class RaporKelasTest extends TestCase
{
    private function kelengkapan(): array
    {
        return app(RaporKelas::class)->kelengkapan(Kelas::findOrFail(self::KELAS), self::KURIKULUM)
            ->mapWithKeys(fn ($b) => [$b->siswa->nama => $b->kurang])->all();
    }

    public function test_siswa_hanya_membuka_rapor_yang_sudah_diterbitkan(): void
    {
        PenerbitanRapor::query()->delete();

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot_cetak/'.self::KURIKULUM)->assertForbidden();
        $this->assertSame([], $this->actingAs($this->siswa, 'siswa')
            ->get('/siswa/rapot?draw=1&start=0&length=10', $this->ajaxHeaders())->json('data'));
        // Admin dan wali tetap bisa membukanya.
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)->assertOk();

        $this->actingAs($this->admin, 'user')->get('/penerbitan-rapor')->assertOk()
            ->assertSee('VII - A')->assertSee('Belum terbit')->assertSee('/ 2 siswa');
        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/terbitkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-20'])
            ->assertRedirect('/penerbitan-rapor?kuri='.self::KURIKULUM)->assertSessionHas('success');

        $penerbitan = PenerbitanRapor::sole();
        $this->assertSame('20 Desember 2026', $penerbitan->tanggalRapor());
        $this->assertSame($this->admin->name, $penerbitan->oleh);
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)->assertOk();
        $this->actingAs($this->admin, 'user')->get('/penerbitan-rapor')->assertSee('Terbit')->assertSee('20 Desember 2026');

        // Tanggal rapor di atas tanda tangan, kalau tempat diisi.
        PengaturanRapor::simpan(SekolahAktif::get(), ['tempat' => 'Kediri']);
        $siswa = $this->siswa->fresh();
        $html = view('rapot.cetak', app(\App\Services\RapotService::class)->kelasSekarang($siswa)->toView() + ['siswa' => $siswa, 'no' => 1])->render();
        $this->assertStringContainsString('Kediri, 20 Desember 2026', $html);

        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/batalkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM])
            ->assertSessionHas('success');
        $this->assertSame(0, PenerbitanRapor::count());
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)->assertForbidden();
    }

    public function test_terbitkan_butuh_tanggal_dan_kelas_sekolah_ini(): void
    {
        $this->actingAs($this->wali, 'guru')->post('/penerbitan-rapor/terbitkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-20']);
        $this->assertSame('2026-12-19', PenerbitanRapor::sole()->tanggal->toDateString());

        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/terbitkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM])
            ->assertSessionHasErrors(['tanggal' => 'Isi tanggal rapor.']);
        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/terbitkan', ['id_kelas' => 'KLS-999999', 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-20'])
            ->assertNotFound();
    }

    public function test_kelengkapan_mengikuti_komponen_rapor(): void
    {
        DB::table('rapot')->delete();
        // Nilai Budi dan Siti sudah terisi semua di data contoh.
        $this->assertSame(['Budi Santoso' => ['Ketidakhadiran', 'Catatan wali'], 'Siti Aminah' => ['Ketidakhadiran', 'Catatan wali']], $this->kelengkapan());

        DB::table('detnilai')->where('id_siswa', self::SISWA_2)->where('id_mapel', self::MAPEL_MTK)->update(['nilai' => null]);
        Rapot::create(['id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'keterangan' => 'Baik', 'sakit' => 0, 'izin' => 0, 'alpa' => 1]);
        $kegiatan = Kokurikuler::create(['id_kuri' => self::KURIKULUM, 'nama' => 'Sekolah Hijau', 'dimensi' => ['kolaborasi']]);
        $kegiatan->kelas()->sync([self::KELAS]);
        NilaiKokurikuler::create(['id_kokurikuler' => $kegiatan->id, 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'capaian' => ['kolaborasi' => 'BSH']]);

        $this->assertSame(['Budi Santoso' => [], 'Siti Aminah' => ['Nilai 1 mapel', 'Ketidakhadiran', 'Catatan wali', 'Kokurikuler']], $this->kelengkapan());

        // Komponen yang dimatikan tidak dihitung.
        PengaturanRapor::simpan($this->sekolah, ['komponen' => ['presensi' => false, 'catatan_wali' => false, 'kokurikuler' => false]]);
        $this->assertSame(['Budi Santoso' => [], 'Siti Aminah' => ['Nilai 1 mapel']], $this->kelengkapan());

        $this->actingAs($this->wali, 'guru')->get('/rapor-kelas/'.self::KELAS)->assertOk()
            ->assertSee('1 dari 2 siswa sudah lengkap.')->assertSeeInOrder(['Budi Santoso', 'Lengkap', 'Siti Aminah', '1 / 2', 'Nilai 1 mapel']);
    }

    public function test_wali_hanya_kelas_yang_dia_walikan(): void
    {
        $this->actingAs($this->wali, 'guru')->get('/wali')->assertOk()->assertSee('/rapor-kelas/'.self::KELAS, false);
        $this->actingAs($this->guru, 'guru')->get('/rapor-kelas/'.self::KELAS)->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/rapor-kelas/'.self::KELAS.'/cetak')->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/rapor-kelas/'.self::KELAS.'/leger')->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get('/rapor-kelas/'.self::KELAS)->assertForbidden();
        $this->actingAs($this->admin, 'user')->get('/rapor-kelas/'.self::KELAS.'?kuri=KRK-999999')->assertNotFound();
    }

    public function test_cetak_satu_kelas_dalam_satu_pdf(): void
    {
        $this->actingAs($this->wali, 'guru')->get('/rapor-kelas/'.self::KELAS.'/cetak')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=Rapor_VII-A_2026-2027_Ganjil.pdf');

        $kelas = Kelas::findOrFail(self::KELAS);
        $layanan = app(RaporKelas::class);
        $semua = $layanan->siswa($kelas, self::KURIKULUM)->map(fn ($s) => app(\App\Services\RapotService::class)->semester($s, self::KURIKULUM)->toView() + ['siswa' => $s]);
        $html = view('rapot.cetak_kelas', ['semua' => $semua])->render();
        $this->assertMatchesRegularExpression('/Budi Santoso.*A\. INTRAKURIKULER.*halaman-baru.*Siti Aminah.*A\. INTRAKURIKULER/s', $html);
        $this->assertSame(1, substr_count($html, 'class="halaman-baru"'));
    }

    public function test_leger_nilai_kelas(): void
    {
        Rapot::updateOrCreate(['id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM], ['sakit' => 2, 'izin' => 1, 'alpa' => 0]);

        $response = $this->actingAs($this->admin, 'user')->get('/rapor-kelas/'.self::KELAS.'/leger')->assertOk();
        $this->assertStringContainsString('leger-vii-a-20262027-ganjil.xlsx', (string) $response->headers->get('Content-Disposition'));

        $reader = new Reader();
        $reader->open($response->getFile()->getPathname());
        $baris = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris[] = $row->toArray();
            }
        }
        $reader->close();

        // Pembaca mengisi baris pendek dengan sel kosong sampai selebar lembar.
        $terisi = fn (array $b) => array_filter($b, fn ($v) => $v !== '');
        $this->assertSame(['LEGER NILAI'], $terisi($baris[0]));
        $this->assertSame(['Kelas', 'VII - A'], $terisi($baris[1]));
        // Baris kosong di bawah judul dilewati pembaca.
        $kepala = $baris[3];
        $this->assertSame(['No', 'NISN', 'Nama'], array_slice($kepala, 0, 3));
        $this->assertSame(['Jumlah', 'Rata-rata', 'Sakit', 'Izin', 'Tanpa Keterangan'], array_slice($kepala, -5));
        $budi = array_combine($kepala, $baris[4]);
        $this->assertSame([1, self::NISN_1, 'Budi Santoso', 80, 70, 150, 75, 2, 1, 0],
            [$budi['No'], $budi['NISN'], $budi['Nama'], $budi['Matematika'], $budi['Bahasa Indonesia'], $budi['Jumlah'], $budi['Rata-rata'], $budi['Sakit'], $budi['Izin'], $budi['Tanpa Keterangan']]);
        $this->assertSame('Siti Aminah', $baris[5][2]);
    }

    public function test_migrasi_menerbitkan_rapor_yang_sudah_ada(): void
    {
        $migrasi = require database_path('migrations/2027_01_03_000000_create_penerbitan_rapor.php');
        $migrasi->down();
        $migrasi->up();

        $this->assertSame([[self::KELAS, self::KURIKULUM, 'Data lama', null]],
            PenerbitanRapor::get()->map(fn ($p) => [$p->id_kelas, $p->id_kuri, $p->oleh, $p->tanggal])->all());
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)->assertOk();
    }
}
