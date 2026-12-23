<?php

namespace Tests\Feature;

use App\Models\JenisTagihan;
use App\Models\LogAkses;
use App\Models\OrangTua;
use App\Models\PembayaranSiswa;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Support\ModulSekolah;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Keuangan siswa (modul keuangan): tagihan, pembayaran, kuitansi, tunggakan. */
class KeuanganSiswaTest extends TestCase
{
    private const SISWA_2_ID = '01JSISWA000000000000SITI01';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-02-15 09:00');
    }

    private function nyalakan(): void
    {
        ModulSekolah::simpan($this->sekolah, ['keuangan' => true]);
    }

    private function spp(int $nominal = 150000): JenisTagihan
    {
        return JenisTagihan::create(['nama' => 'SPP', 'periode' => 'bulanan', 'nominal' => $nominal]);
    }

    private function admin()
    {
        return $this->actingAs($this->admin, 'user');
    }

    /** Terbitkan SPP Januari sampai Maret 2027 untuk kelas VII A. */
    private function terbitkanSpp(JenisTagihan $spp): void
    {
        $this->admin()->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $spp->id, 'nominal' => '150.000', 'sasaran' => 'kelas', 'kelas' => [self::KELAS],
            'bulan_mulai' => '2027-01', 'bulan_sampai' => '2027-03', 'jatuh_tempo_hari' => '10',
        ])->assertRedirect('/keuangan')->assertSessionHasNoErrors();
    }

    private function tagihan(string $nama, string $idSiswa = self::SISWA_1): TagihanSiswa
    {
        return TagihanSiswa::where('id_siswa', $idSiswa)->where('nama', $nama)->firstOrFail();
    }

    public function test_modul_mati_halamannya_404_dan_menu_tidak_ada(): void
    {
        $this->admin()->get('/keuangan')->assertNotFound();
        $this->admin()->get('/keuangan/jenis')->assertNotFound();
        $this->admin()->get('/dashboard')->assertOk()->assertDontSee('Terbitkan Tagihan');

        $this->nyalakan();
        $this->admin()->get('/dashboard')->assertOk()->assertSee('Terbitkan Tagihan')->assertSee('Penerimaan');
        $this->admin()->get('/keuangan')->assertOk()->assertSee('Mulai dengan membuat jenis tagihan');
    }

    public function test_hanya_admin_yang_membuka_keuangan(): void
    {
        $this->nyalakan();
        $this->actingAs($this->wali, 'guru')->get('/keuangan')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->siswa, 'siswa')->get('/keuangan/siswa/'.self::SISWA_1)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->get('/keuangan')->assertRedirect('/login');
    }

    public function test_jenis_tagihan_ditambah_diubah_dan_dinonaktifkan(): void
    {
        $this->nyalakan();
        $this->admin()->post('/keuangan/jenis', ['nama' => ' SPP ', 'periode' => 'bulanan', 'nominal' => 'Rp 150.000'])
            ->assertRedirect('/keuangan/jenis')->assertSessionHas('success', 'Jenis tagihan "SPP" disimpan.');
        $spp = JenisTagihan::firstOrFail();
        $this->assertSame(150000, $spp->nominal);

        $this->admin()->post('/keuangan/jenis', ['nama' => 'SPP', 'periode' => 'sekali', 'nominal' => 'abc'])
            ->assertSessionHasErrors(['nama' => 'Jenis tagihan dengan nama itu sudah ada.']);
        $this->admin()->post('/keuangan/jenis', ['nama' => 'Seragam', 'periode' => 'tahunan', 'nominal' => ''])
            ->assertSessionHasErrors(['periode' => 'Periode tagihan tidak dikenal.']);
        $this->admin()->post('/keuangan/jenis', ['nama' => 'Seragam', 'periode' => 'sekali', 'nominal' => 'abc'])
            ->assertSessionHasErrors(['nominal' => 'Nominal diisi angka rupiah bulat tanpa sen, paling banyak 100.000.000.']);

        $this->admin()->get('/keuangan/jenis')->assertOk()->assertSee('SPP')->assertSee('Rp 150.000');
        $this->admin()->get('/keuangan/jenis/edit/'.$spp->id)->assertOk()->assertSee('Nominal bawaan');
        $this->admin()->post('/keuangan/jenis/update/'.$spp->id, ['nama' => 'SPP', 'periode' => 'bulanan', 'nominal' => '175000'])
            ->assertRedirect('/keuangan/jenis');
        $this->assertSame(175000, $spp->fresh()->nominal);

        // Periode tidak bisa diubah setelah ada tagihan.
        $this->terbitkanSpp($spp->fresh());
        $this->admin()->post('/keuangan/jenis/update/'.$spp->id, ['nama' => 'SPP', 'periode' => 'sekali', 'nominal' => '175000'])
            ->assertSessionHasErrors(['periode' => 'Periode tidak bisa diubah karena tagihan jenis ini sudah pernah diterbitkan.']);

        $this->admin()->post('/keuangan/jenis/aktif/'.$spp->id)->assertRedirect('/keuangan/jenis');
        $this->assertFalse($spp->fresh()->aktif);
        $this->admin()->get('/keuangan/terbitkan')->assertOk()->assertSee('Belum ada jenis tagihan yang aktif');
    }

    public function test_terbitkan_spp_per_bulan_tanpa_tagihan_ganda(): void
    {
        $this->nyalakan();
        $spp = $this->spp();
        $this->admin()->get('/keuangan/terbitkan')->assertOk()->assertSee('SPP (Bulanan)');

        $this->admin()->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $spp->id, 'nominal' => '150.000', 'sasaran' => 'kelas', 'kelas' => [self::KELAS],
            'bulan_mulai' => '2027-01', 'bulan_sampai' => '2027-03', 'jatuh_tempo_hari' => '31',
        ])->assertRedirect('/keuangan')->assertSessionHas('success', '6 tagihan diterbitkan untuk 2 siswa.');

        $this->assertSame(['SPP Januari 2027', 'SPP Februari 2027', 'SPP Maret 2027'],
            TagihanSiswa::where('id_siswa', self::SISWA_1)->urut()->pluck('nama')->all());
        $feb = $this->tagihan('SPP Februari 2027');
        $this->assertSame('2027-02-28', $feb->jatuh_tempo->toDateString());
        $this->assertSame('2027-02-01', $feb->bulan->toDateString());
        $this->assertSame(self::KELAS, $feb->id_kelas);
        $this->assertSame(150000, $feb->nominal);
        $this->assertSame('Admin Sekolah', $feb->oleh);

        // Terbit ulang Maret sampai April: Maret dilewati, April dibuat.
        $this->admin()->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $spp->id, 'nominal' => '150000', 'sasaran' => 'semua',
            'bulan_mulai' => '2027-03', 'bulan_sampai' => '2027-04',
        ])->assertSessionHas('success', '2 tagihan diterbitkan untuk 2 siswa. 2 dilewati karena siswanya sudah punya tagihan yang sama.');
        $this->assertSame(8, TagihanSiswa::count());
        $this->assertNull($this->tagihan('SPP April 2027')->jatuh_tempo);
    }

    public function test_terbitkan_tagihan_sekali_untuk_siswa_tertentu_dan_siswa_lulus_dilewati(): void
    {
        $this->nyalakan();
        $seragam = JenisTagihan::create(['nama' => 'Seragam', 'periode' => 'sekali', 'nominal' => 0]);
        Siswa::whereKey(self::SISWA_2_ID)->update(['status' => Siswa::LULUS]);

        $this->admin()->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $seragam->id, 'nominal' => '350.000', 'sasaran' => 'siswa', 'siswa' => [self::SISWA_1, self::SISWA_2_ID],
            'nama' => 'Seragam batik', 'jatuh_tempo' => '2027-03-01',
        ])->assertSessionHas('success', '1 tagihan diterbitkan untuk 1 siswa.');
        $t = $this->tagihan('Seragam batik');
        $this->assertSame(350000, $t->nominal);
        $this->assertSame('2027-03-01', $t->jatuh_tempo->toDateString());
        $this->assertNull($t->bulan);

        $this->admin()->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $seragam->id, 'nominal' => '350.000', 'sasaran' => 'siswa', 'siswa' => [self::SISWA_2_ID],
        ])->assertSessionHasErrors(['sasaran' => 'Tidak ada siswa aktif yang dituju.']);
    }

    public function test_validasi_penerbitan(): void
    {
        $this->nyalakan();
        $spp = $this->spp();
        $this->admin()->post('/keuangan/terbitkan', ['jenis_tagihan_id' => 999, 'nominal' => '', 'sasaran' => 'kelas'])
            ->assertSessionHasErrors([
                'jenis_tagihan_id' => 'Jenis tagihan tidak dikenal atau sudah nonaktif.',
                'nominal' => 'Nominal wajib diisi.',
                'kelas' => 'Pilih minimal satu kelas.',
            ]);
        $this->admin()->post('/keuangan/terbitkan', ['jenis_tagihan_id' => $spp->id, 'nominal' => '0', 'sasaran' => 'semua', 'bulan_mulai' => '2027-01'])
            ->assertSessionHasErrors(['nominal' => 'Nominal diisi angka rupiah bulat tanpa sen, 1 sampai 100.000.000.']);
        $this->admin()->post('/keuangan/terbitkan', ['jenis_tagihan_id' => $spp->id, 'nominal' => '1000', 'sasaran' => 'semua', 'bulan_mulai' => '2027-05', 'bulan_sampai' => '2027-01'])
            ->assertSessionHasErrors(['bulan_sampai' => 'Bulan sampai tidak boleh sebelum bulan mulai.']);
        $this->admin()->post('/keuangan/terbitkan', ['jenis_tagihan_id' => $spp->id, 'nominal' => '1000', 'sasaran' => 'semua', 'bulan_mulai' => '2027-01', 'bulan_sampai' => '2028-01'])
            ->assertSessionHasErrors(['bulan_sampai' => 'Paling banyak 12 bulan sekali terbit.']);
        $this->admin()->post('/keuangan/terbitkan', ['jenis_tagihan_id' => $spp->id, 'nominal' => '1000', 'sasaran' => 'semua'])
            ->assertSessionHasErrors(['bulan_mulai' => 'Pilih bulan tagihan.']);
        $this->assertSame(0, TagihanSiswa::count());
    }

    public function test_bayar_beberapa_tagihan_sekaligus_dan_dicicil_dengan_nomor_kuitansi_urut(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $feb = $this->tagihan('SPP Februari 2027');

        $this->admin()->get('/keuangan/siswa/'.self::SISWA_1)->assertOk()
            ->assertSee('SPP Januari 2027')->assertSee('Sisa Rp 450.000')->assertSee('Lewat jatuh tempo');

        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', [
            'jumlah' => [$jan->id => '150.000', $feb->id => '50000'],
            'tanggal' => '2027-02-15', 'cara' => 'tunai', 'catatan' => 'Dibayar ibu',
        ])->assertRedirect('/keuangan/siswa/'.self::SISWA_1)
            ->assertSessionHas('success', 'Pembayaran Rp 200.000 dicatat dengan kuitansi KW-2027-00001.');

        $p = PembayaranSiswa::firstOrFail();
        $this->assertSame(200000, $p->total);
        $this->assertSame('Admin Sekolah', $p->oleh);
        $this->assertSame([150000, 50000], $p->rincian()->orderBy('id')->pluck('jumlah')->all());
        $this->assertSame(TagihanSiswa::LUNAS, $jan->fresh()->status());
        $this->assertSame(TagihanSiswa::SEBAGIAN, $feb->fresh()->status());
        $this->assertSame(100000, $feb->fresh()->sisa());

        // Cicilan kedua, tanggal lain di tahun yang sama: nomor berikutnya.
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', [
            'jumlah' => [$feb->id => '100.000'], 'tanggal' => '2027-02-15', 'cara' => 'transfer',
        ])->assertSessionHas('success', 'Pembayaran Rp 100.000 dicatat dengan kuitansi KW-2027-00002.');
        $this->assertSame(TagihanSiswa::LUNAS, $feb->fresh()->status());

        $this->admin()->get('/keuangan/siswa/'.self::SISWA_1)->assertOk()
            ->assertSee('KW-2027-00001')->assertSee('KW-2027-00002')->assertSee('Cetak kuitansi')->assertSee('Dibayar ibu');
    }

    public function test_pembayaran_tidak_boleh_lebih_dari_sisa_atau_tanggal_besok(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $milikSiti = $this->tagihan('SPP Januari 2027', self::SISWA_2_ID);

        $url = '/keuangan/siswa/'.self::SISWA_1.'/bayar';
        $this->admin()->post($url, ['jumlah' => [$jan->id => '150.001'], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHasErrors(['jumlah.'.$jan->id => 'Pembayaran SPP Januari 2027 paling banyak Rp 150.000 (sisa tagihannya).']);
        $this->admin()->post($url, ['jumlah' => [$milikSiti->id => '1000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHasErrors(['jumlah.'.$milikSiti->id => 'Tagihan tidak dikenal atau sudah dibatalkan.']);
        $this->admin()->post($url, ['jumlah' => [$jan->id => 'seratus'], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHasErrors(['jumlah.'.$jan->id => 'Jumlah "seratus" bukan angka rupiah bulat. Tulis seperti 150.000, tanpa sen.']);
        $this->admin()->post($url, ['jumlah' => [$jan->id => ''], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHasErrors(['jumlah' => 'Isi jumlah yang dibayar untuk minimal satu tagihan.']);
        $this->admin()->post($url, ['jumlah' => [$jan->id => '1000'], 'tanggal' => '2027-02-16', 'cara' => 'cek'])
            ->assertSessionHasErrors([
                'tanggal' => 'Tanggal bayar tidak boleh setelah hari ini.',
                'cara' => 'Cara bayar tidak dikenal.',
            ]);
        $this->assertSame(0, PembayaranSiswa::count());
        $this->assertSame(0, $jan->fresh()->dibayar);
    }

    public function test_batalkan_pembayaran_mengembalikan_sisa_dan_nomor_tidak_dipakai_lagi(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '150000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai']);
        $p = PembayaranSiswa::firstOrFail();

        $this->admin()->post('/keuangan/pembayaran/'.$p->id.'/batal', ['alasan' => ''])
            ->assertSessionHasErrors(['alasan' => 'Tulis alasan membatalkan pembayaran.']);
        $this->admin()->post('/keuangan/pembayaran/'.$p->id.'/batal', ['alasan' => 'Salah siswa'])
            ->assertSessionHas('success', 'Pembayaran KW-2027-00001 dibatalkan. Sisa tagihannya kembali seperti sebelum dibayar.');

        $p->refresh();
        $this->assertTrue($p->batal());
        $this->assertSame('Admin Sekolah', $p->dibatalkan_oleh);
        $this->assertSame(0, $jan->fresh()->dibayar);
        $this->assertSame(TagihanSiswa::BELUM, $jan->fresh()->status());
        $this->admin()->post('/keuangan/pembayaran/'.$p->id.'/batal', ['alasan' => 'Lagi'])
            ->assertSessionHasErrors(['alasan' => 'Pembayaran KW-2027-00001 sudah dibatalkan.']);

        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '150000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHas('success', 'Pembayaran Rp 150.000 dicatat dengan kuitansi KW-2027-00002.');

        // Laporan penerimaan tidak menjumlah yang dibatalkan.
        $this->admin()->get('/keuangan/pembayaran?dari=2027-02-01&sampai=2027-02-28')->assertOk()
            ->assertSee('KW-2027-00001')->assertSee('Dibatalkan')->assertSee('KW-2027-00002')
            ->assertViewHas('total', 150000);
    }

    public function test_potongan_dan_batal_tagihan(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $feb = $this->tagihan('SPP Februari 2027');

        $this->admin()->post('/keuangan/tagihan/'.$jan->id.'/potongan', ['potongan' => '50.000', 'keterangan_potongan' => 'Beasiswa yatim'])
            ->assertSessionHas('success', 'Potongan SPP Januari 2027 jadi Rp 50.000.');
        $jan->refresh();
        $this->assertSame(100000, $jan->harusDibayar());
        $this->assertSame('Beasiswa yatim', $jan->keterangan_potongan);

        $this->admin()->post('/keuangan/tagihan/'.$jan->id.'/potongan', ['potongan' => '200.000'])
            ->assertSessionHasErrors(['potongan' => 'Potongan tidak boleh lebih dari nominal tagihan (Rp 150.000).']);

        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '80000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai']);
        $this->admin()->post('/keuangan/tagihan/'.$jan->id.'/potongan', ['potongan' => '100.000'])
            ->assertSessionHasErrors(['potongan' => 'Potongan paling banyak Rp 70.000, karena sudah dibayar Rp 80.000.']);
        $this->admin()->post('/keuangan/tagihan/'.$jan->id.'/potongan', ['potongan' => '70.000', 'keterangan_potongan' => 'Beasiswa'])
            ->assertSessionHasNoErrors();
        $this->assertSame(TagihanSiswa::LUNAS, $jan->fresh()->status());

        // Tagihan yang sudah dibayar tidak bisa dibatalkan; yang belum bisa.
        $this->admin()->post('/keuangan/tagihan/'.$jan->id.'/batal', ['alasan' => 'Salah'])
            ->assertSessionHasErrors(['alasan' => 'SPP Januari 2027 sudah ada pembayarannya. Batalkan pembayarannya dulu, atau beri potongan.']);
        $this->admin()->post('/keuangan/tagihan/'.$feb->id.'/batal', ['alasan' => 'Libur sebulan'])
            ->assertSessionHas('success', 'SPP Februari 2027 dibatalkan.');
        $feb->refresh();
        $this->assertSame(TagihanSiswa::BATAL, $feb->status());
        $this->assertSame(0, $feb->sisa());

        // Tagihan yang dibatalkan tidak dihitung lagi dan boleh diterbitkan ulang.
        $this->terbitkanSpp(JenisTagihan::firstOrFail());
        $this->assertSame(2, TagihanSiswa::where('id_siswa', self::SISWA_1)->where('nama', 'SPP Februari 2027')->count());
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$feb->id => '1000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHasErrors(['jumlah.'.$feb->id => 'Tagihan tidak dikenal atau sudah dibatalkan.']);
    }

    public function test_tunggakan_per_kelas_per_siswa_dan_alumni(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '150000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai']);

        // 15 Februari: Januari (10-01) dan Februari (10-02) lewat jatuh tempo, Maret belum.
        $index = $this->admin()->get('/keuangan')->assertOk()->assertSee('VII - A');
        $rekap = $index->viewData('rekap')->get(self::KELAS);
        $this->assertEquals([900000, 150000, 750000, 450000, 2], [(int) $rekap->ditagih, (int) $rekap->dibayar, (int) $rekap->sisa, (int) $rekap->lewat, (int) $rekap->menunggak]);
        $index->assertSee(Rupiah::format(750000))->assertSee(Rupiah::format(150000));

        $kelas = $this->admin()->get('/keuangan/kelas/'.self::KELAS)->assertOk();
        $this->assertSame(300000, (int) $kelas->viewData('rekap')->get(self::SISWA_1)->sisa);
        $this->assertSame(450000, (int) $kelas->viewData('rekap')->get(self::SISWA_2_ID)->sisa);

        // Siti lulus: tunggakannya pindah ke baris alumni, tetap bisa dicari dan dibayar.
        Siswa::whereKey(self::SISWA_2_ID)->update(['status' => Siswa::LULUS]);
        $index = $this->admin()->get('/keuangan?cari=Siti')->assertOk()->assertSee('Siswa lulus atau keluar')->assertSee('Lulus');
        $this->assertSame(450000, (int) $index->viewData('alumni')->sisa);
        $this->assertSame(300000, (int) $index->viewData('rekap')->get(self::KELAS)->sisa);
        $this->assertSame(750000, $index->viewData('total')->sisa);
        $this->assertSame(150000, $index->viewData('total')->bulanIni);
    }

    public function test_kuitansi_pdf_dan_log_akses(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '150000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai']);
        $p = PembayaranSiswa::firstOrFail();

        $this->admin()->get('/keuangan/pembayaran/'.$p->id.'/kuitansi')->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $html = view('keuangan.kuitansi', ['p' => $p->load('rincian.tagihan', 'siswa.kelas.tingkat'), 'sekolah' => $this->sekolah])->render();
        $this->assertStringContainsString('KW-2027-00001', $html);
        $this->assertStringContainsString('Seratus lima puluh ribu rupiah', $html);
        $this->assertStringContainsString('15 Februari 2027', $html);

        $this->admin()->get('/keuangan/siswa/'.self::SISWA_1)->assertOk();
        $this->assertTrue(LogAkses::where('aksi', LogAkses::LIHAT_KEUANGAN)->where('subjek_id', self::SISWA_1)->exists());
        $this->assertTrue(LogAkses::where('aksi', LogAkses::CETAK_KUITANSI)->where('subjek_id', self::SISWA_1)->where('keterangan', 'KW-2027-00001')->exists());
    }

    public function test_nomor_kuitansi_urut_per_sekolah_per_tahun(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $feb = $this->tagihan('SPP Februari 2027');
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '1000'], 'tanggal' => '2026-12-30', 'cara' => 'tunai'])
            ->assertSessionHas('success', 'Pembayaran Rp 1.000 dicatat dengan kuitansi KW-2026-00001.');
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$feb->id => '1000'], 'tanggal' => '2027-01-02', 'cara' => 'tunai'])
            ->assertSessionHas('success', 'Pembayaran Rp 1.000 dicatat dengan kuitansi KW-2027-00001.');

        // Nomor berikutnya dihitung dari nomor terbesar tahun itu.
        DB::table('pembayaran_siswa')->where('nomor', 'KW-2027-00001')->update(['nomor' => 'KW-2027-00041']);
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$feb->id => '1000'], 'tanggal' => '2027-01-03', 'cara' => 'tunai'])
            ->assertSessionHas('success', 'Pembayaran Rp 1.000 dicatat dengan kuitansi KW-2027-00042.');
    }

    public function test_baca_saja_tidak_bisa_mencatat_pembayaran(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $this->sekolah->forceFill(['langganan_sampai' => '2027-01-01'])->save();

        $this->admin()->get('/keuangan/siswa/'.self::SISWA_1)->assertOk();
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '150000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHasErrors('baca_saja');
        $this->assertSame(0, PembayaranSiswa::count());
    }

    /** Budi bayar SPP Januari, Siti bayar SPP Januari, lalu pembayaran Budi kedua dibatalkan. */
    private function siapkanPembayaran(): array
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $jan = $this->tagihan('SPP Januari 2027');
        $feb = $this->tagihan('SPP Februari 2027');
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '150000'], 'tanggal' => '2027-02-10', 'cara' => 'tunai']);
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$feb->id => '20000'], 'tanggal' => '2027-02-11', 'cara' => 'tunai']);
        $siti = $this->tagihan('SPP Januari 2027', self::SISWA_2_ID);
        $this->admin()->post('/keuangan/siswa/'.self::SISWA_2_ID.'/bayar', ['jumlah' => [$siti->id => '150000'], 'tanggal' => '2027-02-12', 'cara' => 'tunai']);
        [$budi, $batal, $milikSiti] = PembayaranSiswa::orderBy('id')->get()->all();
        $this->admin()->post('/keuangan/pembayaran/'.$batal->id.'/batal', ['alasan' => 'Salah ketik']);
        $this->app['auth']->forgetGuards();

        return [$budi, $batal, $milikSiti];
    }

    public function test_unduh_laporan_penerimaan_excel(): void
    {
        $this->siapkanPembayaran();
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['nama' => '=1+1']);

        $this->admin()->get('/keuangan/pembayaran?dari=2027-02-01&sampai=2027-02-11')->assertOk()
            ->assertSee('/keuangan/pembayaran/excel?dari=2027-02-01&amp;sampai=2027-02-11', false);
        $response = $this->admin()->get('/keuangan/pembayaran/excel?dari=2027-02-01&sampai=2027-02-11')
            ->assertOk()->assertDownload('penerimaan-2027-02-01-sampai-2027-02-11.xlsx');
        $file = $response->getFile()->getPathname();

        $zip = new \ZipArchive();
        $zip->open($file);
        $this->assertStringNotContainsString('<f>', (string) $zip->getFromName('xl/worksheets/sheet1.xml'), 'nama tidak jadi rumus');
        $zip->close();

        $reader = new \OpenSpout\Reader\XLSX\Reader();
        $reader->open($file);
        $baris = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris[] = $row->toArray();
            }
        }
        $reader->close();

        $data = collect($baris)->filter(fn ($b) => str_starts_with((string) ($b[2] ?? ''), 'KW-'))->values();
        $this->assertCount(2, $data, 'pembayaran 12 Februari di luar rentang');
        $this->assertSame(['10-02-2027', 'KW-2027-00001', self::NISN_1], array_slice($data[0], 1, 3));
        $this->assertSame(['VII A', 'SPP Januari 2027', 'Tunai', 'Admin Sekolah', 150000], array_slice($data[0], 5, 5));
        $this->assertSame(['', 'Dibatalkan (Rp 20.000): Salah ketik'], array_slice($data[1], 9, 2));
        $jumlah = collect($baris)->first(fn ($b) => ($b[7] ?? null) === 'Jumlah diterima');
        $this->assertSame(150000, $jumlah[9]);

        $this->assertSame(1, LogAkses::where('aksi', LogAkses::UNDUH_PENERIMAAN)->count());
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->guru, 'guru')->get('/keuangan/pembayaran/excel')->assertForbidden();
    }

    public function test_guru_bendahara_membuka_keuangan_tanpa_akses_admin_lain(): void
    {
        $this->nyalakan();
        $this->actingAs($this->wali, 'guru')->get('/keuangan')->assertForbidden();
        $this->actingAs($this->wali, 'guru')->get('/dashboard')->assertOk()->assertDontSee('Terbitkan Tagihan');
        $this->actingAs($this->wali, 'guru')->post('/keuangan/bendahara', ['bendahara' => [self::GURU_WALI]])->assertForbidden();
        $this->app['auth']->forgetGuards();

        $this->admin()->get('/keuangan/jenis')->assertOk()->assertSee('Simpan bendahara');
        $this->admin()->post('/keuangan/bendahara', ['bendahara' => ['tidak-ada']])
            ->assertSessionHasErrors(['bendahara.0' => 'Guru tidak dikenal atau sudah nonaktif.']);
        $this->admin()->from('/keuangan/jenis')->post('/keuangan/bendahara', ['bendahara' => [self::GURU_WALI]])
            ->assertRedirect('/keuangan/jenis')->assertSessionHas('success', 'Bendahara disimpan.');
        $this->app['auth']->forgetGuards();

        $spp = $this->spp();
        $this->actingAs($this->wali, 'guru')->get('/dashboard')->assertOk()->assertSee('Terbitkan Tagihan');
        $this->actingAs($this->wali, 'guru')->get('/keuangan')->assertOk();
        $this->actingAs($this->wali, 'guru')->get('/keuangan/jenis')->assertOk()->assertDontSee('Simpan bendahara');
        $this->actingAs($this->wali, 'guru')->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $spp->id, 'nominal' => '150000', 'sasaran' => 'semua', 'bulan_mulai' => '2027-01',
        ])->assertSessionHas('success', '2 tagihan diterbitkan untuk 2 siswa.');
        $jan = $this->tagihan('SPP Januari 2027');
        $this->actingAs($this->wali, 'guru')->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', ['jumlah' => [$jan->id => '150000'], 'tanggal' => '2027-02-15', 'cara' => 'tunai'])
            ->assertSessionHasNoErrors();
        $p = PembayaranSiswa::firstOrFail();
        $this->assertSame($this->wali->nama_guru, $p->oleh);
        $this->assertSame($this->wali->nama_guru, $jan->fresh()->oleh);
        $this->actingAs($this->wali, 'guru')->get('/keuangan/pembayaran/'.$p->id.'/kuitansi')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertTrue(LogAkses::where('aksi', LogAkses::CETAK_KUITANSI)->where('peran', 'guru')->exists());

        // Bendahara yang dinonaktifkan kehilangan akses; menu admin lain tetap tertutup.
        $this->actingAs($this->wali, 'guru')->get('/siswa')->assertForbidden();
        $this->wali->forceFill(['aktif' => false])->save();
        $this->assertFalse(app(\App\Services\KeuanganSiswa::class)->guruBendahara($this->wali->fresh()));
    }

    public function test_siswa_melihat_tagihan_dan_kuitansinya_sendiri(): void
    {
        [$budi, $batal, $milikSiti] = $this->siapkanPembayaran();

        $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk()->assertSee('Tagihan');
        $this->actingAs($this->siswa, 'siswa')->get('/tagihan-saya')->assertOk()
            ->assertSee('Sisa yang belum dibayar Rp 300.000')->assertSee('SPP Maret 2027')->assertSee($budi->nomor)
            ->assertDontSee($batal->nomor)->assertDontSee($milikSiti->nomor);
        $this->actingAs($this->siswa, 'siswa')->get('/tagihan-saya/kuitansi/'.$budi->id)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->siswa, 'siswa')->get('/tagihan-saya/kuitansi/'.$batal->id)->assertNotFound();
        $this->actingAs($this->siswa, 'siswa')->get('/tagihan-saya/kuitansi/'.$milikSiti->id)->assertNotFound();

        ModulSekolah::simpan($this->sekolah, ['keuangan' => false]);
        $this->actingAs($this->siswa, 'siswa')->get('/tagihan-saya')->assertNotFound();
    }

    public function test_orang_tua_melihat_tagihan_dan_kuitansi_anaknya(): void
    {
        [$budi, $batal, $milikSiti] = $this->siapkanPembayaran();
        ModulSekolah::simpan($this->sekolah, ['ortu' => true]);
        $ortu = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => '081200000001', 'password' => bcrypt(self::PASSWORD), 'aktif' => true]);
        $ortu->harus_ganti_password = false;
        $ortu->save();
        $ortu->anak()->sync([self::SISWA_1]);

        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertOk()
            ->assertSee('Tagihan sekolah')->assertSee('Sisa yang belum dibayar Rp 300.000')->assertSee($budi->nomor)->assertDontSee($batal->nomor);
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/kuitansi/'.$budi->id)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/kuitansi/'.$batal->id)->assertNotFound();
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/kuitansi/'.$milikSiti->id)->assertNotFound();
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_2_ID.'/kuitansi/'.$milikSiti->id)->assertNotFound();

        ModulSekolah::simpan($this->sekolah, ['keuangan' => false]);
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1)->assertOk()->assertDontSee('Tagihan sekolah');
        $this->actingAs($ortu, 'ortu')->get('/ortu/anak/'.self::SISWA_1.'/kuitansi/'.$budi->id)->assertNotFound();
    }

    public function test_rupiah_terbilang(): void
    {
        $this->assertSame('satu juta dua ratus lima puluh ribu rupiah', Rupiah::terbilang(1250000));
        $this->assertSame('seribu seratus sebelas rupiah', Rupiah::terbilang(1111));
        $this->assertSame('nol rupiah', Rupiah::terbilang(0));
        $this->assertSame(150000, Rupiah::baca('Rp 150.000'));
        $this->assertNull(Rupiah::baca('12a'));
    }

    /** Dulu "150.000,00" terbaca 15.000.000 karena koma sen ikut jadi angka. */
    public function test_nominal_dengan_sen_nol_tidak_jadi_seratus_kali_lipat(): void
    {
        $this->nyalakan();
        $spp = $this->spp();
        $this->admin()->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $spp->id, 'nominal' => 'Rp 150.000,00', 'sasaran' => 'kelas', 'kelas' => [self::KELAS],
            'bulan_mulai' => '2027-01',
        ])->assertRedirect('/keuangan')->assertSessionHasNoErrors();
        $jan = $this->tagihan('SPP Januari 2027');
        $this->assertSame(150000, $jan->nominal);

        $this->admin()->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $spp->id, 'nominal' => '150.000,50', 'sasaran' => 'kelas', 'kelas' => [self::KELAS],
            'bulan_mulai' => '2027-02',
        ])->assertSessionHasErrors(['nominal' => 'Nominal diisi angka rupiah bulat tanpa sen, 1 sampai 100.000.000.']);

        $this->admin()->post('/keuangan/tagihan/'.$jan->id.'/potongan', ['potongan' => '25.000,00'])->assertSessionHasNoErrors();
        $this->assertSame(25000, $jan->fresh()->potongan);

        $this->admin()->post('/keuangan/siswa/'.self::SISWA_1.'/bayar', [
            'jumlah' => [$jan->id => '50.000,00'], 'tanggal' => '2027-02-15', 'cara' => 'tunai',
        ])->assertSessionHasNoErrors();
        $this->assertSame(50000, $jan->fresh()->dibayar);
    }

    public function test_pengingat_tagihan_lewat_whatsapp(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['telepon_ortu' => '+62 812-3456-7890']);
        DB::table('siswa')->where('id_siswa', self::SISWA_2)->update(['telepon_ortu' => null]);

        $this->admin()->get('/keuangan/kelas/'.self::KELAS)->assertOk()
            ->assertSee('/keuangan/siswa/'.self::SISWA_1.'/whatsapp')->assertDontSee('/keuangan/siswa/'.self::SISWA_2.'/whatsapp')
            ->assertSee('Belum ada HP orang tua')->assertDontSee('Diingatkan');

        $tujuan = $this->admin()->get('/keuangan/siswa/'.self::SISWA_1.'/whatsapp')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $tujuan);
        $pesan = rawurldecode(substr($tujuan, strpos($tujuan, '?text=') + 6));
        $this->assertStringContainsString('Budi Santoso (VII A)', $pesan);
        $this->assertStringContainsString('SPP Januari 2027: Rp 150.000 (jatuh tempo 10-01-2027)', $pesan);
        // SPP Maret belum tiba bulannya, jadi tidak ditagih.
        $this->assertStringNotContainsString('Maret', $pesan);
        $this->assertStringContainsString('Jumlah: Rp 300.000', $pesan);

        $this->assertDatabaseHas('log_akses', ['aksi' => 'pengingat_wa', 'subjek_id' => self::SISWA_1]);
        $this->admin()->get('/keuangan/kelas/'.self::KELAS)->assertSee('Diingatkan 15-02-2027');

        // Sekolah demo: nomornya karangan, jadi WhatsApp dibuka tanpa nomor.
        $asli = $this->sekolah->pengaturan;
        $this->sekolah->forceFill(['pengaturan' => $asli + ['demo' => true]])->save();
        $this->assertStringStartsWith('https://wa.me/?text=', $this->admin()->get('/keuangan/siswa/'.self::SISWA_1.'/whatsapp')->headers->get('Location'));
        $this->sekolah->forceFill(['pengaturan' => $asli])->save();

        // Tanpa nomor: tidak membuka WhatsApp. Nomor dari akun orang tua dipakai kalau data siswa kosong.
        $this->admin()->get('/keuangan/siswa/'.self::SISWA_2.'/whatsapp')->assertRedirect('/keuangan/siswa/'.self::SISWA_2)->assertSessionHasErrors('whatsapp');
        $akun = OrangTua::create(['nama' => 'Ayah Siti', 'telepon' => '081299998888', 'password' => 'x', 'aktif' => true]);
        $akun->anak()->sync([self::SISWA_2]);
        $this->assertStringStartsWith('https://wa.me/6281299998888?', $this->admin()->get('/keuangan/siswa/'.self::SISWA_2.'/whatsapp')->headers->get('Location'));

        // Lunas atau belum ada yang harus dibayar: tombolnya hilang.
        TagihanSiswa::query()->update(['dibayar' => 150000]);
        $this->admin()->get('/keuangan/siswa/'.self::SISWA_1)->assertOk()->assertDontSee('/whatsapp');
    }

    public function test_pengingat_whatsapp_hanya_untuk_admin_dan_bendahara(): void
    {
        $this->nyalakan();
        $this->terbitkanSpp($this->spp());
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get('/keuangan/siswa/'.self::SISWA_1.'/whatsapp')->assertForbidden();
    }
}
