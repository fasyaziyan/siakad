<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\ModulSekolah;
use App\Support\SekolahAktif;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Sekolah demo untuk presentasi: dibuat, bisa login, direset tanpa menyentuh sekolah lain. */
class SekolahDemoTest extends TestCase
{
    private const HOST_DEMO = 'http://demo.siakad.test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['siakad.domain' => 'siakad.test', 'siakad.sekolah_bawaan' => null]);
        SekolahAktif::set(null);
    }

    private function demo(): Sekolah
    {
        return Sekolah::where('slug', 'demo')->firstOrFail();
    }

    private function hitung(int $sekolahId): array
    {
        return collect(['users', 'guru', 'siswa', 'kelas', 'mapel', 'detnilai', 'rapot', 'presensi', 'pengumuman', 'orang_tua', 'riwayat_kelas', 'jenis_tagihan'])
            ->mapWithKeys(fn ($t) => [$t => DB::table($t)->where('sekolah_id', $sekolahId)->count()])->all();
    }

    private function masuk(string $login): \Illuminate\Testing\TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->post(self::HOST_DEMO.'/postlogin', ['login' => $login, 'password' => 'demo-rahasia-1']);
    }

    public function test_membuat_sekolah_demo_dan_semua_akun_bisa_login(): void
    {
        $this->artisan('siakad:demo', ['--password' => 'demo-rahasia-1'])->assertSuccessful()->expectsOutputToContain('admin@demo.siakad');

        $demo = $this->demo();
        $this->assertTrue($demo->pengaturan['demo']);
        $this->assertSame('SMP Contoh Siakad', $demo->nama);
        $this->assertNull($demo->langganan_sampai);
        $this->assertTrue(ModulSekolah::nyala('ortu', $demo) && ModulSekolah::nyala('presensi', $demo) && ModulSekolah::nyala('pengumuman', $demo));

        $n = $this->hitung($demo->id);
        $this->assertSame(['users' => 1, 'guru' => 9, 'siswa' => 30, 'kelas' => 3, 'mapel' => 24, 'detnilai' => 240, 'rapot' => 30, 'presensi' => 300, 'pengumuman' => 2, 'orang_tua' => 30, 'riwayat_kelas' => 30, 'jenis_tagihan' => 2], $n);

        $this->masuk('admin@demo.siakad')->assertRedirect('/dashboard');
        $this->get(self::HOST_DEMO.'/dashboard')->assertOk()->assertSee('SMP Contoh Siakad');

        $this->masuk('guru1@demo.siakad')->assertRedirect('/dashboard');
        $this->get(self::HOST_DEMO.'/wali')->assertOk();

        $nisn = SekolahAktif::pakai($demo, fn () => Siswa::orderBy('nisn')->value('nisn'));
        $this->masuk($nisn)->assertRedirect('/dashboard2');
        $this->get(self::HOST_DEMO.'/siswa/rapot')->assertOk();

        $this->masuk('081302000001')->assertRedirect('/ortu');
        $this->get(self::HOST_DEMO.'/ortu')->assertOk();

        // Guru bisa mencoba mengisi nilai (jadwal input aktif).
        $this->masuk('guru1@demo.siakad');
        $mapel = SekolahAktif::pakai($demo, fn () => Guru::where('email', 'guru1@demo.siakad')->first()->mapel()->first());
        $this->get(self::HOST_DEMO.'/rapot/mapel/'.$mapel->id_mapel)->assertOk();
    }

    public function test_rapor_demo_lengkap_dan_jadwal_input_dalam_jam_sekolah(): void
    {
        // 04.00 UTC = 11.00 WIB.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-22 04:00:00', 'UTC'));
        $this->artisan('siakad:demo', ['--password' => 'demo-rahasia-1'])->assertSuccessful();
        $demo = $this->demo();

        // Catatan wali dan jumlah ketidakhadiran terisi di semua rapot, jadi
        // Penerbitan Rapor menunjukkan kelas yang lengkap.
        $rapot = DB::table('rapot')->where('sekolah_id', $demo->id)->get();
        $this->assertCount(30, $rapot);
        $this->assertTrue($rapot->every(fn ($r) => trim((string) $r->keterangan) !== '' && $r->sakit !== null && $r->izin !== null && $r->alpa !== null));

        // Jadwal input nilai disimpan dalam jam sekolah, seperti dari form jadwal.
        $jadwal = DB::table('jadwal')->where('sekolah_id', $demo->id)->first();
        $this->assertSame('2026-12-21 11:00:00', $jadwal->tanggal_mulai);

        $this->masuk('guru1@demo.siakad');
        $this->get(self::HOST_DEMO.'/dashboard')->assertOk()
            ->assertSee('21 Desember 2026, 11.00')
            ->assertSee('22 Desember 2027, 11.00')
            ->assertDontSee('2026-12-21 11:00:00');
    }

    public static function hariIni(): array
    {
        return [
            'akhir semester ganjil' => ['2026-12-22', 6],
            'hari pertama semester ganjil' => ['2026-07-01', 1],
            'awal semester genap' => ['2027-02-03', 2],
        ];
    }

    #[DataProvider('hariIni')]
    public function test_demo_berisi_tagihan_dan_pembayaran_spp(string $tanggal, int $bulan): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse($tanggal.' 04:00:00', 'UTC'));
        $this->artisan('siakad:demo', ['--password' => 'demo-rahasia-1'])->assertSuccessful();
        $demo = $this->demo();

        $tagihan = DB::table('tagihan_siswa')->where('sekolah_id', $demo->id)->get();
        $this->assertCount(30 * ($bulan + 1), $tagihan);
        $this->assertTrue($tagihan->contains(fn ($t) => $t->potongan > 0));
        $this->assertTrue($tagihan->contains(fn ($t) => $t->dibayar > 0 && $t->dibayar < $t->nominal - $t->potongan), 'ada cicilan');

        $bayar = DB::table('pembayaran_siswa')->where('sekolah_id', $demo->id)->orderBy('nomor')->get();
        $this->assertSame(1, $bayar->whereNotNull('dibatalkan_pada')->count());
        $this->assertSame($bayar->pluck('tanggal')->sort()->values()->all(), $bayar->pluck('tanggal')->all(), 'nomor kuitansi urut tanggal');
        $this->assertLessThanOrEqual($tanggal, substr($bayar->last()->tanggal, 0, 10), 'tidak ada pembayaran di masa depan');
        $this->assertSame((int) $tagihan->sum('dibayar'), (int) $bayar->whereNull('dibatalkan_pada')->sum('total'));

        // Laporan bulan ini langsung berisi, dan orang tua melihat SPP yang belum dibayar.
        $this->masuk('admin@demo.siakad');
        $this->get(self::HOST_DEMO.'/keuangan/pembayaran')->assertOk()->assertDontSee('Tidak ada pembayaran di tanggal itu.');
        $this->masuk('081302000001');
        $anak = DB::table('siswa')->where('sekolah_id', $demo->id)->orderBy('nisn')->value('id_siswa');
        $this->get(self::HOST_DEMO.'/ortu/anak/'.$anak)->assertOk()->assertSee('Rp 150.000')->assertSee('SPP');
        $this->assertSame(150000, (int) $tagihan->where('id_siswa', $anak)->sum(fn ($t) => $t->nominal - $t->potongan - $t->dibayar));
    }

    public function test_rapot_baru_bisa_langsung_diubah(): void
    {
        $this->artisan('siakad:demo', ['--password' => 'demo-rahasia-1'])->assertSuccessful();
        $demo = $this->demo();

        SekolahAktif::pakai($demo, function () {
            $siswa = Siswa::first();
            \App\Models\Rapot::where('id_siswa', $siswa->id_siswa)->delete();

            $rapot = \App\Models\Rapot::firstOrCreate(['id_siswa' => $siswa->id_siswa, 'id_kelas' => $siswa->id_kelas, 'id_kuri' => $siswa->kelas->id_kuri]);
            $this->assertNotNull($rapot->getKey());
            $rapot->forceFill(['keterangan' => 'Catatan baru'])->save();

            $this->assertSame('Catatan baru', \App\Models\Rapot::where('id_siswa', $siswa->id_siswa)->value('keterangan'));
        });
    }

    public function test_reset_mengembalikan_data_demo_tanpa_menyentuh_sekolah_lain(): void
    {
        $this->artisan('siakad:demo', ['--password' => 'demo-rahasia-1'])->assertSuccessful();
        $demo = $this->demo();
        $awal = $this->hitung($demo->id);
        $namaAwal = DB::table('siswa')->where('sekolah_id', $demo->id)->orderBy('nisn')->pluck('nama')->all();
        $sekolahLain = $this->hitung($this->sekolah->id);

        // Pengunjung demo mengubah dan menghapus data.
        DB::table('siswa')->where('sekolah_id', $demo->id)->limit(1)->update(['nama' => 'Diubah pengunjung']);
        DB::table('pengumuman')->where('sekolah_id', $demo->id)->delete();
        $demo->forceFill(['nama' => 'Nama diganti', 'langganan_sampai' => '2020-01-01'])->save();

        $this->artisan('siakad:demo', ['--password' => 'demo-rahasia-1'])->assertSuccessful();

        $demo = $this->demo();
        $this->assertSame('SMP Contoh Siakad', $demo->nama);
        $this->assertNull($demo->langganan_sampai);
        $this->assertSame($awal, $this->hitung($demo->id));
        $this->assertSame($namaAwal, DB::table('siswa')->where('sekolah_id', $demo->id)->orderBy('nisn')->pluck('nama')->all());
        $this->assertSame($sekolahLain, $this->hitung($this->sekolah->id));
        $this->assertSame(1, Sekolah::where('slug', 'demo')->count());
    }

    public function test_tidak_menghapus_sekolah_sungguhan_dengan_slug_demo(): void
    {
        $this->sekolah->forceFill(['slug' => 'demo'])->save();
        $sebelum = $this->hitung($this->sekolah->id);

        $this->artisan('siakad:demo', ['--password' => 'demo-rahasia-1'])->assertFailed()->expectsOutputToContain('bukan sekolah demo');

        $this->assertSame($sebelum, $this->hitung($this->sekolah->id));
    }

    public function test_reset_tiap_malam_hanya_kalau_demo_aktif(): void
    {
        $terjadwal = fn () => collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains((string) $e->command, 'siakad:demo'))
            ->filter(fn ($e) => $e->filtersPass($this->app))->count();

        config(['siakad.demo.aktif' => false]);
        $this->assertSame(0, $terjadwal());
        config(['siakad.demo.aktif' => true]);
        $this->assertSame(1, $terjadwal());
    }
}
