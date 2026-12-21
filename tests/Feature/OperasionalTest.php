<?php

namespace Tests\Feature;

use App\Models\LogError;
use App\Models\Pengelola;
use App\Services\BackupDatabase;
use App\Support\SekolahAktif;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;
use ZipArchive;

/** Backup harian, catatan error untuk pengelola, versi dan catatan perubahan. */
class OperasionalTest extends TestCase
{
    use SeedsSekolahLain;

    private const PENGELOLA = 'http://admin.siakad.test';

    private Pengelola $pengelola;

    private string $folderBackup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();
        config(['siakad.host_pengelola' => 'admin.siakad.test']);
        $this->pengelola = Pengelola::create([
            'nama' => 'Ziyan',
            'email' => 'pengelola@siakad.test',
            'password' => Hash::make('rahasia-pengelola'),
        ]);

        $this->folderBackup = sys_get_temp_dir().'/siakad-backup-'.uniqid();
        config(['siakad.backup.folder' => $this->folderBackup, 'siakad.backup.hari' => 3]);

        Route::middleware('web')->get('/coba-error', fn () => throw new RuntimeException('Sengaja gagal'));
        Route::middleware('web')->get('/coba-sql', fn () => DB::select('select * from tabel_tidak_ada where nik = ?', ['3506012345678901']));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folderBackup);

        parent::tearDown();
    }

    /** BackupDatabase palsu: menulis file kecil, atau gagal. */
    private function databasePalsu(bool $gagal = false): void
    {
        $this->app->instance(BackupDatabase::class, new class($gagal) extends BackupDatabase {
            public function __construct(private bool $gagal)
            {
            }

            public function buat(string $folder): string
            {
                if ($this->gagal) {
                    throw new RuntimeException('mysqldump gagal: akses ditolak');
                }
                file_put_contents($folder.'/database.sql.gz', gzencode('-- dump'));

                return $folder.'/database.sql.gz';
            }
        });
    }

    public function test_error_tercatat_digabung_dan_tanpa_nilai_sql(): void
    {
        $this->get(self::HOST_A.'/coba-error')->assertStatus(500);
        $this->get(self::HOST_A.'/coba-error')->assertStatus(500);
        $this->get(self::HOST_A.'/coba-sql')->assertStatus(500);
        // 404 dan 403 bukan error aplikasi.
        $this->get(self::HOST_A.'/tidak-ada-halaman')->assertNotFound();
        $this->actingAs($this->siswa, 'siswa')->get(self::HOST_A.'/guru')->assertForbidden();

        $error = LogError::orderBy('id')->get();
        $this->assertCount(2, $error);
        $this->assertSame('Sengaja gagal', $error[0]->pesan);
        $this->assertSame(2, $error[0]->jumlah);
        $this->assertSame($this->sekolah->id, $error[0]->sekolah_id);
        $this->assertSame('GET coba-error', $error[0]->alamat);
        $this->assertStringContainsString('tabel_tidak_ada', $error[1]->pesan);
        $this->assertStringNotContainsString('3506012345678901', $error[1]->pesan);
    }

    public function test_pengelola_melihat_dan_menandai_error_selesai(): void
    {
        $this->get(self::HOST_B.'/coba-error')->assertStatus(500);
        $error = LogError::sole();

        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola')
            ->assertOk()->assertSee('Error 24 jam');
        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola/error')
            ->assertOk()->assertSee('Sengaja gagal')->assertSee('SMP Negeri 1 Contoh');

        $this->actingAs($this->pengelola, 'pengelola')->post(self::PENGELOLA.'/pengelola/error/'.$error->id.'/selesai')->assertRedirect();
        $this->assertNotNull($error->fresh()->selesai_at);
        $this->assertSame(0, LogError::baru());
        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola/error')
            ->assertOk()->assertDontSee('Sengaja gagal');

        // Terjadi lagi: muncul lagi sebagai belum selesai.
        $this->get(self::HOST_B.'/coba-error')->assertStatus(500);
        $this->assertNull($error->fresh()->selesai_at);
        $this->assertSame(2, LogError::baru());

        // Admin sekolah tidak bisa membuka menu error.
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/pengelola/error')->assertNotFound();
    }

    public function test_backup_harian_database_dan_sekolah_aktif_lalu_hapus_yang_lama(): void
    {
        $this->databasePalsu();
        DB::table('sekolah')->where('id', $this->sekolahB->id)->update(['aktif' => false]);
        File::ensureDirectoryExists($this->folderBackup.'/'.now()->subDays(10)->format('Y-m-d'));
        File::ensureDirectoryExists($this->folderBackup.'/'.now()->subDays(2)->format('Y-m-d'));
        File::ensureDirectoryExists($this->folderBackup.'/catatan');
        SekolahAktif::set(null);

        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['nik' => Crypt::encryptString('3506012345678901')]);

        $this->artisan('siakad:backup')->assertSuccessful();

        $hariIni = $this->folderBackup.'/'.now()->format('Y-m-d');
        $this->assertFileExists($hariIni.'/database.sql.gz');
        $this->assertFileExists($hariIni.'/sekolah-mtsalfajar.zip');
        $this->assertFileDoesNotExist($hariIni.'/sekolah-smpn1.zip');

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($hariIni.'/sekolah-mtsalfajar.zip'));
        $csv = $zip->getFromName('data/siswa.csv');
        $this->assertStringContainsString($this->siswa->nama, $csv);
        // NIK tetap terenkripsi di backup harian, tidak polos seperti ekspor untuk sekolah.
        $this->assertStringNotContainsString('3506012345678901', $csv);
        $this->assertStringContainsString('NIK siswa tetap terenkripsi', $zip->getFromName('README.txt'));
        $zip->close();
        $nik = collect(array_map(fn ($b) => str_getcsv($b, ',', '"', ''), array_slice(explode("\n", trim(substr($csv, 3))), 1)));
        $kolom = str_getcsv(strtok(substr($csv, 3), "\n"), ',', '"', '');
        $terenkripsi = $nik->map(fn ($b) => $b[array_search('nik', $kolom, true)] ?? null)->filter()->first();
        $this->assertSame('3506012345678901', Crypt::decryptString($terenkripsi));

        $this->assertDirectoryDoesNotExist($this->folderBackup.'/'.now()->subDays(10)->format('Y-m-d'));
        $this->assertDirectoryExists($this->folderBackup.'/'.now()->subDays(2)->format('Y-m-d'));
        $this->assertDirectoryExists($this->folderBackup.'/catatan');

        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola')
            ->assertOk()->assertDontSee('Belum ada backup');
    }

    public function test_backup_gagal_tercatat_sebagai_error(): void
    {
        $this->databasePalsu(gagal: true);
        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola')
            ->assertOk()->assertSee('Belum ada backup');
        SekolahAktif::set(null);

        $this->artisan('siakad:backup')->assertFailed();

        $this->assertStringContainsString('mysqldump gagal', LogError::sole()->pesan);
        // ZIP sekolah tetap dibuat walaupun database gagal.
        $this->assertFileExists($this->folderBackup.'/'.now()->format('Y-m-d').'/sekolah-mtsalfajar.zip');
    }

    public function test_backup_database_sqlite_dari_file(): void
    {
        $sumber = tempnam(sys_get_temp_dir(), 'db');
        file_put_contents($sumber, 'isi database sqlite');
        File::ensureDirectoryExists($this->folderBackup);
        // Di CI MySQL/MariaDB koneksi bawaannya mysql; yang dites di sini salinan file SQLite.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $sumber]);

        $file = (new BackupDatabase())->buat($this->folderBackup);

        $this->assertSame('isi database sqlite', gzdecode(file_get_contents($file)));
        @unlink($sumber);

        config(['database.connections.sqlite.database' => ':memory:']);
        $this->expectException(RuntimeException::class);
        (new BackupDatabase())->buat($this->folderBackup);
    }

    public function test_versi_dan_catatan_perubahan(): void
    {
        $versi = config('siakad.versi');
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $versi);
        $this->assertStringContainsString('## Versi '.$versi, file_get_contents(resource_path('catatan-perubahan.md')));

        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/dashboard')->assertOk()->assertSee('versi '.$versi);
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/catatan-perubahan')
            ->assertOk()->assertSee('Versi '.$versi)->assertSee('<strong>Modul tambahan</strong>', false);
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/catatan-perubahan')->assertForbidden();
    }
}
