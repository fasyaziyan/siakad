<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Support\WaktuSekolah;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Jadwal input nilai: form divalidasi, dan buka-tutupnya dihitung dari
 * tanggal saat dibaca, jadi tidak menunggu cron `update:status`.
 */
class JadwalInputNilaiTest extends TestCase
{
    private function jadwal(string $status, string $mulai, string $selesai): void
    {
        DB::table('jadwal')->delete();
        DB::table('jadwal')->insert([
            'judul' => 'Nilai', 'keterangan' => null, 'status' => $status,
            'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai,
            'sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function inputNilai()
    {
        return $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO);
    }

    public function test_form_jadwal_divalidasi(): void
    {
        $this->actingAs($this->admin, 'user')->post('/nilai/jadwal', [])
            ->assertSessionHasErrors([
                'judul' => 'Judul jadwal wajib diisi.',
                'tanggal_mulai' => 'Tanggal mulai wajib diisi.',
                'tanggal_selesai' => 'Tanggal selesai wajib diisi.',
            ]);
        $this->actingAs($this->admin, 'user')->post('/nilai/jadwal', [
            'judul' => 'Nilai', 'tanggal_mulai' => '2027/03/10 08:00', 'tanggal_selesai' => '2027/03/01 08:00',
        ])->assertSessionHasErrors(['tanggal_selesai' => 'Tanggal selesai harus setelah tanggal mulai.']);
        $this->assertSame(1, Jadwal::count());
    }

    public function test_tanggal_dari_pemilih_tanggal_disimpan_dalam_satu_format(): void
    {
        $this->actingAs($this->admin, 'user')->post('/nilai/jadwal', [
            'judul' => 'Nilai Genap', 'keterangan' => 'Isi nilai', 'tanggal_mulai' => '2027/03/01 08:00', 'tanggal_selesai' => '2027/03/10 16:00',
        ])->assertRedirect('/nilai/jadwal')->assertSessionHasNoErrors();

        $jadwal = Jadwal::where('judul', 'Nilai Genap')->sole();
        $this->assertSame('2027-03-01 08:00:00', substr((string) $jadwal->tanggal_mulai, 0, 19));
        $this->assertSame('2027-03-10 16:00:00', substr((string) $jadwal->tanggal_selesai, 0, 19));
        $this->assertSame(Jadwal::BELUM, $jadwal->status);
    }

    public function test_jadwal_terbuka_saat_tanggal_mulai_tiba_tanpa_cron(): void
    {
        $this->jadwal(Jadwal::BELUM, WaktuSekolah::sekarang()->subHour()->format('Y-m-d H:i:s'), WaktuSekolah::sekarang()->addDay()->format('Y-m-d H:i:s'));
        $this->inputNilai()->assertOk();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->guru, 'guru')->get('/dashboard')->assertSee('Nilai');
    }

    public function test_jadwal_tertutup_setelah_tanggal_selesai_tanpa_cron(): void
    {
        $this->jadwal(Jadwal::AKTIF, WaktuSekolah::sekarang()->subDays(3)->format('Y-m-d H:i:s'), WaktuSekolah::sekarang()->subMinute()->format('Y-m-d H:i:s'));
        $this->inputNilai()->assertForbidden();
    }

    public function test_jadwal_yang_ditutup_admin_tetap_tertutup(): void
    {
        $this->jadwal(Jadwal::SELESAI, WaktuSekolah::sekarang()->subDay()->format('Y-m-d H:i:s'), WaktuSekolah::sekarang()->addDay()->format('Y-m-d H:i:s'));
        $this->inputNilai()->assertForbidden();
    }

    public function test_admin_bisa_membuka_jadwal_lebih_awal(): void
    {
        $this->jadwal(Jadwal::BELUM, WaktuSekolah::sekarang()->addDay()->format('Y-m-d H:i:s'), WaktuSekolah::sekarang()->addWeek()->format('Y-m-d H:i:s'));
        $this->actingAs($this->admin, 'user')->get('/nilai/jadwal')->assertOk()->assertDontSee('Masih ada jadwal yang aktif');
        $this->inputNilai()->assertForbidden();

        $id = Jadwal::sole()->id;
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin, 'user')->post('/nilai/jadwal/update/'.$id)->assertOk();
        $this->assertSame(Jadwal::AKTIF, Jadwal::sole()->status);

        $this->app['auth']->forgetGuards();
        $this->inputNilai()->assertOk();
    }
}
