<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Support\Langganan;
use App\Support\ModulSekolah;
use App\Support\WaktuSekolah;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tanggal "hari ini" menurut zona waktu sekolah, bukan UTC server. Dulu
 * presensi jam 06.30 WIB (23.30 UTC hari sebelumnya) ditolak untuk hari itu
 * dan tersimpan ke tanggal kemarin.
 */
class ZonaWaktuTest extends TestCase
{
    /** Waktu di WIB, dijalankan sebagai UTC seperti di server. */
    private function jamWib(string $waktu): void
    {
        $this->travelTo(Carbon::parse($waktu, 'Asia/Jakarta'));
    }

    private function zona(string $zona): void
    {
        $this->sekolah->forceFill(['zona_waktu' => $zona])->save();
    }

    private function siapkanPresensi(): void
    {
        ModulSekolah::simpan($this->sekolah, ['presensi' => true]);
        foreach ([self::SISWA_1, self::SISWA_2] as $id) {
            RiwayatKelas::catatSekarang(Siswa::findOrFail($id));
        }
        RiwayatKelas::query()->update(['created_at' => '2027-01-01 00:00:00']);
    }

    public function test_sekolah_lama_dan_baru_memakai_wib(): void
    {
        $this->assertSame('Asia/Jakarta', $this->sekolah->fresh()->zona_waktu);
        $this->assertSame('Asia/Jakarta', WaktuSekolah::zona());
    }

    public function test_hari_ini_mengikuti_zona_sekolah(): void
    {
        // 23.30 UTC 1 Maret = 06.30 WIB, 07.30 WITA, 08.30 WIT tanggal 2 Maret.
        $this->travelTo(Carbon::parse('2027-03-01 23:30:00', 'UTC'));
        $this->assertSame('2027-03-01', today()->toDateString());

        foreach (['Asia/Jakarta' => '06:30', 'Asia/Makassar' => '07:30', 'Asia/Jayapura' => '08:30'] as $zona => $jam) {
            $this->zona($zona);
            $this->assertSame('2027-03-02', WaktuSekolah::hariIni($this->sekolah)->toDateString(), $zona);
            $this->assertSame($jam, WaktuSekolah::sekarang($this->sekolah)->format('H:i'), $zona);
        }

        // 16.30 UTC 1 Maret = 01.30 WIT 2 Maret, tapi masih 23.30 WIB 1 Maret.
        $this->travelTo(Carbon::parse('2027-03-01 16:30:00', 'UTC'));
        $this->zona('Asia/Jayapura');
        $this->assertSame('2027-03-02', WaktuSekolah::hariIni($this->sekolah)->toDateString());
        $this->zona('Asia/Jakarta');
        $this->assertSame('2027-03-01', WaktuSekolah::hariIni($this->sekolah)->toDateString());
    }

    public function test_presensi_jam_setengah_tujuh_wib_masuk_ke_hari_itu(): void
    {
        $this->siapkanPresensi();
        $this->jamWib('2027-03-02 06:30');

        // Form terbuka di tanggal hari ini, bukan kemarin.
        $this->actingAs($this->wali, 'guru')->get('/presensi/kelas/'.self::KELAS)
            ->assertOk()->assertSee('value="2027-03-02"', false)->assertDontSee('belum lewat');

        $this->actingAs($this->wali, 'guru')->post('/presensi/kelas/'.self::KELAS, [
            'tanggal' => '2027-03-02',
            'status' => [self::SISWA_1 => Presensi::HADIR, self::SISWA_2 => 'S'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['2027-03-02'], Presensi::pluck('tanggal')->map(fn ($t) => Carbon::parse($t)->toDateString())->unique()->values()->all());
    }

    public function test_presensi_besok_tetap_ditolak_di_zona_sekolah(): void
    {
        $this->siapkanPresensi();
        $this->jamWib('2027-03-02 23:30');

        $this->actingAs($this->wali, 'guru')->post('/presensi/kelas/'.self::KELAS, [
            'tanggal' => '2027-03-03',
            'status' => [self::SISWA_1 => Presensi::HADIR],
        ])->assertSessionHasErrors('tanggal');

        $this->assertSame(0, Presensi::count());
    }

    public function test_sekolah_wit_bisa_isi_presensi_saat_wib_masih_kemarin(): void
    {
        $this->siapkanPresensi();
        $this->zona('Asia/Jayapura');
        // 06.30 WIT 2 Maret = 04.30 WIB = 21.30 UTC 1 Maret.
        $this->travelTo(Carbon::parse('2027-03-02 06:30', 'Asia/Jayapura'));

        $this->actingAs($this->wali, 'guru')->post('/presensi/kelas/'.self::KELAS, [
            'tanggal' => '2027-03-02',
            'status' => [self::SISWA_1 => Presensi::HADIR],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Presensi::whereDate('tanggal', '2027-03-02')->count());
    }

    public function test_langganan_jadi_baca_saja_tengah_malam_wib(): void
    {
        // Tenggang 14 hari: hari terakhir tenggang 28 Februari.
        $this->sekolah->forceFill(['langganan_sampai' => '2027-02-14'])->save();

        $this->jamWib('2027-02-28 23:59');
        $this->assertSame(Langganan::TENGGANG, Langganan::untuk($this->sekolah->fresh())->status);

        // 00.30 WIB 1 Maret masih 28 Februari di UTC.
        $this->jamWib('2027-03-01 00:30');
        $this->assertSame('2027-02-28', today()->toDateString());
        $this->assertTrue(Langganan::untuk($this->sekolah->fresh())->bacaSaja());
    }

    public function test_sisa_hari_langganan_dihitung_dari_tanggal_sekolah(): void
    {
        $this->sekolah->forceFill(['langganan_sampai' => '2027-03-10'])->save();
        $this->jamWib('2027-03-02 06:00');

        $this->assertSame(8, Langganan::untuk($this->sekolah->fresh())->sisaHari());
    }

    public function test_pengumuman_hari_ini_tampil_pagi_hari_wib(): void
    {
        ModulSekolah::simpan($this->sekolah, ['pengumuman' => true]);
        $this->jamWib('2027-03-02 06:00');
        Pengumuman::create([
            'judul' => 'Upacara pagi ini', 'isi' => 'Semua siswa ke lapangan.', 'untuk_siswa' => true,
            'tampil_mulai' => '2027-03-02', 'tanggal_kegiatan' => '2027-03-02',
        ]);

        $this->actingAs($this->siswa, 'siswa')->get('/papan-pengumuman')->assertOk()->assertSee('Upacara pagi ini');
    }

    public function test_jadwal_input_nilai_memakai_jam_sekolah(): void
    {
        Jadwal::query()->delete();
        $jadwal = new Jadwal(['judul' => 'Input nilai', 'tanggal_mulai' => '2027-03-02 07:00:00', 'tanggal_selesai' => '2027-03-09 07:00:00', 'status' => 'Inactive']);
        $jadwal->save();
        $jadwal = Jadwal::where('judul', 'Input nilai')->sole();

        // 06.30 WIB = 07.30 WITA: sekolah WITA sudah boleh input, sekolah WIB belum.
        $this->jamWib('2027-03-02 06:30');
        $this->artisan('update:status')->assertSuccessful();
        $this->assertSame('Inactive', $jadwal->fresh()->status);

        $this->zona('Asia/Makassar');
        $this->artisan('update:status')->assertSuccessful();
        $this->assertSame('Active', $jadwal->fresh()->status);
    }

    public function test_admin_mengatur_zona_waktu_sekolah(): void
    {
        $data = [
            'nama' => 'MTs Al Fajar', 'jenjang' => 'smp', 'naungan' => 'kemenag',
        ];

        $this->actingAs($this->admin, 'user')->get('/pengaturan-sekolah')->assertOk()->assertSee('Zona Waktu')->assertSee('WITA (Asia/Makassar)');

        $this->actingAs($this->admin, 'user')->post('/pengaturan-sekolah', $data + ['zona_waktu' => 'Asia/Makassar'])
            ->assertRedirect('/pengaturan-sekolah')->assertSessionHasNoErrors();
        $this->assertSame('Asia/Makassar', $this->sekolah->fresh()->zona_waktu);

        $this->actingAs($this->admin, 'user')->post('/pengaturan-sekolah', $data + ['zona_waktu' => 'Europe/London'])
            ->assertSessionHasErrors(['zona_waktu' => 'Pilih zona waktu sekolah!']);
        $this->assertSame('Asia/Makassar', $this->sekolah->fresh()->zona_waktu);
    }

    public function test_backup_dan_reset_demo_dijadwalkan_malam_hari_wib(): void
    {
        $events = collect(app(Schedule::class)->events());
        foreach (['siakad:backup' => '0 2 * * *', 'siakad:demo' => '0 3 * * *'] as $perintah => $cron) {
            $event = $events->first(fn ($e) => str_contains($e->command, $perintah));
            $this->assertNotNull($event, $perintah);
            $this->assertSame($cron, $event->expression, $perintah);
            $this->assertSame('Asia/Jakarta', $event->timezone, $perintah);
        }
    }

    public function test_navbar_menampilkan_tanggal_sekolah(): void
    {
        $this->jamWib('2027-03-02 06:30');

        $this->actingAs($this->admin, 'user')->get('/dashboard')->assertOk()->assertSee('Selasa, 02 Maret 2027');
    }
}
