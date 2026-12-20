<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Modul lama yang sudah dihapus (RaportController, halaman contoh SPP,
 * Staff, Users, /coba, /mapel/json, halaman bawaan Laravel UI, route API
 * token) tidak boleh bisa dibuka lagi, dan kolom lamanya sudah tidak ada.
 */
class ModulLamaTest extends TestCase
{
    public static function urlModulLama(): array
    {
        return [
            'daftar rapot lama' => ['get', '/rapot'],
            'rapot lama index2' => ['get', '/rapot/index2'],
            'input rapot kelas VII' => ['get', '/rapot/create'],
            'input rapot kelas VIII' => ['get', '/rapot/create2'],
            'input rapot kelas IX' => ['get', '/rapot/create3'],
            'simpan rapot lama' => ['post', '/rapot'],
            'edit rapot lama' => ['get', '/rapot/edit/1'],
            'cetak rapot lama' => ['get', '/rapot/cetak/1'],
            'nilai kurang kkm' => ['post', '/rapot/nilaikurang'],
            'mapel json' => ['get', '/mapel/json'],
            'spp' => ['get', '/spp'],
            'staff' => ['get', '/staff'],
            'users' => ['get', '/users'],
            'coba' => ['get', '/coba'],
            'daftar akun laravel ui' => ['get', '/register'],
            'simpan daftar akun' => ['post', '/register'],
            'lupa password laravel ui' => ['get', '/password/reset'],
            'kirim email reset' => ['post', '/password/email'],
            'konfirmasi password' => ['get', '/password/confirm'],
            'verifikasi email' => ['get', '/email/verify'],
            'api user' => ['get', '/api/user'],
        ];
    }

    #[DataProvider('urlModulLama')]
    public function test_url_modul_lama_sudah_tidak_ada(string $method, string $url): void
    {
        $this->actingAs($this->admin, 'user')->{$method}($url)->assertNotFound();
    }

    public function test_paket_dan_kolom_lama_sudah_dihapus(): void
    {
        $this->assertFalse(class_exists(\Laravel\Ui\UiServiceProvider::class), 'laravel/ui masih terpasang');
        $this->assertFalse(class_exists(\Livewire\Livewire::class), 'livewire masih terpasang');
        $this->assertArrayNotHasKey('api', config('auth.guards'));

        foreach (['users', 'guru', 'siswa'] as $tabel) {
            $this->assertFalse(Schema::hasColumn($tabel, 'level'), "$tabel.level");
        }
        $this->assertFalse(Schema::hasColumn('rapot', 'n_tik'));
    }

    public function test_migration_kolom_lama_tidak_menghapus_nilai_informatika_yang_masih_ada(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Hanya di SQLite (perubahan skema di dalam transaksi tes).');
        }

        $migration = require database_path('migrations/2026_12_27_100000_hapus_kolom_lama.php');
        DB::statement('PRAGMA defer_foreign_keys = ON');

        $migration->down();
        $this->assertTrue(Schema::hasColumn('rapot', 'n_tik'));
        $this->assertSame('admin', DB::table('users')->where('id', $this->admin->id)->value('level'));

        DB::table('rapot')->where('id_siswa', self::SISWA_1)->update(['n_tik' => '88']);
        try {
            $migration->up();
            $this->fail('Migration seharusnya berhenti.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('1 baris rapot masih berisi nilai Informatika lama', $e->getMessage());
        }
        $this->assertTrue(Schema::hasColumn('rapot', 'n_tik'));
        $this->assertTrue(Schema::hasColumn('users', 'level'));

        DB::table('rapot')->update(['n_tik' => null]);
        $migration->up();
        $this->assertFalse(Schema::hasColumn('rapot', 'n_tik'));
        $this->assertFalse(Schema::hasColumn('users', 'level'));
    }
}
