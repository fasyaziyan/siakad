<?php

namespace Tests\Feature;

use App\Models\LogAkses;
use App\Models\NilaiTp;
use App\Models\TujuanPembelajaran;
use App\Services\ERapor\PengisiNilai;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

/**
 * Mengisi format nilai rapor dari e-Rapor. Contoh filenya dibuat di sini,
 * mengikuti gambar di Panduan e-Rapor SLB 2025.1 halaman 148: judul di baris 3
 * dan 6, kolom B sampai D serta baris 4 dan 5 tersembunyi, kolom validasi
 * berisi rumus. Isi kolom tersembunyi aslinya tidak diketahui.
 */
class ERaporTest extends TestCase
{
    private const TP_1 = 'Menentukan ide pokok teks eksposisi.';
    private const TP_2 = 'Menulis teks prosedur';

    protected function setUp(): void
    {
        parent::setUp();
        // Halaman ini hanya untuk sekolah yang memakai e-Rapor, bukan madrasah.
        $this->sekolah->update(['naungan' => 'kemendikdasmen']);
    }

    /** @param  list<array{0: string, 1: string}>  $siswa  [nisn, nama] */
    private function format(array $siswa, string $jenis = 'Xlsx', ?array $tp = null, ?callable $ubah = null): UploadedFile
    {
        $tp ??= ['TP.11210' => 'menentukan ide pokok teks eksposisi', 'TP.1127' => 'menulis teks prosedur'];
        $buku = new Spreadsheet();
        $s = $buku->getActiveSheet();
        $s->setCellValue('A1', 'FORMAT IMPORT NILAI RAPOR BAHASA INDONESIA, KELAS KELAS 7 A');
        foreach (['A3' => 'NO', 'B3' => 'ID', 'E3' => 'NISN', 'F3' => 'NAMA SISWA', 'G3' => 'NILAI RAPOR', 'H3' => 'TINGKAT KETERCAPAIAN TP', 'P3' => 'VALIDASI', 'P6' => 'NILAI'] as $sel => $isi) {
            $s->setCellValue($sel, $isi);
        }
        foreach (array_keys($tp) as $i => $kode) {
            $s->setCellValue(chr(ord('H') + $i).'6', $kode);
        }
        $baris = 7;
        foreach ($siswa as $i => [$nisn, $nama]) {
            $s->setCellValue('A'.$baris, $i + 1);
            $s->setCellValueExplicit('B'.$baris, 'id-rahasia-'.$i, DataType::TYPE_STRING);
            $s->setCellValueExplicit('E'.$baris, $nisn, DataType::TYPE_STRING);
            $s->setCellValue('F'.$baris, $nama);
            $s->setCellValue('P'.$baris, '=IF(G'.$baris.'="","Kosong","Valid")');
            $baris++;
        }
        $s->setCellValue('A'.(++$baris), 'KETERANGAN :');
        foreach ($tp as $kode => $teks) {
            $s->setCellValue('A'.(++$baris), '> '.$kode.' : '.$teks);
        }
        foreach (['B', 'C', 'D'] as $k) {
            $s->getColumnDimension($k)->setVisible(false);
        }
        $s->getRowDimension(4)->setVisible(false);
        $s->getRowDimension(5)->setVisible(false);
        if ($ubah) {
            $ubah($s);
        }

        $path = tempnam(sys_get_temp_dir(), 'tes');
        IOFactory::createWriter($buku, $jenis)->save($path);

        return new UploadedFile($path, 'f_nilai_Kelas 7 A.'.strtolower($jenis), null, null, true);
    }

    private function duaSiswa(): array
    {
        return [[self::NISN_1, 'BUDI SANTOSO'], [self::NISN_2, 'SITI AMINAH']];
    }

    /** Dua TP: Budi 70 dan 80, Siti 95 dan 85. Kriteria 75. */
    private function isiTp(): array
    {
        $id = [];
        foreach ([self::TP_1, self::TP_2] as $i => $teks) {
            $id[] = TujuanPembelajaran::create(['id_mapel' => self::MAPEL_BINDO, 'id_kuri' => self::KURIKULUM, 'urutan' => $i, 'deskripsi' => $teks])->id;
        }
        foreach ([[self::SISWA_1, 70, 80], [self::SISWA_2, 95, 85]] as [$siswa, $a, $b]) {
            NilaiTp::create(['id_tp' => $id[0], 'id_siswa' => $siswa, 'nilai' => $a]);
            NilaiTp::create(['id_tp' => $id[1], 'id_siswa' => $siswa, 'nilai' => $b]);
        }

        return $id;
    }

    private function unggah(UploadedFile $file, string $mapel = self::MAPEL_BINDO): TestResponse
    {
        return $this->actingAs($this->guru, 'guru')->from('/erapor/'.$mapel)
            ->post('/erapor/'.$mapel, ['kuri' => self::KURIKULUM, 'file' => $file]);
    }

    private function hasil(string $pratinjau): Worksheet
    {
        $respons = $this->get($pratinjau.'/unduh')->assertOk();

        return IOFactory::load($respons->baseResponse->getFile()->getPathname())->getActiveSheet();
    }

    public function test_file_terisi_dan_bagian_lain_tetap_utuh(): void
    {
        $this->isiTp();
        $pratinjau = $this->unggah($this->format($this->duaSiswa()))->assertRedirect()->headers->get('Location');
        $this->get($pratinjau)->assertOk()->assertSee('BUDI SANTOSO')->assertSee('Semua TP e-Rapor sudah punya pasangan')
            ->assertDontSee('tidak menyebut');

        $s = $this->hasil($pratinjau);
        // Budi: TP 1 di bawah kriteria. Siti: semua mencapai kriteria, yang terendah R.
        $this->assertSame([70, 'R', 'T'], [$s->getCell('G7')->getValue(), $s->getCell('H7')->getValue(), $s->getCell('I7')->getValue()]);
        $this->assertSame([85, 'T', 'R'], [$s->getCell('G8')->getValue(), $s->getCell('H8')->getValue(), $s->getCell('I8')->getValue()]);

        $this->assertSame('id-rahasia-0', $s->getCell('B7')->getValue());
        $this->assertSame(self::NISN_1, $s->getCell('E7')->getValue());
        $this->assertFalse($s->getColumnDimension('B')->getVisible());
        $this->assertFalse($s->getRowDimension(4)->getVisible());
        $this->assertSame('=IF(G7="","Kosong","Valid")', $s->getCell('P7')->getValue());
        $this->assertSame('Valid', $s->getCell('P7')->getOldCalculatedValue());
        $this->assertSame('TP.11210', $s->getCell('H6')->getValue());

        $this->assertDatabaseHas('log_akses', ['aksi' => LogAkses::UNDUH_ERAPOR, 'subjek_id' => self::KELAS, 'keterangan' => 'Bahasa Indonesia']);
    }

    public function test_file_xls_tetap_xls(): void
    {
        $this->isiTp();
        $pratinjau = $this->unggah($this->format($this->duaSiswa(), 'Xls'))->assertRedirect()->headers->get('Location');
        $respons = $this->get($pratinjau.'/unduh')->assertOk();

        $this->assertStringContainsString('-terisi.xls', $respons->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('.xlsx', $respons->headers->get('Content-Disposition'));
        $path = $respons->baseResponse->getFile()->getPathname();
        $this->assertSame('Xls', IOFactory::identify($path));
        $s = IOFactory::load($path)->getActiveSheet();
        $this->assertEquals(70, $s->getCell('G7')->getValue());
        $this->assertFalse($s->getColumnDimension('B')->getVisible());
    }

    public function test_siswa_yang_tidak_cocok_dan_nilai_yang_tidak_diterima_tidak_diisi(): void
    {
        DB::table('detnilai')->where('id_mapel', self::MAPEL_BINDO)->where('id_siswa', self::SISWA_1)->update(['nilai' => 0]);
        // NISN Budi tersimpan sebagai angka, jadi nol di depannya hilang.
        $file = $this->format([[self::NISN_1, 'Budi S.'], ['0099999999', 'Orang Lain']],
            ubah: fn (Worksheet $s) => $s->setCellValue('E7', 12345678)->setCellValue('G8', 55));
        $pratinjau = $this->unggah($file)->headers->get('Location');

        $this->get($pratinjau)->assertOk()
            ->assertSee('Nama di siakad: Budi Santoso')
            ->assertSee('Nilai 0 tidak diterima e-Rapor')
            ->assertSee('NISN tidak ditemukan')
            ->assertSee('tidak ada di file: Siti Aminah')
            ->assertDontSee('Unduh file terisi');
        $s = $this->hasil($pratinjau);
        $this->assertNull($s->getCell('G7')->getValue());
        $this->assertSame(55, $s->getCell('G8')->getValue());
    }

    public function test_nisn_dobel_di_file_tidak_diisi(): void
    {
        $pratinjau = $this->unggah($this->format([[self::NISN_1, 'Budi Santoso'], [self::NISN_1, 'Budi Santoso']]))->headers->get('Location');

        $this->get($pratinjau)->assertSee('lebih dari satu baris file');
        $this->assertNull($this->hasil($pratinjau)->getCell('G7')->getValue());
    }

    public function test_guru_memasangkan_tp_yang_teksnya_berbeda(): void
    {
        [$satu, $dua] = $this->isiTp();
        $file = $this->format($this->duaSiswa(), tp: ['TP.5' => 'memahami ide pokok', 'TP.6' => 'menulis teks prosedur']);
        $pratinjau = $this->unggah($file)->headers->get('Location');
        $this->get($pratinjau)->assertSee('1 TP e-Rapor belum punya pasangan');

        $this->from($pratinjau)->post($pratinjau, ['tp' => [$dua, $dua]])->assertRedirect($pratinjau)->assertSessionHasErrors('tp');
        $this->post($pratinjau, ['tp' => [$satu, $dua]])->assertRedirect($pratinjau)->assertSessionHasNoErrors();
        $this->get($pratinjau)->assertSee('Semua TP e-Rapor sudah punya pasangan');
        $this->assertSame('R', $this->hasil($pratinjau)->getCell('H7')->getValue());

        // TP mapel lain diabaikan.
        $lain = TujuanPembelajaran::create(['id_mapel' => self::MAPEL_MTK, 'id_kuri' => self::KURIKULUM, 'urutan' => 1, 'deskripsi' => 'Aljabar'])->id;
        $this->post($pratinjau, ['tp' => [$lain, $dua]])->assertRedirect($pratinjau);
        $this->get($pratinjau)->assertSee('1 TP e-Rapor belum punya pasangan');
    }

    public function test_teks_tp_yang_terpotong_di_e_rapor_tetap_cocok(): void
    {
        $panjang = 'Menganalisis struktur dan kaidah kebahasaan teks laporan hasil observasi dari berbagai sumber cetak maupun digital secara kritis';
        $tp = TujuanPembelajaran::create(['id_mapel' => self::MAPEL_BINDO, 'id_kuri' => self::KURIKULUM, 'urutan' => 1, 'deskripsi' => $panjang]);
        NilaiTp::create(['id_tp' => $tp->id, 'id_siswa' => self::SISWA_1, 'nilai' => 60]);

        $pratinjau = $this->unggah($this->format($this->duaSiswa(), tp: ['TP.9' => mb_substr($panjang, 0, 100)]))->headers->get('Location');
        $this->assertSame('R', $this->hasil($pratinjau)->getCell('H7')->getValue());
    }

    public function test_aturan_tanda_t_dan_r(): void
    {
        $this->assertSame(['a' => 'R', 'b' => 'T'], PengisiNilai::tanda(['a' => 70, 'b' => 80], 75, 78));
        $this->assertSame(['a' => 'T', 'b' => 'R', 'c' => 'R'], PengisiNilai::tanda(['a' => 90, 'b' => 80, 'c' => 80], 75, 85));
        // Nilai 100 tidak butuh R; nilai TP yang sama semua dipilih guru sendiri.
        $this->assertSame(['a' => 'T', 'b' => 'T'], PengisiNilai::tanda(['a' => 100, 'b' => 99], 75, 100));
        $this->assertSame(['a' => 'T', 'b' => 'T'], PengisiNilai::tanda(['a' => 80, 'b' => 80], 75, 80));
        $this->assertSame([], PengisiNilai::tanda([], 75, 80));
    }

    public function test_file_yang_bukan_format_nilai_ditolak_dengan_penjelasan(): void
    {
        $bukan = UploadedFile::fake()->createWithContent('nilai.xlsx', 'bukan excel');
        $this->unggah($bukan)->assertSessionHasErrors(['file' => 'File tidak bisa dibaca. Unggah file Excel yang diunduh dari e-Rapor.']);

        $lain = $this->format($this->duaSiswa(), ubah: fn (Worksheet $s) => $s->setCellValue('G3', 'CATATAN'));
        $this->assertStringContainsString('Kolom NISN dan NILAI RAPOR tidak ditemukan', $this->unggah($lain)->getSession()->get('errors')->first('file'));

        $deskripsi = $this->format($this->duaSiswa(), tp: [], ubah: fn (Worksheet $s) => $s->setCellValue('H3', 'CAPAIAN TERTINGGI'));
        $this->assertStringContainsString('belum didukung', $this->unggah($deskripsi)->getSession()->get('errors')->first('file'));

        $this->unggah(UploadedFile::fake()->create('nilai.pdf', 10))->assertSessionHasErrors('file');
    }

    public function test_file_untuk_mapel_lain_diberi_peringatan(): void
    {
        $file = $this->format($this->duaSiswa(), ubah: fn (Worksheet $s) => $s->setCellValue('A1', 'FORMAT IMPORT NILAI RAPOR MATEMATIKA, KELAS KELAS 7 A'));
        $this->get($this->unggah($file)->headers->get('Location'))->assertSee('tidak menyebut Bahasa Indonesia');
    }

    public function test_hak_akses(): void
    {
        $pratinjau = $this->unggah($this->format($this->duaSiswa()))->headers->get('Location');

        // Mapel guru lain, dan file yang diunggah akun lain.
        $this->get('/erapor/'.self::MAPEL_MTK)->assertForbidden();
        $this->post('/erapor/'.self::MAPEL_MTK, ['kuri' => self::KURIKULUM])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->admin, 'user')->get($pratinjau)->assertNotFound();
        $this->get('/erapor/'.self::MAPEL_MTK)->assertOk();
        $this->get('/nilai/mapel/detail/'.self::MAPEL_MTK)->assertOk()->assertSee('Isi format e-Rapor');

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($this->siswa, 'siswa')->get('/erapor/'.self::MAPEL_BINDO)->assertForbidden();
    }

    public function test_madrasah_tidak_punya_halaman_ini(): void
    {
        $this->sekolah->update(['naungan' => 'kemenag']);

        $this->actingAs($this->guru, 'guru')->get('/erapor/'.self::MAPEL_BINDO)->assertNotFound();
        $this->get('/rapot/mapel')->assertOk()->assertDontSee('Isi format nilai dari e-Rapor');
    }

    public function test_mapel_tanpa_nilai_dan_semester_asing(): void
    {
        $this->unggah($this->format($this->duaSiswa()))->assertRedirect();
        $this->post('/erapor/'.self::MAPEL_BINDO, ['kuri' => 'TIDAK-ADA', 'file' => $this->format($this->duaSiswa())])->assertNotFound();

        DB::table('detnilai')->where('id_mapel', self::MAPEL_BINDO)->update(['nilai' => null]);
        $this->get('/erapor/'.self::MAPEL_BINDO)->assertOk()->assertSee('belum punya nilai');
    }
}
