<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Hapus foto profil dan password awal akun baru. */
class FotoDanPasswordTest extends TestCase
{
    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();

        // Folder public sementara, supaya tes tidak menyentuh public/img milik repo.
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

    public function test_input_oldfoto_tidak_bisa_menghapus_file_lain(): void
    {
        file_put_contents($this->publicDir.'/img/siswa/lama.jpg', 'foto lama');
        file_put_contents($this->publicDir.'/penting.txt', 'jangan dihapus');
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['foto' => 'lama.jpg']);

        $this->actingAs($this->admin, 'user')
            ->post('/siswa/update/'.self::SISWA_1, $this->formSiswa() + [
                'foto' => UploadedFile::fake()->image('baru.jpg'),
                'oldfoto' => '../../penting.txt',
            ])
            ->assertRedirect(route('siswa.index'));

        $this->assertFileExists($this->publicDir.'/penting.txt');
        // Yang dihapus adalah foto lama siswa itu sendiri, dari database.
        $this->assertFileDoesNotExist($this->publicDir.'/img/siswa/lama.jpg');

        $fotoBaru = Siswa::findOrFail(self::SISWA_1)->foto;
        $this->assertNotSame('lama.jpg', $fotoBaru);
        // Foto baru disimpan di luar public.
        $this->assertFileExists($this->folderFoto.'/siswa/'.$fotoBaru);
        $this->assertFileDoesNotExist($this->publicDir.'/img/siswa/'.$fotoBaru);
    }

    public function test_foto_disimpan_dengan_nama_acak_dan_ekstensi_dari_isi_file(): void
    {
        // Nama dari ULID (dulu time(): dua unggahan di detik yang sama, juga dari
        // sekolah lain, saling menimpa), ekstensi dari isi file.
        $this->actingAs($this->admin, 'user')
            ->post('/siswa/update/'.self::SISWA_1, $this->formSiswa() + [
                'foto' => UploadedFile::fake()->image('foto saya.jpg'),
            ])
            ->assertRedirect(route('siswa.index'));

        $foto = Siswa::findOrFail(self::SISWA_1)->foto;
        $this->assertMatchesRegularExpression('/^[0-9a-z]{26}\.jpg$/', $foto);
        $this->assertFileExists($this->folderFoto.'/siswa/'.$foto);
    }

    public function test_hapus_siswa_tidak_menghapus_default_png(): void
    {
        file_put_contents($this->publicDir.'/img/siswa/default.png', 'foto bawaan');
        // Foreign key: siswa yang masih punya nilai/rapot tidak bisa dihapus.
        DB::table('detnilai')->where('id_siswa', self::SISWA_2)->delete();
        DB::table('rapot')->where('id_siswa', self::SISWA_2)->delete();

        $this->actingAs($this->admin, 'user')
            ->from('/siswa')
            ->post('/siswa/delete/'.self::SISWA_2)
            ->assertRedirect('/siswa');

        $this->assertDatabaseMissing('siswa', ['id_siswa' => self::SISWA_2]);
        $this->assertFileExists($this->publicDir.'/img/siswa/default.png');
    }

    public function test_hapus_guru_yang_fotonya_sudah_tidak_ada_tidak_error(): void
    {
        DB::table('guru')->where('id_guru', self::GURU_MAPEL)->update(['foto' => 'hilang.jpg']);
        // Foreign key: guru yang masih mengajar mapel tidak bisa dihapus.
        DB::table('mapel')->where('id_guru', self::GURU_MAPEL)->delete();

        $this->actingAs($this->admin, 'user')
            ->from('/guru')
            ->post('/guru/delete/'.self::GURU_MAPEL)
            ->assertRedirect('/guru');

        $this->assertDatabaseMissing('guru', ['id_guru' => self::GURU_MAPEL]);
    }

    public function test_password_awal_siswa_baru_acak_dan_ditampilkan_sekali(): void
    {
        $this->actingAs($this->admin, 'user')
            ->post('/siswa', array_merge($this->formSiswa(), ['nisn' => '0012345699', 'nama' => 'Rina Kartika']))
            ->assertRedirect(route('siswa.index'))
            ->assertSessionHas('simpan');

        $akun = session('password_awal');
        // Siswa login dengan NISN.
        $this->assertSame('0012345699', $akun['email']);
        $this->assertSame(10, strlen($akun['password']));

        $siswa = Siswa::where('nisn', '0012345699')->firstOrFail();
        $this->assertTrue(Hash::check($akun['password'], $siswa->password));
        $this->assertFalse(Hash::check('Rina123', $siswa->password), 'password awal tidak boleh lagi nama depan + 123');
        $this->assertTrue($siswa->harus_ganti_password);

        // Halaman daftar siswa menampilkan password itu ke admin.
        $this->actingAs($this->admin, 'user')
            ->withSession(['password_awal' => $akun])
            ->get('/siswa')
            ->assertOk()
            ->assertSee($akun['password']);
    }

    public function test_perintah_password_default_mencari_dan_mengganti_password_lama(): void
    {
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['password' => Hash::make('Budi123')]);
        DB::table('guru')->where('id_guru', self::GURU_MAPEL)->update(['password' => Hash::make('Guru123')]);

        $this->artisan('siakad:password-default')
            ->expectsOutputToContain('budi@siakad.test')
            ->expectsOutputToContain('guru@siakad.test')
            ->doesntExpectOutputToContain('siti@siakad.test')
            ->assertSuccessful();

        // Tanpa --reset tidak ada yang berubah.
        $this->assertTrue(Hash::check('Budi123', Siswa::findOrFail(self::SISWA_1)->password));

        $this->artisan('siakad:password-default --reset')->assertSuccessful();

        $this->assertFalse(Hash::check('Budi123', Siswa::findOrFail(self::SISWA_1)->password));
        $this->assertFalse(Hash::check('Guru123', Guru::findOrFail(self::GURU_MAPEL)->password));
        // Akun lain tidak disentuh.
        $this->assertTrue(Hash::check(self::PASSWORD, Siswa::findOrFail(self::SISWA_2)->password));

        $this->artisan('siakad:password-default')
            ->expectsOutputToContain('Tidak ada akun')
            ->assertSuccessful();
    }

    private function formSiswa(): array
    {
        return [
            'nisn' => self::NISN_1,
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => 'Laki-laki',
            'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-05-01',
            'nama_ayah' => 'Ayah Budi',
            'nama_ibu' => 'Ibu Budi',
            'alamat' => 'Jl. Merdeka No. 1',
            'telepon' => '081234567890',
            'agama' => 'Islam',
            'email' => 'budi.baru@siakad.test',
            'id_kelas' => self::KELAS,
        ];
    }
}
