<?php

namespace Tests\Feature;

use App\Models\LogPengelola;
use App\Models\Pengelola;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Support\Langganan;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Langganan dan tagihan manual: status langganan, mode baca saja setelah
 * tenggang, tagihan dari pengelola dan halaman Langganan untuk admin sekolah.
 */
class LanggananTest extends TestCase
{
    use SeedsSekolahLain;

    private const PENGELOLA = 'http://admin.siakad.test';

    private Pengelola $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();
        config(['siakad.host_pengelola' => 'admin.siakad.test']);
        $this->pengelola = Pengelola::create([
            'nama' => 'Ziyan',
            'email' => 'pengelola@siakad.test',
            'password' => Hash::make('rahasia-pengelola'),
        ]);
    }

    private function sampai(?string $tanggal): void
    {
        $this->sekolah->forceFill(['langganan_sampai' => $tanggal])->save();
    }

    public function test_status_langganan_dari_tanggal(): void
    {
        $this->travelTo('2027-03-01 10:00');

        $this->assertSame(Langganan::TANPA_BATAS, Langganan::untuk($this->sekolah)->status);

        $this->sampai('2027-06-30');
        $this->assertSame(Langganan::AKTIF, Langganan::untuk($this->sekolah->fresh())->status);

        $this->sampai('2027-03-31');
        $l = Langganan::untuk($this->sekolah->fresh());
        $this->assertSame(Langganan::SEGERA_HABIS, $l->status);
        $this->assertSame(30, $l->sisaHari());

        $this->sampai('2027-03-01');
        $this->assertSame(Langganan::SEGERA_HABIS, Langganan::untuk($this->sekolah->fresh())->status);

        $this->sampai('2027-02-28');
        $l = Langganan::untuk($this->sekolah->fresh());
        $this->assertSame(Langganan::TENGGANG, $l->status);
        $this->assertSame('2027-03-14', $l->tenggangSampai->toDateString());

        $this->sampai('2027-02-15');
        $this->assertSame(Langganan::TENGGANG, Langganan::untuk($this->sekolah->fresh())->status);

        $this->sampai('2027-02-14');
        $this->assertTrue(Langganan::untuk($this->sekolah->fresh())->bacaSaja());
    }

    public function test_baca_saja_semua_bisa_melihat_tapi_tidak_bisa_mengubah(): void
    {
        $this->sampai(today()->subDays(20)->toDateString());

        // Semua peran masih bisa membuka halaman dan mencetak, dengan spanduk baca saja.
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/dashboard')
            ->assertOk()->assertSee('Mode baca saja')->assertSee('Lihat cara memperpanjang');
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/siswa/edit/'.self::SISWA_1)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/wali/cetak/'.self::SISWA_1)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->siswa, 'siswa')->get(self::HOST_A.'/dashboard2')
            ->assertOk()->assertSee('Mode baca saja')->assertSee('Hubungi admin sekolah');

        // Menyimpan ditolak, datanya tidak berubah.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin, 'user')->from(self::HOST_A.'/siswa/edit/'.self::SISWA_1)
            ->post(self::HOST_A.'/siswa/delete/'.self::SISWA_1)
            ->assertRedirect(self::HOST_A.'/siswa/edit/'.self::SISWA_1)
            ->assertSessionHasErrors('baca_saja');
        $this->assertNotNull(Siswa::find(self::SISWA_1));

        $this->actingAs($this->admin, 'user')->postJson(self::HOST_A.'/siswa/delete/'.self::SISWA_1)
            ->assertForbidden()->assertJsonFragment(['message' => \App\Http\Middleware\BacaSaja::PESAN]);

        // Ganti password dan logout tetap jalan.
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/ganti-password', [
            'password_lama' => self::PASSWORD, 'password' => 'password-baru-123', 'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/logout')->assertRedirect();

        // Sekolah lain tidak terpengaruh.
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/dashboard')->assertOk()->assertDontSee('Mode baca saja');
    }

    public function test_tenggang_dan_segera_habis_hanya_peringatan_untuk_admin(): void
    {
        $this->sampai(today()->subDays(3)->toDateString());
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/dashboard')->assertOk()->assertSee('siakad jadi baca saja kalau belum diperpanjang');
        // Masa tenggang: menyimpan masih jalan.
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/pengaturan-modul', ['modul' => ['pengumuman' => '1']])
            ->assertSessionDoesntHaveErrors('baca_saja');
        $this->assertTrue(\App\Support\ModulSekolah::nyala('pengumuman', $this->sekolah->fresh()));
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->siswa, 'siswa')->get(self::HOST_A.'/dashboard2')->assertOk()->assertDontSee('baca saja');

        $this->sampai(today()->addDays(10)->toDateString());
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/dashboard')->assertOk()->assertSee('10 hari lagi');
    }

    public function test_pengelola_membuat_tagihan_lalu_lunas_memperpanjang_langganan(): void
    {
        $url = self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id;
        $this->travelTo('2027-01-10 09:00');

        $this->actingAs($this->pengelola, 'pengelola')->put($url.'/langganan', ['paket' => 'Dasar', 'langganan_sampai' => '2027-01-31'])
            ->assertRedirect();
        $this->assertSame('2027-01-31', $this->sekolahB->fresh()->langganan_sampai->toDateString());

        $this->actingAs($this->pengelola, 'pengelola')->post($url.'/tagihan', [
            'keterangan' => 'Langganan siakad 1 tahun',
            'nominal' => 1500000,
            'periode_mulai' => '2027-02-01',
            'periode_sampai' => '2028-01-31',
            'jatuh_tempo' => '2027-01-31',
        ])->assertRedirect()->assertSessionHas('success', 'Tagihan INV-2027-0001 dibuat.');

        $tagihan = Tagihan::where('nomor', 'INV-2027-0001')->sole();
        $this->assertSame('SMP Negeri 1 Contoh', $tagihan->nama_sekolah);
        $this->assertSame(Tagihan::BELUM, $tagihan->status);

        $this->actingAs($this->pengelola, 'pengelola')->get($url)->assertOk()->assertSee('INV-2027-0001')->assertSee('Rp 1.500.000');
        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola/tagihan')->assertOk()->assertSee('INV-2027-0001');
        $this->actingAs($this->pengelola, 'pengelola')->get(self::PENGELOLA.'/pengelola/tagihan/'.$tagihan->id.'/cetak')
            ->assertOk()->assertSee('SMP Negeri 1 Contoh')->assertSee('Rp 1.500.000');

        $this->actingAs($this->pengelola, 'pengelola')->post(self::PENGELOLA.'/pengelola/tagihan/'.$tagihan->id.'/lunas', [
            'dibayar_pada' => '2027-01-10',
            'cara_bayar' => 'Transfer BCA',
            'perpanjang' => '1',
        ])->assertRedirect();

        $tagihan->refresh();
        $this->assertSame(Tagihan::LUNAS, $tagihan->status);
        $this->assertSame('2028-01-31', $this->sekolahB->fresh()->langganan_sampai->toDateString());
        $this->assertSame(LogPengelola::TAGIHAN_LUNAS, LogPengelola::latest('id')->value('aksi'));

        // Tagihan kedua bernomor urut, dan yang sudah lunas tidak bisa dibatalkan.
        $this->actingAs($this->pengelola, 'pengelola')->post($url.'/tagihan', ['keterangan' => 'Tambahan', 'nominal' => 100000])
            ->assertSessionHas('success', 'Tagihan INV-2027-0002 dibuat.');
        $this->actingAs($this->pengelola, 'pengelola')->post(self::PENGELOLA.'/pengelola/tagihan/'.$tagihan->id.'/batal')->assertStatus(422);
    }

    public function test_lunas_tidak_memendekkan_langganan(): void
    {
        $this->sekolahB->forceFill(['langganan_sampai' => '2030-12-31'])->save();
        $tagihan = new Tagihan(['sekolah_id' => $this->sekolahB->id, 'nama_sekolah' => 'SMP', 'keterangan' => 'x', 'nominal' => 1, 'periode_mulai' => '2027-01-01', 'periode_sampai' => '2027-12-31']);
        $tagihan->nomor = 'INV-2027-0009';
        $tagihan->save();

        $this->actingAs($this->pengelola, 'pengelola')->post(self::PENGELOLA.'/pengelola/tagihan/'.$tagihan->id.'/lunas', [
            'dibayar_pada' => today()->toDateString(), 'cara_bayar' => 'QRIS', 'perpanjang' => '1',
        ])->assertRedirect();

        $this->assertSame('2030-12-31', $this->sekolahB->fresh()->langganan_sampai->toDateString());
    }

    public function test_admin_sekolah_melihat_langganan_dan_tagihan_sekolahnya_saja(): void
    {
        config(['siakad.penagih' => ['nama' => 'Fasya Tech', 'alamat' => 'Kediri', 'kontak' => '0812-0000-0000', 'rekening' => "Bank Contoh 123\na.n. Fasya Tech"]]);
        $this->sampai('2027-12-31');
        foreach ([[$this->sekolah, 'INV-2027-0001', 'Langganan MTs'], [$this->sekolahB, 'INV-2027-0002', 'Langganan SMP']] as [$s, $nomor, $ket]) {
            $t = new Tagihan(['sekolah_id' => $s->id, 'nama_sekolah' => $s->nama, 'keterangan' => $ket, 'nominal' => 750000]);
            $t->nomor = $nomor;
            $t->save();
        }
        $tagihanB = Tagihan::where('nomor', 'INV-2027-0002')->value('id');

        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/langganan')
            ->assertOk()->assertSee('INV-2027-0001')->assertSee('Rp 750.000')->assertSee('Bank Contoh 123')
            ->assertDontSee('INV-2027-0002')->assertDontSee('Langganan SMP');
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/langganan/tagihan/'.Tagihan::where('nomor', 'INV-2027-0001')->value('id').'/cetak')
            ->assertOk()->assertSee('Fasya Tech');
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/langganan/tagihan/'.$tagihanB.'/cetak')->assertNotFound();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/langganan')->assertForbidden();
    }

    public function test_hapus_data_sekolah_menyimpan_tagihannya(): void
    {
        $t = new Tagihan(['sekolah_id' => $this->sekolahB->id, 'nama_sekolah' => 'SMP Negeri 1 Contoh', 'keterangan' => 'x', 'nominal' => 1]);
        $t->nomor = 'INV-2027-0001';
        $t->save();
        $this->sekolahB->forceFill(['aktif' => false])->save();

        $this->actingAs($this->pengelola, 'pengelola')
            ->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/hapus-data', ['konfirmasi' => 'smpn1'])
            ->assertRedirect();

        $t->refresh();
        $this->assertNull($t->sekolah_id);
        $this->assertSame('SMP Negeri 1 Contoh', $t->nama_sekolah);
    }
}
