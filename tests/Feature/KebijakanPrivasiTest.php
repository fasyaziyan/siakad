<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Halaman kebijakan privasi di /privasi. Teksnya templat yang perlu dicek
 * dulu, jadi halaman dan tautannya baru muncul setelah
 * SIAKAD_PRIVASI_TERBIT=true; pengelola bisa melihat pratinjaunya.
 */
class KebijakanPrivasiTest extends TestCase
{
    private function terbitkan(): void
    {
        config([
            'siakad.privasi' => ['terbit' => true, 'tanggal' => '2027-01-15'],
            'siakad.penagih.nama' => 'Fasya Tech',
            'siakad.penagih.kontak' => '0812-0000-0000',
            'siakad.produk.email' => 'halo@siakad.test',
            'siakad.backup.hari' => 14,
            'siakad.backup.luar_hari' => 30,
        ]);
    }

    public function test_belum_terbit_halaman_dan_tautannya_tidak_ada(): void
    {
        $this->get('/privasi')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('Kebijakan privasi');
    }

    public function test_setelah_terbit_tampil_dengan_nama_sekolah_dan_kontak(): void
    {
        $this->terbitkan();
        config([
            'siakad.log_akses_hari' => 200,
            'siakad.log_pengelola_hari' => 800,
            'siakad.privasi.hosting' => 'PT Contoh Hosting',
            'siakad.privasi.log_server_hari' => 10,
            'siakad.notifikasi.simpan_hari' => 90,
            'siakad.notifikasi.email' => false,
        ]);
        $this->sekolah->forceFill(['telepon' => '0354-123456', 'email' => 'tu@sekolah.test', 'alamat' => 'Jl. Contoh 1'])->save();

        $this->get('/')->assertOk()->assertSee('Kebijakan privasi')->assertSee(route('privasi'), false);
        $this->get('/privasi')->assertOk()
            ->assertSee('Kebijakan Privasi Siakad')
            ->assertSee('dipakai '.$this->sekolah->nama, false)
            ->assertSee('Terakhir diperbarui: 15 Januari 2027')
            ->assertSee('disediakan oleh Fasya Tech')
            ->assertSeeText('Fasya Tech, halo@siakad.test, 0812-0000-0000.')
            ->assertSee('masa simpan cadangan, yaitu 30 hari')
            ->assertSee('paling lambat 30 hari setelah salinan itu diserahkan')
            ->assertSeeText('Catatan akses data siswa: 200 hari.')
            ->assertSeeText('Notifikasi orang tua: 90 hari.')
            ->assertSeeText('Catatan tindakan kami, misalnya saat masuk sebagai admin sekolah atau mengekspor data: 800 hari.')
            ->assertSeeText('Catatan server, berisi alamat IP dan halaman yang dibuka: 10 hari.')
            ->assertSeeText('Tagihan langganan sekolah: 10 tahun')
            ->assertSeeText('server aplikasi, database dan salinan cadangan disimpan di PT Contoh Hosting, di Indonesia.')
            ->assertSeeText('Email notifikasi tidak dikirim.')
            ->assertSeeText('paling lambat 24 jam sejak kami mengetahuinya')
            ->assertSeeText('Permintaan tentang data Anda: '.$this->sekolah->nama.', 0354-123456, tu@sekolah.test, Jl. Contoh 1.')
            ->assertSee('<h2>Hak Anda</h2>', false)
            ->assertDontSeeText([':sekolah', ':kontak', ':hari_', ':penyedia', ':produk', ':tanggal', ':hosting', ':email_'])
            ->assertDontSee('Pratinjau');

        // Tamu yang sudah login pun bisa membukanya.
        $this->actingAs($this->siswa, 'siswa')->get('/privasi')->assertOk();
    }

    public function test_kalimat_email_dan_hosting_mengikuti_pengaturan(): void
    {
        $this->terbitkan();
        config(['siakad.notifikasi.email' => true, 'siakad.privasi.hosting' => '', 'siakad.log_pengelola_hari' => 30]);

        $this->get('/privasi')->assertOk()
            ->assertSeeText('Email notifikasi dikirim lewat penyedia email yang tertulis di perjanjian dengan sekolah.')
            ->assertSeeText('disimpan di penyedia hosting yang tertulis di perjanjian dengan sekolah, di Indonesia.')
            // Log pengelola paling sedikit setahun.
            ->assertSeeText('mengekspor data: 365 hari.');
    }

    public function test_nama_sekolah_tidak_dibaca_sebagai_html(): void
    {
        $this->terbitkan();
        $this->sekolah->forceFill(['nama' => 'SD <script>alert(1)</script>'])->save();

        $this->get('/privasi')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_terbuka_juga_di_halaman_produk(): void
    {
        $this->terbitkan();
        config([
            'siakad.domain' => 'siakad.test',
            'siakad.sekolah_bawaan' => 'mtsalfajar',
            'siakad.produk.host' => 'siakad.test',
        ]);

        $this->get('http://siakad.test/')->assertOk()->assertSee('Kebijakan privasi');
        $this->get('http://siakad.test/privasi')->assertOk()->assertSee('dipakai sekolah')
            ->assertSeeText('hubungi sekolah masing-masing');

        config(['siakad.privasi.terbit' => false]);
        $this->get('http://siakad.test/privasi')->assertNotFound();
    }

    public function test_pengelola_melihat_pratinjau_sebelum_terbit(): void
    {
        $pengelola = $this->pengelolaBaru();

        $this->actingAs($this->admin, 'user')->get('/pengelola/privasi')->assertRedirect(route('pengelola.login'));
        $this->actingAs($pengelola, 'pengelola')->get('/pengelola/privasi')->assertOk()
            ->assertSee('Pratinjau, belum terbit')
            ->assertSee('Siapa yang bertanggung jawab atas data');
    }
}
