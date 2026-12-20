<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Modul lama yang sudah dihapus (RaportController, halaman contoh SPP,
 * Staff, Users, /coba, /mapel/json) tidak boleh bisa dibuka lagi.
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
        ];
    }

    #[DataProvider('urlModulLama')]
    public function test_url_modul_lama_sudah_tidak_ada(string $method, string $url): void
    {
        $this->actingAs($this->admin, 'user')->{$method}($url)->assertNotFound();
    }
}
