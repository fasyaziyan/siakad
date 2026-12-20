<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Perintah terjadwal `update:status` (jalan tiap menit) yang mengubah status jadwal. */
class UpdateStatusJadwalTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_jadwal_berganti_status_sesuai_waktu(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00', 'Asia/Jakarta'));
        Jadwal::query()->delete();

        $mulai = $this->buatJadwal('Sudah mulai', 'Inactive', '2026-12-19 08:00:00', '2026-12-25 08:00:00');
        $belum = $this->buatJadwal('Belum mulai', 'Inactive', '2026-12-21 08:00:00', '2026-12-25 08:00:00');
        $selesai = $this->buatJadwal('Sudah lewat', 'Active', '2026-12-01 08:00:00', '2026-12-10 08:00:00');
        $berjalan = $this->buatJadwal('Masih jalan', 'Active', '2026-12-19 08:00:00', '2026-12-25 08:00:00');

        $this->artisan('update:status')->assertSuccessful();

        $this->assertSame('Active', $mulai->fresh()->status);
        $this->assertSame('Inactive', $belum->fresh()->status);
        $this->assertSame('Disabled', $selesai->fresh()->status);
        $this->assertSame('Active', $berjalan->fresh()->status);
    }

    public function test_perintah_terdaftar_di_jadwal_tiap_menit(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('update:status')
            ->assertSuccessful();
    }

    private function buatJadwal(string $judul, string $status, string $mulai, string $selesai): Jadwal
    {
        $jadwal = new Jadwal([
            'judul' => $judul,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'status' => $status,
        ]);
        $jadwal->save();

        return Jadwal::where('judul', $judul)->sole();
    }
}
