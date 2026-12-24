<?php

namespace Tests\Feature;

use App\Models\LogPengelola;
use App\Support\ModulSekolah;
use App\Support\Paket;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/** Paket langganan membatasi modul yang bisa dipakai sekolah. */
class PaketTest extends TestCase
{
    use SeedsSekolahLain;

    private const PENGELOLA = 'http://admin.siakad.test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();
        config(['siakad.host_pengelola' => 'admin.siakad.test']);
    }

    private function semuaModul(): array
    {
        return array_fill_keys(array_keys(ModulSekolah::MODUL), true);
    }

    private function paket(?string $paket): void
    {
        $this->sekolah->forceFill(['paket' => $paket])->save();
    }

    public function test_tanpa_paket_atau_teks_lama_semua_modul_boleh(): void
    {
        ModulSekolah::simpan($this->sekolah, $this->semuaModul());

        foreach ([null, 'Dasar, s.d. 300 siswa', Paket::LENGKAP] as $paket) {
            $this->paket($paket);
            $this->assertSame($this->semuaModul(), ModulSekolah::untuk($this->sekolah->fresh())->toArray());
        }
    }

    public function test_paket_rapor_mematikan_modul_lain_dan_kembali_saat_naik(): void
    {
        ModulSekolah::simpan($this->sekolah, $this->semuaModul());
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/keuangan')->assertOk();

        $this->paket(Paket::RAPOR);
        $nyala = array_keys(array_filter(ModulSekolah::untuk($this->sekolah->fresh())->toArray()));
        $this->assertSame(['pengumuman'], $nyala);
        $this->get(self::HOST_A.'/keuangan')->assertNotFound();

        $this->paket(Paket::LENGKAP);
        $this->get(self::HOST_A.'/keuangan')->assertOk();
    }

    public function test_admin_tidak_bisa_menyalakan_modul_di_luar_paket(): void
    {
        ModulSekolah::simpan($this->sekolah, ['tabungan' => true]);
        $this->paket(Paket::RAPOR);

        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/pengaturan-modul')
            ->assertOk()->assertSee('Tidak termasuk paket Rapor');
        $this->post(self::HOST_A.'/pengaturan-modul', ['modul' => ['pengumuman' => '1', 'keuangan' => '1']])
            ->assertRedirect();

        $sekolah = $this->sekolah->fresh();
        $this->assertTrue(ModulSekolah::nyala('pengumuman', $sekolah));
        $this->assertFalse(ModulSekolah::nyala('keuangan', $sekolah));

        // Pilihan lama di luar paket tidak hilang, dan permintaan tadi tidak tersimpan.
        $this->paket(Paket::LENGKAP);
        $sekolah = $this->sekolah->fresh();
        $this->assertTrue(ModulSekolah::nyala('tabungan', $sekolah));
        $this->assertFalse(ModulSekolah::nyala('keuangan', $sekolah));
    }

    public function test_pengelola_memilih_paket_dari_daftar(): void
    {
        $this->paket('Dasar');
        $url = self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolah->id;
        $this->actingAs($this->pengelolaBaru(), 'pengelola')->get($url)->assertOk()->assertSee('Dasar (lama, semua modul)');

        // Teks lama yang tidak diubah tetap diterima; teks baru ditolak.
        $this->put($url.'/langganan', ['paket' => 'Dasar'])->assertSessionHasNoErrors();
        $this->put($url.'/langganan', ['paket' => 'Emas'])->assertSessionHasErrors('paket');
        $this->assertSame('Dasar', $this->sekolah->fresh()->paket);

        $this->put($url.'/langganan', ['paket' => Paket::RAPOR])->assertSessionHasNoErrors();
        $this->assertSame(Paket::RAPOR, $this->sekolah->fresh()->paket);
        $this->assertStringContainsString('Paket: Rapor', LogPengelola::where('aksi', LogPengelola::UBAH_LANGGANAN)->latest('id')->first()->keterangan);

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/langganan')->assertOk()->assertSee('Rapor');
    }
}
