<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Halaman produk untuk calon sekolah di SIAKAD_HOST_PRODUK. */
class HalamanProdukTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'siakad.domain' => 'siakad.test',
            'siakad.sekolah_bawaan' => 'mtsalfajar',
            'siakad.produk' => ['host' => 'siakad.test, www.siakad.test', 'nama' => 'Siakad', 'whatsapp' => '6281200000000', 'email' => 'halo@siakad.test'],
        ]);
    }

    public function test_alamat_produk_menampilkan_halaman_produk_bukan_sekolah(): void
    {
        foreach (['http://siakad.test/', 'http://WWW.siakad.test/'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Rapor, presensi dan data sekolah dalam satu aplikasi')
                ->assertSee('https://wa.me/6281200000000?text=', false)
                ->assertSee('mailto:halo@siakad.test', false)
                ->assertSee('images/produk/dashboard.jpg', false)
                ->assertDontSee('MTs Al Fajar');
        }

        foreach (['dashboard.jpg', 'input-nilai.jpg', 'orang-tua-hp.jpg'] as $gambar) {
            $this->assertFileExists(public_path('images/produk/'.$gambar));
        }
    }

    public function test_alamat_produk_tidak_membuka_halaman_lain(): void
    {
        $this->get('http://siakad.test/login')->assertNotFound();
        $this->get('http://siakad.test/dashboard')->assertNotFound();
        $this->post('http://siakad.test/postlogin', ['login' => 'admin@siakad.test', 'password' => self::PASSWORD])->assertNotFound();
        $this->assertGuest('user');
    }

    public function test_tanpa_kontak_tombol_hubungi_tidak_tampil(): void
    {
        config(['siakad.produk.whatsapp' => '', 'siakad.produk.email' => null]);

        $this->get('http://siakad.test/')->assertOk()->assertDontSee('Hubungi kami')->assertDontSee('wa.me');
    }

    public function test_sekolah_tetap_terbuka_di_alamatnya(): void
    {
        $this->get('http://mtsalfajar.siakad.test/')->assertOk()->assertSee('MTs Al Fajar');
        // Tanpa SIAKAD_HOST_PRODUK alamat utama tetap membuka sekolah bawaan seperti dulu.
        config(['siakad.produk.host' => null]);
        $this->get('http://siakad.test/')->assertOk()->assertSee('MTs Al Fajar');
    }
}
