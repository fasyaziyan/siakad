<?php

namespace Tests\Feature;

use App\Models\LogError;
use App\Models\Pengelola;
use App\Services\BackupDatabase;
use App\Services\BackupLuar;
use App\Services\SandiBackup;
use App\Support\SekolahAktif;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/** Salinan backup terenkripsi ke penyimpanan S3 di luar server. */
class BackupLuarTest extends TestCase
{
    use SeedsSekolahLain;

    private const PENGELOLA = 'http://admin.siakad.test';

    private Pengelola $pengelola;

    private string $folderBackup;

    private string $kunci;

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
        $this->kunci = SandiBackup::kunciBaru();
        config([
            'siakad.backup.folder' => $this->folderBackup,
            'siakad.backup.kunci' => $this->kunci,
            'siakad.backup.luar_hari' => 30,
        ]);

        $this->app->instance(BackupDatabase::class, new class extends BackupDatabase {
            public function buat(string $folder): string
            {
                file_put_contents($folder.'/database.sql.gz', gzencode('-- dump siakad'));

                return $folder.'/database.sql.gz';
            }
        });
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folderBackup);

        parent::tearDown();
    }

    private function aktifkanLuar(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        $disk = Storage::fake(BackupLuar::DISK);
        config(['filesystems.disks.'.BackupLuar::DISK.'.bucket' => 'backup-siakad']);

        return $disk;
    }

    private function sementara(string $isi = ''): string
    {
        $path = tempnam(sys_get_temp_dir(), 'uji');
        file_put_contents($path, $isi);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }

    public function test_enkripsi_bisa_dibuka_lagi_dan_menolak_kunci_salah_atau_file_rusak(): void
    {
        $sandi = new SandiBackup();
        $kunci = SandiBackup::kunci($this->kunci);

        foreach (['', 'pendek', random_bytes(2 * 1024 * 1024 + 123)] as $isi) {
            $asli = $this->sementara($isi);
            $enc = $this->sementara();
            $buka = $this->sementara();

            $sandi->enkripsi($asli, $enc, $kunci);
            $this->assertStringStartsWith(SandiBackup::PENANDA, file_get_contents($enc));
            if ($isi !== '') {
                $this->assertStringNotContainsString(substr($isi, 0, 6), substr(file_get_contents($enc), strlen(SandiBackup::PENANDA)));
            }

            $sandi->dekripsi($enc, $buka, $kunci);
            $this->assertSame($isi, file_get_contents($buka));
        }

        $asli = $this->sementara('data siswa rahasia');
        $enc = $this->sementara();
        $sandi->enkripsi($asli, $enc, $kunci);
        $isiEnc = file_get_contents($enc);

        // Kunci lain.
        $this->assertGagalDibuka($enc, SandiBackup::kunci(SandiBackup::kunciBaru()), 'Kunci salah atau file backup rusak');

        // Satu byte diubah.
        $rusak = $isiEnc;
        $rusak[strlen($rusak) - 3] = chr(ord($rusak[strlen($rusak) - 3]) ^ 1);
        $this->assertGagalDibuka($this->sementara($rusak), $kunci, 'Kunci salah atau file backup rusak');

        // Terpotong.
        $this->assertGagalDibuka($this->sementara(substr($isiEnc, 0, -5)), $kunci, 'terpotong');

        // Bukan file backup.
        $this->assertGagalDibuka($this->sementara('-- dump biasa'), $kunci, 'Bukan file backup');
    }

    private function assertGagalDibuka(string $enc, string $kunci, string $pesan): void
    {
        $tujuan = sys_get_temp_dir().'/uji-buka-'.uniqid();
        try {
            (new SandiBackup())->dekripsi($enc, $tujuan, $kunci);
            $this->fail('Seharusnya gagal dibuka.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }
        $this->assertFileDoesNotExist($tujuan);
    }

    public function test_kunci_kosong_atau_salah_format_ditolak(): void
    {
        foreach (['', 'bukan-base64', 'base64:'.base64_encode('pendek')] as $kunci) {
            try {
                SandiBackup::kunci($kunci);
                $this->fail('Seharusnya ditolak: '.$kunci);
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('SIAKAD_BACKUP_KUNCI', $e->getMessage());
            }
        }

        $this->artisan('siakad:backup-kunci')
            ->expectsOutputToContain('SIAKAD_BACKUP_KUNCI=base64:')
            ->assertSuccessful();
    }

    public function test_backup_harian_disalin_terenkripsi_ke_penyimpanan_luar(): void
    {
        $disk = $this->aktifkanLuar();
        $lama = now()->subDays(40)->format('Y-m-d');
        $baru = now()->subDays(5)->format('Y-m-d');
        $disk->put($lama.'/database.sql.gz.enc', 'lama');
        $disk->put($baru.'/database.sql.gz.enc', 'baru');
        $disk->put('catatan/baca.txt', 'bukan folder tanggal');
        SekolahAktif::set(null);

        $this->artisan('siakad:backup')
            ->expectsOutputToContain('Salinan terenkripsi sudah diunggah')
            ->assertSuccessful();

        $hariIni = now()->format('Y-m-d');
        $disk->assertExists($hariIni.'/database.sql.gz.enc');
        $disk->assertExists($hariIni.'/sekolah-mtsalfajar.zip.enc');
        $disk->assertExists($hariIni.'/sekolah-smpn1.zip.enc');
        $disk->assertMissing($hariIni.'/database.sql.gz');

        // Isinya terenkripsi dan bisa dibuka lagi dengan kunci yang sama.
        $enc = $this->sementara($disk->get($hariIni.'/database.sql.gz.enc'));
        $this->assertStringStartsWith(SandiBackup::PENANDA, $disk->get($hariIni.'/database.sql.gz.enc'));
        $tujuan = sys_get_temp_dir().'/uji-'.uniqid().'.sql.gz';
        $this->artisan('siakad:backup-buka', ['file' => $enc, 'tujuan' => $tujuan])->assertSuccessful();
        $this->assertSame('-- dump siakad', gzdecode(file_get_contents($tujuan)));
        @unlink($tujuan);

        // Masa simpan di penyimpanan luar.
        $disk->assertMissing($lama.'/database.sql.gz.enc');
        $disk->assertExists($baru.'/database.sql.gz.enc');
        $disk->assertExists('catatan/baca.txt');

        $terakhir = BackupLuar::terakhir();
        $this->assertTrue($terakhir['berhasil']);
        $this->assertSame(3, $terakhir['file']);

        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola')
            ->assertOk()
            ->assertSee('Salinan luar')
            ->assertDontSee('Belum ada salinan backup')
            ->assertDontSee('Backup hanya ada di server ini');
    }

    public function test_tanpa_kunci_salinan_luar_gagal_tanpa_mengunggah_file_terbuka(): void
    {
        $disk = $this->aktifkanLuar();
        config(['siakad.backup.kunci' => null]);
        SekolahAktif::set(null);

        $this->artisan('siakad:backup')->assertFailed();

        // Backup di server tetap dibuat, tapi tidak ada yang diunggah.
        $this->assertFileExists($this->folderBackup.'/'.now()->format('Y-m-d').'/database.sql.gz');
        $this->assertSame([], $disk->allFiles());
        $this->assertStringContainsString('SIAKAD_BACKUP_KUNCI', LogError::sole()->pesan);
        $this->assertFalse(BackupLuar::terakhir()['berhasil']);

        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola')
            ->assertOk()
            ->assertSee('Salinan ke penyimpanan luar gagal');
    }

    public function test_tanpa_penyimpanan_luar_backup_tetap_jalan_dan_pengelola_diingatkan(): void
    {
        SekolahAktif::set(null);

        $this->artisan('siakad:backup')
            ->expectsOutputToContain('Penyimpanan luar belum diatur')
            ->assertSuccessful();
        $this->assertNull(BackupLuar::terakhir());

        $this->artisan('siakad:backup-luar --uji')->assertFailed();

        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola')
            ->assertOk()
            ->assertSee('Backup hanya ada di server ini')
            ->assertSee('Belum diatur');
    }

    public function test_uji_dan_unggah_ulang_lewat_perintah(): void
    {
        $disk = $this->aktifkanLuar();

        $this->artisan('siakad:backup-luar --uji')
            ->expectsOutputToContain('bisa ditulis, dibaca dan dihapus')
            ->assertSuccessful();
        $this->assertSame([], $disk->allFiles());

        $this->artisan('siakad:backup-luar')->assertFailed();

        SekolahAktif::set(null);
        $this->artisan('siakad:backup --tanpa-luar')->assertSuccessful();
        $this->assertSame([], $disk->allFiles());

        $this->artisan('siakad:backup-luar')->assertSuccessful();
        $disk->assertExists(now()->format('Y-m-d').'/database.sql.gz.enc');
    }
}
