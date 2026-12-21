<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\ModulSekolah;
use App\Support\SekolahAktif;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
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
        return collect(['users', 'guru', 'siswa', 'kelas', 'mapel', 'detnilai', 'rapot', 'presensi', 'pengumuman', 'orang_tua', 'riwayat_kelas'])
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
        $this->assertSame(['users' => 1, 'guru' => 9, 'siswa' => 30, 'kelas' => 3, 'mapel' => 24, 'detnilai' => 240, 'rapot' => 30, 'presensi' => 300, 'pengumuman' => 2, 'orang_tua' => 30, 'riwayat_kelas' => 30], $n);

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
