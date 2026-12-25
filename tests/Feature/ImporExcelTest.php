<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\Impor\ImporData;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;
use ZipArchive;

/**
 * Impor guru dan siswa dari Excel: template, pratinjau dengan kesalahan per
 * baris, simpan, dan daftar password awal yang hanya bisa diunduh sekali.
 */
class ImporExcelTest extends TestCase
{
    use SeedsSekolahLain;

    private const JUDUL_SISWA = ['NISN', 'Nama', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat', 'Telepon',
        'Nama Ayah', 'Nama Ibu', 'Kelas', 'NIS', 'NIK', 'Tanggal Masuk', 'HP Orang Tua', 'Email'];

    /** File xlsx berisi baris-baris ini (baris pertama judul). */
    private function file(array $baris, string $nama = 'data.xlsx'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'tes').'.xlsx';
        $writer = new Writer();
        $writer->openToFile($path);
        foreach ($baris as $isi) {
            $writer->addRow(Row::fromValues($isi));
        }
        $writer->close();

        return new UploadedFile($path, $nama, null, null, true);
    }

    private function siswa(array $ubah = []): array
    {
        $isi = array_replace([
            '0012399001', 'Rina Kartika', 'P', 'Kediri', '01-05-2013', 'Islam', 'Kandat', '08123', 'Ayah Rina', 'Ibu Rina',
            'VII A', '2026001', '3506123456789012', '14-07-2025', '081234567890', '',
        ], $ubah);

        return $isi;
    }

    private function unggah(string $jenis, UploadedFile $file, ?string $host = null)
    {
        return $this->actingAs($this->admin, 'user')->post(($host ?? '').'/impor/'.$jenis, ['file' => $file]);
    }

    private function token($response): string
    {
        preg_match('#/pratinjau/([A-Za-z0-9]+)$#', $response->headers->get('Location'), $m);

        return $m[1];
    }

    public function test_template_berisi_judul_kolom_dan_petunjuk(): void
    {
        $response = $this->actingAs($this->admin, 'user')->get('/impor/siswa/template')->assertOk();
        $this->assertStringContainsString('template-impor-siswa.xlsx', $response->headers->get('content-disposition'));

        $reader = new Reader();
        $reader->open($response->getFile()->getPathname());
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $sheets[$sheet->getName()][] = $row->toArray();
                break;
            }
        }
        $reader->close();

        $this->assertSame(self::JUDUL_SISWA, $sheets['Siswa'][0]);
        $this->assertArrayHasKey('Petunjuk', $sheets);
        $this->actingAs($this->admin, 'user')->get('/impor/lain/template')->assertNotFound();
    }

    /**
     * GHSA-84qc-g7hh-cwgg: atribut spans yang sangat besar di file kecil dulu
     * membuat pembaca Excel kehabisan memori (fatal error, tidak bisa ditangkap).
     */
    public function test_file_dengan_spans_raksasa_tidak_menghabiskan_memori(): void
    {
        $file = $this->file([self::JUDUL_SISWA, $this->siswa()]);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file->getPathname()));
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $xml = preg_replace('/<dimension[^>]*>/', '', $xml);
        $xml = preg_replace('/ spans="[^"]*"/', '', $xml);
        $xml = preg_replace('/<row /', '<row spans="1:1000000000" ', $xml, -1, $jumlah);
        $this->assertSame(2, $jumlah);
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();

        $hasil = app(ImporData::class)->baca('siswa', $file->getPathname());

        $this->assertNull($hasil['galat']);
        $this->assertSame('Rina Kartika', $hasil['baris'][0]['data']['nama']);
    }

    /** Lembar yang mengaku selebar XFD membuat setiap baris berisi 16.384 sel. */
    public function test_impor_hanya_menyimpan_kolom_yang_diperlukan(): void
    {
        $file = $this->file([self::JUDUL_SISWA, $this->siswa()]);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file->getPathname()));
        $xml = preg_replace('/<dimension[^>]*>/', '', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $xml = preg_replace('/<sheetData>/', '<dimension ref="A1:XFD900"/><sheetData>', $xml, 1, $jumlah);
        $this->assertSame(1, $jumlah);
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();

        $layanan = app(ImporData::class);
        $mentah = (new \ReflectionMethod($layanan, 'bacaBaris'))->invoke($layanan, $file->getPathname());

        $this->assertSame([100, 100], array_map('count', $mentah));
        $this->assertSame('Rina Kartika', $layanan->baca('siswa', $file->getPathname())['baris'][0]['data']['nama']);
    }

    public function test_pembacaan_berhenti_kalau_baris_terlalu_banyak(): void
    {
        $file = $this->file(array_merge([self::JUDUL_SISWA], array_fill(0, 5000, ['0012399001'])));

        $hasil = app(ImporData::class)->baca('siswa', $file->getPathname());

        $this->assertSame([], $hasil['baris']);
        $this->assertStringContainsString('lebih dari 5000 baris', $hasil['galat']);
    }

    public function test_hanya_admin_yang_bisa_impor(): void
    {
        $this->actingAs($this->wali, 'guru')->get('/impor')->assertForbidden();
        $this->actingAs($this->wali, 'guru')->post('/impor/siswa', ['file' => $this->file([self::JUDUL_SISWA])])->assertForbidden();
    }

    public function test_impor_siswa_dengan_pratinjau_lalu_simpan_baris_yang_benar(): void
    {
        $file = $this->file([
            self::JUDUL_SISWA,
            // Benar: NISN diketik sebagai angka (nol di depan hilang), tanggal sebagai sel tanggal, kelas ditulis lain.
            $this->siswa([0 => 12399001, 4 => new DateTimeImmutable('2013-05-01'), 10 => 'vii-a']),
            $this->siswa([0 => '0012399002', 1 => 'Dimas Pratama', 2 => 'Laki-laki', 10 => 'VII A', 11 => '', 12 => '']),
            [],
            // Salah: nama kosong, kelas tidak ada, NIS sama dengan baris 2.
            $this->siswa([0 => '0012399003', 1 => '', 10 => 'IX Z']),
            // Salah: NISN sudah dipakai siswa sekolah ini, NIK terlalu pendek, jenis kelamin aneh.
            $this->siswa([0 => self::NISN_1, 2 => 'X', 11 => '', 12 => '3506']),
        ]);

        $response = $this->unggah('siswa', $file)->assertSessionHasNoErrors();
        $token = $this->token($response);

        $this->actingAs($this->admin, 'user')->get('/impor/siswa/pratinjau/'.$token)->assertOk()
            ->assertSee('Simpan 2 siswa')
            ->assertSee('Nama harus diisi!')
            ->assertSee('Kelas IX Z tidak ditemukan')
            ->assertSee('NIS sama dengan baris 2.')
            ->assertSee('NISN sudah terdaftar di sekolah ini!')
            ->assertSee('NIK harus 16 angka!')
            ->assertSee('Jenis kelamin harus L atau P!');
        $this->assertSame(0, Siswa::where('nama', 'Rina Kartika')->count(), 'belum disimpan sebelum dikonfirmasi');

        $this->actingAs($this->admin, 'user')->post('/impor/siswa/simpan/'.$token)
            ->assertRedirect('/impor/siswa/hasil/'.$token)->assertSessionHas('dilewati', 2);

        $rina = Siswa::where('nisn', '0012399001')->firstOrFail();
        $this->assertSame(['Rina Kartika', 'Perempuan', '2013-05-01', self::KELAS, '2026001', '3506123456789012', true],
            [$rina->nama, $rina->jenis_kelamin, $rina->tanggal_lahir, $rina->id_kelas, $rina->nis, $rina->nik, $rina->harus_ganti_password]);
        $this->assertSame('2025-07-14', $rina->tanggal_masuk->format('Y-m-d'));
        $this->assertSame('Laki Laki', Siswa::where('nisn', '0012399002')->value('jenis_kelamin'));
        $this->assertSame(1, RiwayatKelas::where('id_siswa', $rina->id_siswa)->count());
        $this->assertSame(0, Siswa::where('nisn', '0012399003')->count());

        // Token tidak bisa dipakai dua kali.
        $this->actingAs($this->admin, 'user')->post('/impor/siswa/simpan/'.$token)->assertNotFound();
        $this->assertSame(1, Siswa::where('nisn', '0012399001')->count());

        // Daftar password: sekali unduh.
        $this->actingAs($this->admin, 'user')->get('/impor/siswa/hasil/'.$token)->assertOk()->assertSee('2 siswa ditambahkan');
        $unduh = $this->actingAs($this->admin, 'user')->get('/impor/siswa/password/'.$token)->assertOk();
        $reader = new Reader();
        $reader->open($unduh->getFile()->getPathname());
        $isi = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $isi[] = $row->toArray();
            }
        }
        $reader->close();
        $this->assertSame(['Nama', 'Kelas', 'Login (NISN)', 'Password awal'], $isi[0]);
        $this->assertSame(['Rina Kartika', 'VII A', '0012399001'], array_slice($isi[1], 0, 3));
        $this->actingAs($this->admin, 'user')->get('/impor/siswa/password/'.$token)->assertNotFound();
        $this->actingAs($this->admin, 'user')->get('/impor/siswa/hasil/'.$token)->assertOk()->assertSee('sudah diunduh');

        // Password dari daftar bisa dipakai login dengan NISN.
        $this->post('/logout');
        $this->post('/postlogin', ['login' => '0012399001', 'password' => $isi[1][3]]);
        $this->assertAuthenticatedAs($rina->fresh(), 'siswa');
    }

    public function test_impor_guru_tanpa_nip_dan_email_dobel_di_file(): void
    {
        $judul = ['Nama', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Pendidikan', 'Alamat', 'Telepon', 'Email', 'NIP', 'NUPTK'];
        $guru = fn (array $ubah = []) => array_replace(['Ahmad Fauzi, S.Pd', 'L', 'Kediri', '17/08/1985', 'Islam', 'S1', 'Kandat', '081234567890', 'Ahmad@Contoh.sch.id', '', ''], $ubah);

        $file = $this->file([
            $judul,
            $guru(),
            $guru([0 => 'Guru Kedua', 8 => 'ahmad@contoh.sch.id']),
            $guru([0 => 'Guru Ketiga', 8 => 'ketiga@contoh.sch.id', 9 => 198701012010011001.0]),
            $guru([0 => 'Guru Keempat', 8 => 'wali@siakad.test']),
        ]);

        $token = $this->token($this->unggah('guru', $file));
        $this->actingAs($this->admin, 'user')->get('/impor/guru/pratinjau/'.$token)->assertOk()
            ->assertSee('Simpan 1 guru')
            ->assertSee('Email sama dengan baris 2.')
            ->assertSee('NIP terbaca sebagai angka')
            ->assertSee('Email ini sudah dipakai guru lain di sekolah ini.');

        $this->actingAs($this->admin, 'user')->post('/impor/guru/simpan/'.$token)->assertSessionHas('dilewati', 3);
        $baru = Guru::where('email', 'ahmad@contoh.sch.id')->firstOrFail();
        $this->assertSame([null, '1985-08-17', true], [$baru->nip, $baru->tanggal_lahir, $baru->harus_ganti_password]);
    }

    public function test_file_salah_ditolak_dengan_pesan_jelas(): void
    {
        $this->unggah('siswa', $this->file([['Nama', 'Kelas'], ['Rina', 'VII A']]))
            ->assertSessionHasErrors(['file' => 'Kolom NISN, Jenis Kelamin, Tempat Lahir, Tanggal Lahir, Agama, Alamat, Telepon, Nama Ayah, Nama Ibu tidak ditemukan di baris pertama. Pakai template siswa dari siakad.']);

        $this->unggah('siswa', $this->file([self::JUDUL_SISWA]))
            ->assertSessionHasErrors(['file' => 'Tidak ada data di file ini. Isi mulai baris 2.']);

        $this->unggah('siswa', UploadedFile::fake()->create('data.csv', 1, 'text/csv'))->assertSessionHasErrors('file');

        $rusak = UploadedFile::fake()->createWithContent('data.xlsx', 'bukan excel');
        $this->unggah('siswa', $rusak)->assertSessionHasErrors('file');
    }

    public function test_pratinjau_dan_kelas_terbatas_pada_sekolah_dan_admin_sendiri(): void
    {
        $this->seedSekolahLain();

        $file = $this->file([self::JUDUL_SISWA, $this->siswa([10 => 'IX Lain'])]);
        $token = $this->token($this->unggah('siswa', $file, self::HOST_A));

        // Kelas sekolah lain tidak dikenali.
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/impor/siswa/pratinjau/'.$token)->assertOk()
            ->assertSee('Kelas IX Lain tidak ditemukan');

        // Admin sekolah lain tidak bisa membuka atau menyimpan pratinjau ini.
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/impor/siswa/pratinjau/'.$token)->assertNotFound();
        $this->actingAs($this->adminB, 'user')->post(self::HOST_B.'/impor/siswa/simpan/'.$token)->assertNotFound();
        // Jenis lain dengan token yang sama juga tidak.
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/impor/guru/pratinjau/'.$token)->assertNotFound();
    }

    public function test_baris_terlalu_banyak_ditolak(): void
    {
        $baris = [self::JUDUL_SISWA];
        for ($i = 0; $i <= ImporData::MAKS_BARIS; $i++) {
            $baris[] = ['00'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), 'Siswa '.$i];
        }

        $this->unggah('siswa', $this->file($baris))->assertSessionHasErrors('file');
        $this->assertSame(2, DB::table('siswa')->where('sekolah_id', $this->sekolahId())->count());
    }
}
