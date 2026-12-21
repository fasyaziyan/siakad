<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Hal-hal yang ditemukan saat gladi deploy (docs/deploy.md). */
class DeployTest extends TestCase
{
    private const HOST = 'http://localhost';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/coba-ip', fn (Request $request) => $request->ip().' '.$request->getScheme());
    }

    public function test_tanpa_proxy_tepercaya_header_forwarded_diabaikan(): void
    {
        config(['trustedproxy.proxies' => null]);

        $this->get(self::HOST.'/coba-ip', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.9'])
            ->assertOk()->assertSee('127.0.0.1 http');

        $this->get(self::HOST.'/login', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()->assertSee('action="http://localhost/postlogin"', false);
    }

    public function test_di_belakang_proxy_tepercaya_link_https_dan_ip_asli(): void
    {
        config(['trustedproxy.proxies' => '*']);

        $this->get(self::HOST.'/coba-ip', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.9'])
            ->assertOk()->assertSee('203.0.113.9 https');

        $this->get(self::HOST.'/login', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()->assertSee('action="https://localhost/postlogin"', false);
    }

    public function test_proxy_tepercaya_berupa_daftar_ip(): void
    {
        // Permintaan tes datang dari 127.0.0.1.
        config(['trustedproxy.proxies' => '10.0.0.5, 127.0.0.1']);
        $this->get(self::HOST.'/coba-ip', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.9'])
            ->assertSee('203.0.113.9 https');

        // Proxy lain tidak dipercaya.
        config(['trustedproxy.proxies' => '10.0.0.5']);
        $this->get(self::HOST.'/coba-ip', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.9'])
            ->assertSee('127.0.0.1 http');
    }

    public function test_instal_baru_tanpa_sekolah_menunjukkan_langkah_berikutnya(): void
    {
        // Hapus semua sekolah tanpa menghapus data yang menunjuk ke sana;
        // transaksi tes di-rollback setelahnya.
        if (DB::getDriverName() === 'sqlite') {
            // Di SQLite pemeriksaan hanya bisa ditunda sampai commit.
            DB::statement('PRAGMA defer_foreign_keys = ON');
            DB::table('sekolah')->delete();
        } else {
            Schema::withoutForeignKeyConstraints(fn () => DB::table('sekolah')->delete());
        }

        $this->get(self::HOST.'/login')
            ->assertNotFound()
            ->assertSee('Belum ada sekolah di siakad ini')
            ->assertSee('php artisan siakad:sekolah-baru');
    }

    public function test_alamat_tanpa_sekolah_tetap_404_biasa_kalau_sekolah_sudah_ada(): void
    {
        config(['siakad.domain' => 'siakad.test']);

        $this->get('http://tidakada.siakad.test/login')
            ->assertNotFound()
            ->assertDontSee('Belum ada sekolah di siakad ini');
    }
}
