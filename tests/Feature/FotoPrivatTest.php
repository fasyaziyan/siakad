<?php

namespace Tests\Feature;

use App\Models\OrangTua;
use App\Models\Siswa;
use App\Support\FotoProfil;
use App\Support\ModulSekolah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Foto siswa dan guru disimpan di luar public dan hanya dibuka lewat route
 * yang mengecek login dan sekolah. Dulu foto ada di public/img/ dan ikut
 * ter-commit di repo.
 */
class FotoPrivatTest extends TestCase
{
    use SeedsSekolahLain;

    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();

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

    /** Masuk sebagai satu akun saja: sesi tes membawa login guard lain dari permintaan sebelumnya. */
    private function sebagai($akun, string $guard): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $this->actingAs($akun, $guard);
    }

    private function fotoBaru(string $jenis, string $id, string $isi): string
    {
        File::ensureDirectoryExists(FotoProfil::folder($jenis));
        $nama = strtolower($id).'.jpg';
        file_put_contents(FotoProfil::folder($jenis).'/'.$nama, $isi);
        DB::table($jenis)->where('id_'.$jenis, $id)->update(['foto' => $nama]);

        return $nama;
    }

    private function ortu(array $anak): OrangTua
    {
        ModulSekolah::simpan($this->sekolah, ['ortu' => true]);
        $ortu = new OrangTua(['nama' => 'Ortu', 'telepon' => '0812'.random_int(10000000, 99999999), 'password' => bcrypt(self::PASSWORD), 'aktif' => true]);
        $ortu->harus_ganti_password = false;
        $ortu->save();
        $ortu->anak()->sync($anak);

        return $ortu;
    }

    public function test_unggahan_disimpan_di_luar_public_dan_profil_memakai_route_foto(): void
    {
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/siswa/update/'.self::SISWA_1, [
            'nisn' => self::NISN_1, 'nama' => 'Budi Santoso', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2010-01-01', 'nama_ayah' => 'Ayah', 'nama_ibu' => 'Ibu', 'alamat' => 'Kandat',
            'telepon' => '081234567890', 'agama' => 'Islam', 'email' => 'budi@siakad.test',
            'foto' => UploadedFile::fake()->image('budi.jpg'),
        ])->assertSessionHasNoErrors();

        $foto = Siswa::findOrFail(self::SISWA_1)->foto;
        $this->assertFileExists($this->folderFoto.'/siswa/'.$foto);
        $this->assertSame([], File::files($this->publicDir.'/img/siswa'));

        $this->actingAs(Siswa::findOrFail(self::SISWA_1), 'siswa')->get(self::HOST_A.'/siswa/profil')
            ->assertOk()->assertSee('/foto/siswa/'.self::SISWA_1.'?v=', false)->assertDontSee('img/siswa/', false);
    }

    public function test_foto_siswa_hanya_untuk_yang_boleh_melihat_siswanya(): void
    {
        $this->fotoBaru('siswa', self::SISWA_1, 'foto budi');
        $url = self::HOST_A.'/foto/siswa/'.self::SISWA_1;

        $this->get($url)->assertRedirect();
        $this->assertSame('foto budi', $this->sebagai($this->admin, 'user')->get($url)->assertOk()->streamedContent());
        $this->sebagai($this->siswa, 'siswa')->get($url)->assertOk();
        $this->sebagai($this->wali, 'guru')->get($url)->assertOk();

        // Guru yang bukan wali kelas Budi dan siswa lain tidak boleh.
        $this->sebagai($this->guru, 'guru')->get($url)->assertForbidden();
        $siti = Siswa::findOrFail(self::SISWA_2);
        $this->sebagai($siti, 'siswa')->get($url)->assertForbidden();

        // Orang tua hanya anaknya sendiri.
        $this->sebagai($this->ortu([self::SISWA_1]), 'ortu')->get($url)->assertOk();
        $this->sebagai($this->ortu([self::SISWA_2]), 'ortu')->get($url)->assertForbidden();

        $this->sebagai($this->admin, 'user')->get($url)->assertHeader('Cache-Control', 'max-age=86400, private');
    }

    public function test_foto_guru_hanya_untuk_admin_dan_guru_itu_sendiri(): void
    {
        $this->fotoBaru('guru', self::GURU_MAPEL, 'foto guru');
        $url = self::HOST_A.'/foto/guru/'.self::GURU_MAPEL;

        $this->sebagai($this->admin, 'user')->get($url)->assertOk();
        $this->sebagai($this->guru, 'guru')->get($url)->assertOk();
        $this->sebagai($this->wali, 'guru')->get($url)->assertForbidden();
        $this->sebagai($this->siswa, 'siswa')->get($url)->assertForbidden();
    }

    public function test_foto_sekolah_lain_tidak_bisa_dibuka(): void
    {
        $this->fotoBaru('siswa', self::B_SISWA, 'foto sekolah lain');

        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/foto/siswa/'.self::B_SISWA)->assertNotFound();
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/foto/siswa/'.self::B_SISWA)->assertOk();
    }

    public function test_tanpa_foto_atau_file_hilang_404(): void
    {
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/foto/siswa/'.self::SISWA_1)->assertNotFound();
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['foto' => 'hilang.jpg']);
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/foto/siswa/'.self::SISWA_1)->assertNotFound();
        $this->assertNull(FotoProfil::url(Siswa::findOrFail(self::SISWA_1)));
    }

    public function test_foto_lama_di_public_tetap_tampil_lalu_dipindah(): void
    {
        file_put_contents($this->publicDir.'/img/siswa/1658029882.jpg', 'foto lama budi');
        file_put_contents($this->publicDir.'/img/siswa/1658029999.jpg', 'tidak dipakai siapa pun');
        file_put_contents($this->publicDir.'/img/siswa/default.png', 'bawaan');
        file_put_contents($this->publicDir.'/img/guru/1658036810.jpg', 'foto lama guru');
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['foto' => '1658029882.jpg']);
        DB::table('guru')->where('id_guru', self::GURU_MAPEL)->update(['foto' => '1658036810.jpg']);

        // Sebelum dipindah, foto lama tetap bisa dibuka lewat route foto.
        $this->assertSame('foto lama budi', $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/foto/siswa/'.self::SISWA_1)->streamedContent());

        $this->artisan('siakad:pindah-foto')->assertSuccessful()
            ->expectsOutputToContain('1658029999.jpg');

        $this->assertSame('foto lama budi', file_get_contents($this->folderFoto.'/siswa/1658029882.jpg'));
        $this->assertSame('foto lama guru', file_get_contents($this->folderFoto.'/guru/1658036810.jpg'));
        $this->assertFileDoesNotExist($this->publicDir.'/img/siswa/1658029882.jpg');
        $this->assertFileDoesNotExist($this->publicDir.'/img/guru/1658036810.jpg');
        // File yang tidak dipakai dan default.png dibiarkan.
        $this->assertFileExists($this->publicDir.'/img/siswa/1658029999.jpg');
        $this->assertFileExists($this->publicDir.'/img/siswa/default.png');
        $this->assertFileDoesNotExist($this->folderFoto.'/siswa/1658029999.jpg');

        $this->assertSame('foto lama budi', $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/foto/siswa/'.self::SISWA_1)->streamedContent());

        // Aman dijalankan lagi.
        $this->artisan('siakad:pindah-foto')->assertSuccessful();
        $this->assertSame('foto lama budi', file_get_contents($this->folderFoto.'/siswa/1658029882.jpg'));
    }

    public function test_pindah_dari_salinan_folder_lama(): void
    {
        $salinan = sys_get_temp_dir().'/siakad-img-lama-'.uniqid();
        File::ensureDirectoryExists($salinan.'/siswa');
        file_put_contents($salinan.'/siswa/1658029882.jpg', 'dari salinan');
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['foto' => '1658029882.jpg']);

        $this->artisan('siakad:pindah-foto', ['--dari' => $salinan, '--salin' => true])->assertSuccessful();

        $this->assertSame('dari salinan', file_get_contents($this->folderFoto.'/siswa/1658029882.jpg'));
        $this->assertFileExists($salinan.'/siswa/1658029882.jpg');
        File::deleteDirectory($salinan);
    }

    public function test_pindah_gagal_kalau_foto_lama_tidak_bisa_dihapus(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('root bisa menghapus file di folder read-only.');
        }

        file_put_contents($this->publicDir.'/img/siswa/1658029882.jpg', 'foto lama budi');
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['foto' => '1658029882.jpg']);
        // Seperti folder public/img milik root saat perintah dijalankan sebagai www-data.
        chmod($this->publicDir.'/img/siswa', 0555);

        try {
            $this->artisan('siakad:pindah-foto')->assertFailed()
                ->expectsOutputToContain('masih bisa dibuka tanpa login');
        } finally {
            chmod($this->publicDir.'/img/siswa', 0755);
        }

        $this->assertSame('foto lama budi', file_get_contents($this->folderFoto.'/siswa/1658029882.jpg'));
        $this->assertFileExists($this->publicDir.'/img/siswa/1658029882.jpg');

        // Setelah hak tulisnya dibetulkan, jalankan lagi: file lama terhapus.
        $this->artisan('siakad:pindah-foto')->assertSuccessful();
        $this->assertFileDoesNotExist($this->publicDir.'/img/siswa/1658029882.jpg');
    }

    public function test_ganti_dan_hapus_foto_menghapus_file_lama(): void
    {
        $lama = $this->fotoBaru('guru', self::GURU_MAPEL, 'foto lama');
        DB::table('mapel')->where('id_guru', self::GURU_MAPEL)->delete();

        $this->actingAs($this->admin, 'user')->from('/guru')->post(self::HOST_A.'/guru/delete/'.self::GURU_MAPEL);

        $this->assertDatabaseMissing('guru', ['id_guru' => self::GURU_MAPEL]);
        $this->assertFileDoesNotExist($this->folderFoto.'/guru/'.$lama);
    }

    public function test_ekspor_dan_hapus_data_sekolah_memakai_folder_foto(): void
    {
        $nama = $this->fotoBaru('siswa', self::B_SISWA, 'foto sekolah b');

        $zip = app(\App\Services\EksporDataSekolah::class)->buat($this->sekolahB);
        $arsip = new \ZipArchive();
        $arsip->open($zip);
        $this->assertSame('foto sekolah b', $arsip->getFromName('foto/siswa/'.$nama));
        $arsip->close();
        @unlink($zip);

        $this->sekolahB->forceFill(['aktif' => false])->save();
        app(\App\Services\HapusDataSekolah::class)->hapus($this->sekolahB);
        $this->assertFileDoesNotExist($this->folderFoto.'/siswa/'.$nama);
    }
}
