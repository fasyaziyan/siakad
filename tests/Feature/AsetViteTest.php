<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Aset frontend dibundel Vite (resources/js, resources/css) ke public/build,
 * dan hasil build itu ikut di-commit supaya server tidak perlu Node.
 * Tes ini memakai manifest yang sebenarnya.
 */
class AsetViteTest extends TestCase
{
    private const ENTRY = [
        'resources/css/app.css',
        'resources/js/app.js',
        'resources/js/login.js',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withVite();
    }

    public function test_manifest_berisi_semua_entry_dan_filenya_ada(): void
    {
        $manifest = $this->manifest();

        foreach (self::ENTRY as $entry) {
            $this->assertArrayHasKey($entry, $manifest, "$entry belum ada di manifest. Jalankan npm run build.");
        }
        foreach ($manifest as $chunk) {
            foreach (array_merge([$chunk['file']], $chunk['css'] ?? [], $chunk['assets'] ?? []) as $file) {
                $this->assertFileExists(public_path('build/'.$file));
            }
        }
    }

    public function test_halaman_login_memakai_aset_vite(): void
    {
        foreach (['/', '/login'] as $url) {
            $response = $this->get($url)->assertOk()->assertSee(route('postlogin'), false);
            $this->assertAsetAda($response, ['resources/css/app.css', 'resources/js/login.js']);
        }
    }

    public static function halaman(): array
    {
        $halaman = [];
        foreach (['admin' => HalamanTest::halamanAdmin(), 'guru' => HalamanTest::halamanGuru(),
            'wali' => HalamanTest::halamanWali(), 'siswa' => HalamanTest::halamanSiswa()] as $role => $daftar) {
            foreach ($daftar as $nama => [$url]) {
                $halaman["$role: $nama"] = [$role, $url];
            }
        }

        return $halaman;
    }

    #[DataProvider('halaman')]
    public function test_halaman_memakai_aset_vite_tanpa_cdn(string $role, string $url): void
    {
        [$user, $guard] = match ($role) {
            'admin' => [$this->admin, 'user'],
            'guru' => [$this->guru, 'guru'],
            'wali' => [$this->wali, 'guru'],
            'siswa' => [$this->siswa, 'siswa'],
        };

        $response = $this->actingAs($user, $guard)->get($url)->assertOk();

        $this->assertAsetAda($response, ['resources/css/app.css', 'resources/js/app.js']);

        // Library tidak lagi dimuat dari CDN, dari salinan lama di public/, atau
        // dari tema Purple Admin yang sudah diganti Tailwind + daisyUI.
        foreach (['cdn.jsdelivr.net', 'cdn.datatables.net', 'vendor.bundle.base.js', 'js/app.js"', 'css/app.css"',
            'css/style.css', 'materialdesignicons', 'class="mdi '] as $lama) {
            $response->assertDontSee($lama, false);
        }
    }

    /**
     * Script di view harus <script type="module"> (atau JSON), karena script
     * biasa jalan sebelum app.js memasang jQuery dan library lain.
     */
    public function test_script_di_view_bertipe_module(): void
    {
        $salah = [];
        foreach (Finder::create()->in(resource_path('views'))->name('*.blade.php')->files() as $file) {
            preg_match_all('/<script\b[^>]*>/i', $file->getContents(), $tag);
            foreach ($tag[0] as $script) {
                if (! preg_match('/type="(module|application\/json)"/', $script)) {
                    $salah[] = $file->getRelativePathname().': '.$script;
                }
            }
        }

        $this->assertSame([], $salah);
    }

    private function manifest(): array
    {
        $path = public_path('build/manifest.json');
        $this->assertFileExists($path, 'public/build/manifest.json tidak ada. Jalankan npm run build.');

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /** Semua file entry (dan CSS-nya) dirujuk halaman dan ada di public/build. */
    private function assertAsetAda(TestResponse $response, array $entry): void
    {
        $manifest = $this->manifest();
        foreach ($entry as $nama) {
            $files = array_merge([$manifest[$nama]['file']], $manifest[$nama]['css'] ?? []);
            foreach ($files as $file) {
                $response->assertSee('/build/'.$file, false);
                $this->assertFileExists(public_path('build/'.$file));
            }
        }
    }
}
