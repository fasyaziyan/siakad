<?php

namespace Tests\Feature;

use App\Models\LogAkses;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\TabunganSiswa;
use App\Services\TabunganSiswa as Layanan;
use App\Support\ModulSekolah;
use Tests\TestCase;

/** Tabungan siswa (modul tabungan): setor, tarik, saldo, bukti, batal. */
class TabunganSiswaTest extends TestCase
{
    private const SISWA_2_ID = '01JSISWA000000000000SITI01';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-02-15 09:00');
    }

    private function nyalakan(): void
    {
        ModulSekolah::simpan($this->sekolah, ['tabungan' => true]);
    }

    private function admin()
    {
        return $this->actingAs($this->admin, 'user');
    }

    private function catat(string $jenis, string $jumlah, string $id = self::SISWA_1, string $tanggal = '2027-02-15')
    {
        return $this->admin()->post('/keuangan/tabungan/siswa/'.$id, ['jenis' => $jenis, 'jumlah' => $jumlah, 'tanggal' => $tanggal]);
    }

    public function test_modul_mati_404_dan_hanya_admin_atau_bendahara(): void
    {
        $this->admin()->get('/keuangan/tabungan')->assertNotFound();
        $this->nyalakan();
        $this->admin()->get('/keuangan/tabungan')->assertOk()->assertSee('VII - A')->assertSee('Simpan bendahara');
        $this->admin()->get('/dashboard')->assertOk()->assertSee('Tabungan')->assertDontSee('Terbitkan Tagihan');
        $this->app['auth']->forgetGuards();

        $this->actingAs($this->wali, 'guru')->get('/keuangan/tabungan')->assertForbidden();
        $this->app['auth']->forgetGuards();
        // Modul keuangan mati: bendahara dipilih dari halaman tabungan.
        $this->admin()->from('/keuangan/tabungan')->post('/keuangan/bendahara', ['bendahara' => [self::GURU_WALI]])
            ->assertRedirect('/keuangan/tabungan');
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get('/keuangan/tabungan')->assertOk()->assertDontSee('Simpan bendahara');
        $this->actingAs($this->wali, 'guru')->get('/keuangan')->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->siswa, 'siswa')->get('/keuangan/tabungan/siswa/'.self::SISWA_1)->assertForbidden();
    }

    public function test_setor_tarik_saldo_dan_nomor_bukti(): void
    {
        $this->nyalakan();
        $this->catat('setor', '50.000')->assertRedirect('/keuangan/tabungan/siswa/'.self::SISWA_1)
            ->assertSessionHas('success', 'Setor Rp 50.000 dicatat dengan bukti TB-2027-00001. Saldo sekarang Rp 50.000.');
        $this->catat('setor', 'Rp 25.000')->assertSessionHas('success', 'Setor Rp 25.000 dicatat dengan bukti TB-2027-00002. Saldo sekarang Rp 75.000.');
        $this->catat('tarik', '80000')->assertSessionHasErrors(['jumlah' => 'Penarikan paling banyak Rp 75.000 (saldo tabungan).']);
        $this->catat('tarik', '30.000')->assertSessionHas('success', 'Tarik Rp 30.000 dicatat dengan bukti TB-2027-00003. Saldo sekarang Rp 45.000.');
        $this->catat('setor', '10000', self::SISWA_2_ID);

        $layanan = app(Layanan::class);
        $this->assertSame(45000, $layanan->saldo(Siswa::findOrFail(self::SISWA_1)));
        $this->assertSame(55000, $layanan->saldoPerKelas()->get(self::KELAS));
        $this->assertSame('Admin Sekolah', TabunganSiswa::firstOrFail()->oleh);

        $this->admin()->get('/keuangan/tabungan')->assertOk()->assertSee('Rp 55.000')->assertViewHas('setorBulanIni', 85000)->assertViewHas('tarikBulanIni', 30000);
        $this->admin()->get('/keuangan/tabungan/kelas/'.self::KELAS)->assertOk()->assertSee('Rp 45.000')->assertSee('Rp 10.000');
        $this->admin()->get('/keuangan/tabungan/siswa/'.self::SISWA_1)->assertOk()->assertSee('TB-2027-00003')->assertSee('Saldo Rp 45.000');
        $this->assertTrue(LogAkses::where('aksi', LogAkses::LIHAT_KEUANGAN)->where('subjek_id', self::SISWA_1)->exists());

        $t = TabunganSiswa::where('nomor', 'TB-2027-00003')->firstOrFail();
        $this->admin()->get('/keuangan/tabungan/'.$t->id.'/bukti')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertSame(45000, $layanan->saldoSampai($t));
        $this->assertSame(50000, $layanan->saldoSampai(TabunganSiswa::where('nomor', 'TB-2027-00001')->firstOrFail()));
        $html = view('tabungan.bukti', ['t' => $t->load('siswa'), 'sekolah' => $this->sekolah, 'saldo' => 45000])->render();
        $this->assertStringContainsString('BUKTI PENARIKAN TABUNGAN', $html);
        $this->assertStringContainsString('Tiga puluh ribu rupiah', $html);
    }

    public function test_validasi_dan_siswa_lulus_hanya_bisa_menarik(): void
    {
        $this->nyalakan();
        $this->admin()->post('/keuangan/tabungan/siswa/'.self::SISWA_1, ['jenis' => 'pinjam', 'jumlah' => '0', 'tanggal' => '2027-02-16'])
            ->assertSessionHasErrors([
                'jenis' => 'Pilih setor atau tarik.',
                'tanggal' => 'Tanggal tidak boleh setelah hari ini.',
            ]);
        $this->catat('setor', '0')->assertSessionHasErrors(['jumlah' => 'Jumlah diisi angka rupiah bulat tanpa sen, 1 sampai 100.000.000.']);
        $this->catat('setor', '20000');

        Siswa::whereKey(self::SISWA_1)->update(['status' => Siswa::LULUS]);
        $this->catat('setor', '5000')->assertSessionHasErrors(['jenis' => 'Siswa yang sudah lulus atau keluar tidak bisa menabung lagi, hanya menarik saldonya.']);
        $this->catat('tarik', '20000')->assertSessionHasNoErrors();
        $this->assertSame(0, app(Layanan::class)->saldo(Siswa::findOrFail(self::SISWA_1)));
    }

    public function test_batal_transaksi(): void
    {
        $this->nyalakan();
        $this->catat('setor', '50000');
        $this->catat('tarik', '40000');
        [$setor, $tarik] = TabunganSiswa::orderBy('id')->get()->all();

        $this->admin()->post('/keuangan/tabungan/'.$setor->id.'/batal', ['alasan' => 'Salah siswa'])
            ->assertSessionHasErrors(['alasan' => 'Setoran TB-2027-00001 sudah terpakai untuk penarikan. Batalkan penarikannya dulu.']);
        $this->admin()->post('/keuangan/tabungan/'.$tarik->id.'/batal', ['alasan' => ''])
            ->assertSessionHasErrors(['alasan' => 'Tulis alasan membatalkan transaksi.']);
        $this->admin()->post('/keuangan/tabungan/'.$tarik->id.'/batal', ['alasan' => 'Batal ambil'])
            ->assertSessionHas('success', 'Transaksi TB-2027-00002 dibatalkan.');
        $this->admin()->post('/keuangan/tabungan/'.$setor->id.'/batal', ['alasan' => 'Salah siswa'])->assertSessionHasNoErrors();
        $this->admin()->post('/keuangan/tabungan/'.$setor->id.'/batal', ['alasan' => 'Lagi'])
            ->assertSessionHasErrors(['alasan' => 'Transaksi TB-2027-00001 sudah dibatalkan.']);

        $this->assertSame(0, app(Layanan::class)->saldo(Siswa::findOrFail(self::SISWA_1)));
        $this->assertSame('Admin Sekolah', $setor->fresh()->dibatalkan_oleh);
        $this->catat('setor', '1000')->assertSessionHas('success', 'Setor Rp 1.000 dicatat dengan bukti TB-2027-00003. Saldo sekarang Rp 1.000.');
    }

    public function test_siswa_dan_orang_tua_melihat_tabungannya_sendiri(): void
    {
        $this->nyalakan();
        $this->catat('setor', '50000');
        $this->catat('tarik', '10000');
        $this->catat('setor', '7000', self::SISWA_2_ID);
        [$setor, $tarik, $milikSiti] = TabunganSiswa::orderBy('id')->get()->all();
        $this->admin()->post('/keuangan/tabungan/'.$tarik->id.'/batal', ['alasan' => 'Salah']);
        $this->app['auth']->forgetGuards();

        $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk()->assertSee('Tabungan');
        $this->actingAs($this->siswa, 'siswa')->get('/tabungan-saya')->assertOk()
            ->assertSee('Saldo Rp 50.000')->assertSee($setor->nomor)->assertDontSee($tarik->nomor)->assertDontSee($milikSiti->nomor);
        $this->actingAs($this->siswa, 'siswa')->get('/tabungan-saya/bukti/'.$setor->id)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->siswa, 'siswa')->get('/tabungan-saya/bukti/'.$tarik->id)->assertNotFound();
        $this->actingAs($this->siswa, 'siswa')->get('/tabungan-saya/bukti/'.$milikSiti->id)->assertNotFound();
        $this->app['auth']->forgetGuards();

        ModulSekolah::simpan($this->sekolah, ['ortu' => true]);
        $ortu = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => '081200000001', 'password' => bcrypt(self::PASSWORD), 'aktif' => true]);
        $ortu->harus_ganti_password = false;
        $ortu->save();
        $ortu->anak()->sync([self::SISWA_1]);
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertOk()->assertSee('Saldo Rp 50.000')->assertDontSee('Tagihan sekolah');
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/tabungan/'.$setor->id)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/tabungan/'.$milikSiti->id)->assertNotFound();

        ModulSekolah::simpan($this->sekolah, ['tabungan' => false]);
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertOk()->assertDontSee('Saldo Rp 50.000');
    }

    public function test_baca_saja_tidak_bisa_mencatat(): void
    {
        $this->nyalakan();
        $this->sekolah->forceFill(['langganan_sampai' => '2027-01-01'])->save();
        $this->catat('setor', '50000')->assertSessionHasErrors('baca_saja');
        $this->assertSame(0, TabunganSiswa::count());
    }

    /** Setoran "50.000,00" dulu tercatat 5.000.000. */
    public function test_jumlah_dengan_sen(): void
    {
        $this->nyalakan();
        $this->catat('setor', '50.000,00')->assertSessionHasNoErrors();
        $this->assertSame(50000, app(\App\Services\TabunganSiswa::class)->saldo(Siswa::findOrFail(self::SISWA_1)));
        $this->catat('setor', '50.000,50')->assertSessionHasErrors(['jumlah' => 'Jumlah diisi angka rupiah bulat tanpa sen, 1 sampai 100.000.000.']);
    }
}
