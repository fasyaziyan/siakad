<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Services\HapusDataSekolah;
use App\Services\RapotService;
use App\Support\TampilanSekolah;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/** Logo dan warna tiap sekolah (Pengaturan > Identitas Sekolah). */
class TampilanSekolahTest extends TestCase
{
    use SeedsSekolahLain;

    private function simpan(array $data)
    {
        return $this->actingAs($this->admin, 'user')->post('/pengaturan-sekolah/tampilan', $data + ['warna' => 'hijau']);
    }

    private function cetakRapor(): string
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);

        return view('rapot.cetak', app(RapotService::class)->kelasSekarang($siswa)->toView() + ['siswa' => $siswa, 'no' => 1])->render();
    }

    public function test_admin_mengunggah_mengganti_dan_menghapus_logo(): void
    {
        $this->get('/logo-sekolah')->assertNotFound();
        $this->assertStringNotContainsString('data:image/png', $this->cetakRapor());

        $this->simpan(['logo' => UploadedFile::fake()->image('logo.jpg', 1200, 600)])
            ->assertRedirect('/pengaturan-sekolah')->assertSessionHas('success', 'Logo dan warna sekolah disimpan.');

        // Disimpan ulang sebagai PNG kecil di luar folder public.
        $pertama = TampilanSekolah::untuk($this->sekolah->fresh())->pathLogo();
        $this->assertStringStartsWith($this->folderFoto.'/logo/', $pertama);
        [$lebar, $tinggi, $jenis] = getimagesize($pertama);
        $this->assertSame([400, 200, IMAGETYPE_PNG], [$lebar, $tinggi, $jenis]);

        // Tampil di halaman login tanpa login, dan di rapor.
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertSee('/logo-sekolah?v=', false)->assertDontSee('images/Logo.png');
        $this->get('/logo-sekolah')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('data:image/png', $this->cetakRapor());

        $this->simpan(['logo' => UploadedFile::fake()->image('baru.png', 100, 100)])->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist($pertama);
        $kedua = TampilanSekolah::untuk($this->sekolah->fresh())->pathLogo();
        $this->assertFileExists($kedua);

        // Menyimpan warna saja tidak menghapus logo.
        $this->simpan(['warna' => 'biru']);
        $this->assertFileExists($kedua);

        $this->simpan(['warna' => 'biru', 'hapus_logo' => '1']);
        $this->assertFileDoesNotExist($kedua);
        $this->get('/logo-sekolah')->assertNotFound();
        $this->assertSame('biru', TampilanSekolah::untuk($this->sekolah->fresh())->warna());
    }

    public function test_file_yang_bukan_logo_ditolak(): void
    {
        $this->simpan(['logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')])->assertSessionHasErrors('logo');
        $this->simpan(['logo' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')])->assertSessionHasErrors('logo');
        $this->simpan(['logo' => UploadedFile::fake()->image('logo.png', 20, 20)])->assertSessionHasErrors('logo');
        $this->simpan(['warna' => 'red;}body{display:none'])->assertSessionHasErrors('warna');
        $this->assertNull($this->sekolah->fresh()->pengaturan['tampilan'] ?? null);
    }

    public function test_warna_sekolah_dipakai_di_menu_dan_halaman_login(): void
    {
        $this->get('/')->assertDontSee('--latar-gelap', false);

        $this->simpan(['warna' => 'marun']);
        $this->get('/dashboard')->assertSee('--color-primary:#881337', false);
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertSee('--color-primary:#881337', false);
    }

    public function test_hanya_admin_yang_mengatur_logo_dan_warna(): void
    {
        $this->post('/pengaturan-sekolah/tampilan', ['warna' => 'biru'])->assertRedirect('/login');
        $this->actingAs($this->guru, 'guru')->post('/pengaturan-sekolah/tampilan', ['warna' => 'biru']);
        $this->assertNull($this->sekolah->fresh()->pengaturan['tampilan'] ?? null);
    }

    public function test_logo_dan_warna_tidak_bocor_ke_sekolah_lain(): void
    {
        $this->seedSekolahLain();
        TampilanSekolah::simpanLogo($this->sekolahB, UploadedFile::fake()->image('b.png', 100, 100));
        TampilanSekolah::simpanWarna($this->sekolahB, 'ungu');

        $this->get(self::HOST_B.'/logo-sekolah')->assertOk();
        $this->get(self::HOST_B.'/')->assertOk()->assertSee('/logo-sekolah', false)->assertSee('#6d28d9', false);
        $this->get(self::HOST_A.'/logo-sekolah')->assertNotFound();
        $this->get(self::HOST_A.'/')->assertOk()->assertDontSee('/logo-sekolah', false)->assertDontSee('#6d28d9', false);
    }

    public function test_logo_ikut_terhapus_bersama_data_sekolah(): void
    {
        $this->simpan(['logo' => UploadedFile::fake()->image('logo.png', 100, 100)]);
        $sekolah = $this->sekolah->fresh();
        $path = TampilanSekolah::untuk($sekolah)->pathLogo();

        $sekolah->update(['aktif' => false]);
        app(HapusDataSekolah::class)->hapus($sekolah);
        $this->assertFileDoesNotExist($path);
    }
}
