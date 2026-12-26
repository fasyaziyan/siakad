<?php

namespace Tests\Feature;

use App\Models\LogAkses;
use App\Models\LogPengelola;
use App\Models\Pengelola;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\TabunganSiswa;
use App\Models\TagihanSiswa;
use App\Services\SalinanDataSiswa;
use App\Support\SekolahAktif;
use App\Support\TabelSekolah;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;
use ZipArchive;

/**
 * Data pribadi (UU PDP): log akses data siswa, ekspor semua data satu
 * sekolah dan hapus data sekolah yang sudah berhenti.
 */
class DataPribadiTest extends TestCase
{
    use SeedsSekolahLain;

    private const PENGELOLA = 'http://admin.siakad.test';

    private Pengelola $pengelola;

    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();
        config(['siakad.host_pengelola' => 'admin.siakad.test']);
        $this->pengelola = $this->pengelolaBaru();

        $this->publicDir = sys_get_temp_dir().'/siakad-public-'.uniqid();
        File::ensureDirectoryExists($this->publicDir.'/img/siswa');
        File::ensureDirectoryExists($this->publicDir.'/img/guru');
        $this->app->usePublicPath($this->publicDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);

        parent::tearDown();
    }

    private function logA()
    {
        return LogAkses::withoutGlobalScopes()->where('sekolah_id', $this->sekolah->id);
    }

    public function test_membuka_data_dan_rapor_siswa_tercatat(): void
    {
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/'.self::SISWA_1)
            ->assertOk()->assertSee('Riwayat akses data');
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/wali/cetak/'.self::SISWA_1)->assertOk();
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/rapor-kelas/'.self::KELAS.'/leger')->assertOk();

        $log = $this->logA()->orderBy('id')->get();
        $this->assertSame(['lihat_siswa', 'cetak_rapor', 'unduh_leger'], $log->pluck('aksi')->all());
        $this->assertSame(['user', 'guru', 'guru'], $log->pluck('peran')->all());
        $this->assertSame([self::SISWA_1, self::SISWA_1, self::KELAS], $log->pluck('subjek_id')->all());
        $this->assertSame('Admin Sekolah', $log[0]->pelaku_nama);
        $this->assertSame($this->wali->nama_guru, $log[1]->pelaku_nama);
        $this->assertFalse($log[0]->dibantu_pengelola);

        // Halaman yang ditolak atau tidak ada tidak dicatat.
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/TIDAKADA')->assertNotFound();
        $this->actingAs($this->guru, 'guru')->get(self::HOST_A.'/wali/cetak/'.self::SISWA_1)->assertForbidden();
        $this->assertSame(3, $this->logA()->count());
    }

    public function test_perubahan_data_siswa_mencatat_nama_kolom_bukan_isinya(): void
    {
        // Tanpa orang yang login (perintah artisan) tidak dicatat.
        Siswa::findOrFail(self::SISWA_1)->update(['alamat' => 'Alamat dari artisan']);
        $this->assertSame(0, $this->logA()->count());

        $this->actingAs($this->admin, 'user');
        Siswa::findOrFail(self::SISWA_1)->update(['alamat' => 'Jl. Rahasia 7', 'nik' => '3506012345678901']);

        $log = $this->logA()->sole();
        $this->assertSame('ubah_siswa', $log->aksi);
        $this->assertSame('Kolom: alamat, nik', $log->keterangan);
        $this->assertStringNotContainsString('Rahasia', json_encode($log->toArray()));
        $this->assertStringNotContainsString('3506012345678901', json_encode($log->toArray()));
    }

    public function test_siswa_yang_mengubah_datanya_sendiri_tidak_tercatat(): void
    {
        $this->actingAs($this->siswa, 'siswa');
        Siswa::findOrFail(self::SISWA_1)->update(['password' => Hash::make('baru-sekali')]);

        $this->assertSame(0, $this->logA()->count());
    }

    public function test_admin_melihat_log_dan_menyaring_per_siswa(): void
    {
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/'.self::SISWA_1)->assertOk();
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/'.self::SISWA_2)->assertOk();

        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/log-akses')
            ->assertOk()
            ->assertSee('Melihat data siswa')
            ->assertSee($this->siswa->nama)
            ->assertDontSee(self::B_NAMA_SISWA)
            ->assertDontSee('Admin Sekolah Lain');

        $nama2 = Siswa::findOrFail(self::SISWA_2)->nama;
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/log-akses?siswa='.self::SISWA_1)
            ->assertOk()
            ->assertSee('Hanya akses ke data')
            ->assertDontSee($nama2);

        // Guru tidak bisa membuka log.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/log-akses')->assertForbidden();
    }

    public function test_admin_melihat_akses_penyedia_ke_sekolahnya_saja(): void
    {
        $catat = fn (string $aksi, $sekolah, array $data = []) => LogPengelola::catat($aksi, $sekolah, $data);
        $catat(LogPengelola::MASUK_ADMIN, $this->sekolah, ['user_id' => $this->admin->id, 'alasan' => 'Bantu atur semester', 'mulai_at' => now(), 'selesai_at' => now()]);
        $catat(LogPengelola::MASUK_ADMIN, $this->sekolah, ['user_id' => $this->admin->id, 'alasan' => 'Tautan tidak jadi dipakai']);
        $catat(LogPengelola::MASUK_ADMIN, $this->sekolahB, ['alasan' => 'Urusan sekolah lain', 'mulai_at' => now()]);
        $catat(LogPengelola::HENTIKAN, $this->sekolah, ['alasan' => 'Catatan internal tagihan']);
        $this->artisan('siakad:ekspor-sekolah', ['slug' => $this->sekolah->slug, '--ke' => $this->publicDir.'/a.zip'])->assertSuccessful();

        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/log-akses')->assertOk()->assertSee('/log-akses/penyedia', false);
        $this->get(self::HOST_A.'/log-akses/penyedia')->assertOk()
            ->assertSee('Bantu atur semester')
            ->assertSee('Mengekspor data sekolah')
            ->assertDontSee('Tautan tidak jadi dipakai')
            ->assertDontSee('Urusan sekolah lain')
            ->assertDontSee('Catatan internal tagihan')
            ->assertDontSee($this->pengelola->email);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/log-akses/penyedia')->assertForbidden();
    }

    public function test_semua_tabel_siswa_ada_di_salinan_atau_sengaja_tidak_ikut(): void
    {
        $dikenal = array_merge(SalinanDataSiswa::TABEL, array_keys(SalinanDataSiswa::TIDAK_IKUT));
        foreach (Schema::getTableListing(schemaQualified: false) as $tabel) {
            if (Schema::hasColumn($tabel, 'id_siswa')) {
                $this->assertContains($tabel, $dikenal, "Tabel {$tabel} belum ada di App\\Services\\SalinanDataSiswa");
            }
        }
    }

    public function test_admin_mengunduh_salinan_data_satu_siswa(): void
    {
        File::ensureDirectoryExists($this->folderFoto.'/siswa');
        file_put_contents($this->folderFoto.'/siswa/a.jpg', 'foto siswa a');
        SekolahAktif::pakai($this->sekolah, function () {
            Siswa::findOrFail(self::SISWA_1)->forceFill(['nik' => '3571010101110009', 'foto' => 'a.jpg'])->save();
            Presensi::create(['id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-01', 'status' => 'S', 'keterangan' => 'Surat dokter']);
            Presensi::create(['id_siswa' => self::SISWA_2, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-01', 'status' => 'I', 'keterangan' => 'Milik siswa lain']);
            TagihanSiswa::create(['id_siswa' => self::SISWA_1, 'nama' => 'SPP Desember', 'nominal' => 150000, 'potongan' => 0]);
            TabunganSiswa::create(['id_siswa' => self::SISWA_1, 'nomor' => 'TB-1', 'tanggal' => '2026-12-02', 'jenis' => 'setor', 'jumlah' => 25000]);
        });

        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/'.self::SISWA_1)->assertOk()->assertSee('/siswa/salinan/'.self::SISWA_1, false);
        $response = $this->get(self::HOST_A.'/siswa/salinan/'.self::SISWA_1)->assertOk()->assertDownload();
        $path = $response->baseResponse->getFile()->getPathname();

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $this->assertSame('foto siswa a', $zip->getFromName('foto.jpg'));
        $this->assertStringContainsString('Salinan data', $zip->getFromName('BACA-DULU.txt'));
        $excel = $this->publicDir.'/salinan.xlsx';
        file_put_contents($excel, $zip->getFromName('data-siswa.xlsx'));
        $zip->close();

        $isi = [];
        $reader = new Reader();
        $reader->open($excel);
        foreach ($reader->getSheetIterator() as $lembar) {
            foreach ($lembar->getRowIterator() as $baris) {
                $isi[$lembar->getName()][] = $baris->toArray();
            }
        }
        $reader->close();

        $this->assertContains(['NIK', '3571010101110009'], $isi['Data diri']);
        $this->assertSame(['01-12-2026', 'Sakit', 'Surat dokter'], [$isi['Presensi'][1][0], $isi['Presensi'][1][2], $isi['Presensi'][1][3]]);
        $this->assertCount(2, $isi['Presensi']);
        $this->assertSame('SPP Desember', $isi['Tagihan'][1][0]);
        $this->assertSame(25000, $isi['Tabungan'][1][3]);
        foreach (['Nilai', 'Rapor', 'Riwayat akses'] as $lembar) {
            $this->assertArrayHasKey($lembar, $isi);
        }
        $semua = json_encode($isi);
        $this->assertStringNotContainsString('$2y$', $semua);
        $this->assertStringNotContainsString('127.0.0.1', $semua);

        $this->assertSame('unduh_salinan_siswa', $this->logA()->latest('id')->value('aksi'));
    }

    public function test_salinan_data_hanya_untuk_admin_sekolah_itu(): void
    {
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/siswa/salinan/'.self::SISWA_1)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->siswa, 'siswa')->get(self::HOST_A.'/siswa/salinan/'.self::SISWA_1)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/salinan/'.self::B_SISWA)->assertNotFound();
        $this->assertSame(0, $this->logA()->where('aksi', 'unduh_salinan_siswa')->count());
    }

    public function test_log_lama_dihapus_otomatis(): void
    {
        config(['siakad.log_akses_hari' => 90]);
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/'.self::SISWA_1)->assertOk();
        $this->logA()->update(['created_at' => now()->subDays(91)]);
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/'.self::SISWA_2)->assertOk();

        SekolahAktif::set(null);
        Artisan::call('model:prune', ['--model' => [LogAkses::class]]);

        $this->assertSame([self::SISWA_2], $this->logA()->pluck('subjek_id')->all());
        // Log sekolah lain yang masih baru tetap ada.
        $this->assertSame(1, LogAkses::withoutGlobalScopes()->where('sekolah_id', $this->sekolahB->id)->count());
    }

    public function test_log_pengelola_lama_dihapus_otomatis(): void
    {
        config(['siakad.log_pengelola_hari' => 730]);
        $lama = LogPengelola::create(['aksi' => LogPengelola::EKSPOR_DATA, 'sekolah_id' => $this->sekolah->id]);
        $lama->forceFill(['created_at' => now()->subDays(731)])->save();
        $baru = LogPengelola::create(['aksi' => LogPengelola::EKSPOR_DATA, 'sekolah_id' => $this->sekolah->id]);
        $baru->forceFill(['created_at' => now()->subDays(729)])->save();

        Artisan::call('model:prune', ['--model' => [LogPengelola::class]]);

        $this->assertFalse(LogPengelola::whereKey($lama->id)->exists());
        $this->assertTrue(LogPengelola::whereKey($baru->id)->exists());
    }

    public function test_semua_tabel_masuk_daftar_ekspor_dan_hapus(): void
    {
        $dikenal = array_merge(TabelSekolah::DENGAN_SEKOLAH_ID, array_keys(TabelSekolah::LEWAT_INDUK), TabelSekolah::BUKAN_DATA_SEKOLAH);

        foreach (Schema::getTableListing(schemaQualified: false) as $tabel) {
            $this->assertContains($tabel, $dikenal, "Tabel {$tabel} belum ada di App\\Support\\TabelSekolah");
            if (Schema::hasColumn($tabel, 'sekolah_id') && ! in_array($tabel, TabelSekolah::BUKAN_DATA_SEKOLAH, true)) {
                $this->assertContains($tabel, TabelSekolah::DENGAN_SEKOLAH_ID, $tabel);
            }
        }
    }

    public function test_pengelola_mengekspor_semua_data_satu_sekolah(): void
    {
        file_put_contents($this->publicDir.'/img/siswa/b.jpg', 'foto siswa b');
        DB::table('siswa')->where('id_siswa', self::B_SISWA)->update(['foto' => 'b.jpg']);
        SekolahAktif::pakai($this->sekolahB, fn () => Siswa::findOrFail(self::B_SISWA)->forceFill(['nik' => '3571010101110001'])->save());

        $response = $this->actingAs($this->pengelola, 'pengelola')
            ->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/ekspor');
        $response->assertOk()->assertDownload();

        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));

        $siswa = $zip->getFromName('data/siswa.csv');
        $this->assertStringStartsWith("\xEF\xBB\xBF", $siswa);
        $this->assertStringContainsString(self::B_NAMA_SISWA, $siswa);
        $this->assertStringContainsString('3571010101110001', $siswa);
        $this->assertStringNotContainsString($this->siswa->nama, $siswa);
        $kolom = str_getcsv(trim(substr(strtok($siswa, "\n"), 3)), ',', '"', '');
        $this->assertContains('nama', $kolom);
        $this->assertNotContains('password', $kolom);
        $this->assertNotContains('remember_token', $kolom);
        $this->assertStringNotContainsString('$2y$', $siswa);

        $this->assertStringContainsString('SMP Negeri 1 Contoh', $zip->getFromName('data/sekolah.csv'));
        $this->assertStringNotContainsString('MTs Al Fajar', $zip->getFromName('data/sekolah.csv'));
        $this->assertStringContainsString((string) $this->bOrangTua, $zip->getFromName('data/orang_tua_siswa.csv'));
        $this->assertStringContainsString('Presensi Sekolah Lain', $zip->getFromName('data/presensi.csv'));
        $this->assertSame('foto siswa b', $zip->getFromName('foto/siswa/b.jpg'));
        $this->assertStringContainsString('- siswa: 1', $zip->getFromName('README.txt'));
        $zip->close();
        @unlink($path);

        $this->assertSame(LogPengelola::EKSPOR_DATA, LogPengelola::latest('id')->value('aksi'));
    }

    public function test_perintah_artisan_mengekspor_sekolah(): void
    {
        $tujuan = sys_get_temp_dir().'/ekspor-'.uniqid().'.zip';
        SekolahAktif::set(null);

        $this->artisan('siakad:ekspor-sekolah', ['slug' => 'smpn1', '--ke' => $tujuan])->assertSuccessful();
        $this->assertFileExists($tujuan);
        @unlink($tujuan);

        $this->artisan('siakad:ekspor-sekolah', ['slug' => 'tidakada'])->assertFailed();
    }

    public function test_hapus_data_hanya_untuk_sekolah_dihentikan_dan_dengan_slug(): void
    {
        $url = self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id;
        $hitungA = collect(TabelSekolah::DENGAN_SEKOLAH_ID)->mapWithKeys(fn ($t) => [$t => DB::table($t)->where('sekolah_id', $this->sekolah->id)->count()])->all();
        file_put_contents($this->publicDir.'/img/siswa/b.jpg', 'foto siswa b');
        DB::table('siswa')->where('id_siswa', self::B_SISWA)->update(['foto' => 'b.jpg']);

        // Masih aktif: ditolak.
        $this->actingAs($this->pengelola, 'pengelola')->post($url.'/hapus-data', ['konfirmasi' => 'smpn1'])
            ->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseHas('sekolah', ['id' => $this->sekolahB->id]);

        $this->actingAs($this->pengelola, 'pengelola')->get($url)->assertOk()->assertSee('setelah sekolah dihentikan');
        $this->actingAs($this->pengelola, 'pengelola')->post($url.'/status', ['aktif' => 0, 'alasan' => 'Berhenti berlangganan']);
        $this->actingAs($this->pengelola, 'pengelola')->get($url)->assertOk()->assertSee('Hapus semua data');

        // Slug salah: ditolak.
        $this->actingAs($this->pengelola, 'pengelola')->post($url.'/hapus-data', ['konfirmasi' => 'mtsalfajar'])
            ->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseHas('siswa', ['id_siswa' => self::B_SISWA]);

        $this->actingAs($this->pengelola, 'pengelola')->post($url.'/hapus-data', ['konfirmasi' => ' SMPN1 '])
            ->assertRedirect(route('pengelola.index'));

        $this->assertDatabaseMissing('sekolah', ['id' => $this->sekolahB->id]);
        foreach (TabelSekolah::DENGAN_SEKOLAH_ID as $tabel) {
            $this->assertSame(0, DB::table($tabel)->where('sekolah_id', $this->sekolahB->id)->count(), $tabel);
            $this->assertSame($hitungA[$tabel], DB::table($tabel)->where('sekolah_id', $this->sekolah->id)->count(), $tabel);
        }
        $this->assertSame(0, DB::table('orang_tua_siswa')->where('id_orang_tua', $this->bOrangTua)->count());
        $this->assertSame(0, DB::table('kokurikuler_kelas')->where('id_kokurikuler', $this->bKokurikuler)->count());
        $this->assertFileDoesNotExist($this->publicDir.'/img/siswa/b.jpg');

        $log = LogPengelola::where('aksi', LogPengelola::HAPUS_DATA)->sole();
        $this->assertNull($log->sekolah_id);
        $this->assertStringContainsString('SMP Negeri 1 Contoh (smpn1)', $log->keterangan);
    }
}
