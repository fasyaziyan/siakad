<?php

namespace Tests\Feature;

use App\Models\Presensi;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\PresensiHarian;
use App\Support\ModulSekolah;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Presensi harian (modul presensi): isi per hari, rekap ke rapot, hak akses. */
class PresensiHarianTest extends TestCase
{
    private function nyalakan(): void
    {
        ModulSekolah::simpan($this->sekolah, ['presensi' => true]);
    }

    /** Riwayat kelas semester ini tercatat sejak $hariLalu hari lalu. */
    private function semesterMulai(int $hariLalu = 30): void
    {
        foreach ([self::SISWA_1, self::SISWA_2] as $id) {
            RiwayatKelas::catatSekarang(Siswa::findOrFail($id));
        }
        RiwayatKelas::query()->update(['created_at' => now()->subDays($hariLalu)]);
    }

    private function isi(string $tanggal, array $status, array $keterangan = [], $akun = null, string $guard = 'guru')
    {
        return $this->actingAs($akun ?? $this->wali, $guard)->post('/presensi/kelas/'.self::KELAS, [
            'tanggal' => $tanggal,
            'status' => $status,
            'keterangan' => $keterangan,
        ]);
    }

    private function rapotBudi(): Rapot
    {
        return Rapot::where('id_siswa', self::SISWA_1)->where('id_kuri', self::KURIKULUM)->firstOrFail();
    }

    public function test_modul_mati_bawaan_dan_halamannya_404(): void
    {
        $this->assertFalse(ModulSekolah::nyala('presensi'));
        $this->actingAs($this->admin, 'user')->get('/presensi')->assertNotFound();
        $this->actingAs($this->wali, 'guru')->get('/presensi/kelas/'.self::KELAS)->assertNotFound();
        $this->actingAs($this->siswa, 'siswa')->get('/presensi-saya')->assertNotFound();
        $this->actingAs($this->admin, 'user')->get('/dashboard')->assertDontSee('Presensi Harian');
    }

    public function test_admin_menyalakan_dan_mematikan_modul(): void
    {
        $this->actingAs($this->wali, 'guru')->post('/pengaturan-modul', ['modul' => ['presensi' => '1']])->assertForbidden();
        $this->assertFalse(ModulSekolah::nyala('presensi', $this->sekolah->fresh()));

        $this->actingAs($this->admin, 'user')->get('/pengaturan-modul')->assertOk()->assertSee('Presensi harian');
        $this->actingAs($this->admin, 'user')->post('/pengaturan-modul', ['modul' => ['presensi' => '1']])
            ->assertRedirect('/pengaturan-modul')->assertSessionHas('success', 'Modul sekolah disimpan.');
        $this->assertTrue(ModulSekolah::nyala('presensi', $this->sekolah->fresh()));
        $this->actingAs($this->admin, 'user')->get('/dashboard')->assertSee('Presensi Harian');

        $this->actingAs($this->admin, 'user')->post('/pengaturan-modul', [])->assertRedirect('/pengaturan-modul');
        $this->assertFalse(ModulSekolah::nyala('presensi', $this->sekolah->fresh()));
    }

    public function test_wali_mengisi_presensi_dan_rekapnya_masuk_rapot(): void
    {
        $this->nyalakan();
        $this->semesterMulai();
        Rapot::where('id_siswa', self::SISWA_1)->update(['sakit' => 9, 'izin' => 9, 'alpa' => 9]);

        $this->actingAs($this->wali, 'guru')->get('/presensi')->assertOk()->assertSee('Belum diisi');
        $this->actingAs($this->wali, 'guru')->get('/presensi/kelas/'.self::KELAS)->assertOk()
            ->assertSee('Budi')->assertSee('Semua siswa awalnya hadir');

        $kemarin = now()->subDay()->toDateString();
        $hariIni = today()->toDateString();
        $this->isi($kemarin, [self::SISWA_1 => 'S', self::SISWA_2 => 'H'], [self::SISWA_1 => '  Demam  '])
            ->assertRedirect('/presensi/kelas/'.self::KELAS.'?tanggal='.$kemarin)
            ->assertSessionHas('success', 'Presensi 2 siswa tanggal '.now()->subDay()->format('d-m-Y').' disimpan.');
        $this->isi($hariIni, [self::SISWA_1 => 'A', self::SISWA_2 => 'I']);

        $this->assertSame(4, Presensi::count());
        $this->assertSame('Demam', Presensi::where('id_siswa', self::SISWA_1)->whereDate('tanggal', $kemarin)->value('keterangan'));
        $this->assertSame('Wali Kelas', Presensi::value('oleh'));
        $rapot = $this->rapotBudi();
        // Angka yang dulu diketik wali diganti hitungan presensi.
        $this->assertSame([1, 0, 1], [(int) $rapot->sakit, (int) $rapot->izin, (int) $rapot->alpa]);
        $siti = Rapot::where('id_siswa', self::SISWA_2)->where('id_kuri', self::KURIKULUM)->firstOrFail();
        $this->assertSame([0, 1, 0], [(int) $siti->sakit, (int) $siti->izin, (int) $siti->alpa]);

        // Diubah lagi di hari yang sama: tidak menambah baris.
        $this->isi($hariIni, [self::SISWA_1 => 'H', self::SISWA_2 => 'I']);
        $this->assertSame(4, Presensi::count());
        $this->assertSame([1, 0, 0], [(int) $this->rapotBudi()->sakit, (int) $this->rapotBudi()->izin, (int) $this->rapotBudi()->alpa]);

        $this->actingAs($this->wali, 'guru')->get('/presensi')->assertSee('2 / 2 siswa')->assertSee('1 tidak hadir');
        $this->actingAs($this->wali, 'guru')->get('/presensi/kelas/'.self::KELAS.'/rekap')->assertOk()
            ->assertSee('2 hari tercatat')->assertSee('title="Demam"', false);

        // Hapus satu tanggal (misalnya libur yang terisi): rekap ikut turun.
        $this->actingAs($this->wali, 'guru')->post('/presensi/kelas/'.self::KELAS.'/hapus', ['tanggal' => $kemarin])
            ->assertSessionHas('success', 'Presensi 2 siswa tanggal '.now()->subDay()->format('d-m-Y').' dihapus.');
        $this->assertSame(2, Presensi::count());
        $this->assertSame(0, (int) $this->rapotBudi()->sakit);
    }

    public function test_catatan_wali_tidak_mengubah_angka_ketidakhadiran_saat_presensi_nyala(): void
    {
        $this->isi(today()->toDateString(), [self::SISWA_1 => 'A'])->assertNotFound();

        $this->nyalakan();
        $this->isi(today()->toDateString(), [self::SISWA_1 => 'A', self::SISWA_2 => 'H']);

        $this->actingAs($this->wali, 'guru')->post('/wali/catatan', [
            'id_siswa' => self::SISWA_1, 'keterangan' => 'Rajin', 'sakit' => 7, 'izin' => 7, 'alpa' => 7,
        ])->assertOk();

        $rapot = $this->rapotBudi();
        $this->assertSame('Rajin', $rapot->keterangan);
        $this->assertSame([0, 0, 1], [(int) $rapot->sakit, (int) $rapot->izin, (int) $rapot->alpa]);
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)->assertOk()
            ->assertSee('dihitung dari presensi harian');
    }

    public function test_tanggal_masa_depan_dan_sebelum_semester_ditolak(): void
    {
        $this->nyalakan();
        $this->semesterMulai(1);

        $this->isi(now()->addDay()->toDateString(), [self::SISWA_1 => 'H'])
            ->assertSessionHasErrors(['tanggal' => 'Presensi belum bisa diisi untuk tanggal yang belum lewat.']);
        $this->isi(now()->subDays(3)->toDateString(), [self::SISWA_1 => 'H'])->assertSessionHasErrors('tanggal');
        $this->isi('2026-02-31', [self::SISWA_1 => 'H'])->assertSessionHasErrors(['tanggal' => 'Tanggal presensi tidak dikenal.']);
        $this->isi(today()->toDateString(), [self::SISWA_1 => 'X'])->assertSessionHasErrors('status.'.self::SISWA_1);
        $this->assertSame(0, Presensi::count());

        $this->actingAs($this->wali, 'guru')->get('/presensi/kelas/'.self::KELAS.'?tanggal='.now()->subDays(3)->toDateString())
            ->assertOk()->assertSee('sebelum semester kelas ini dimulai')->assertDontSee('Simpan presensi');
    }

    public function test_siswa_dengan_rapot_terkunci_dilewati(): void
    {
        $this->nyalakan();
        $this->semesterMulai();
        RiwayatKelas::where('id_siswa', self::SISWA_1)->update(['dikunci_at' => now()]);

        $this->isi(today()->toDateString(), [self::SISWA_1 => 'A', self::SISWA_2 => 'A'])
            ->assertSessionHas('success', fn ($pesan) => str_contains($pesan, '1 siswa dilewati'));
        $this->assertSame([self::SISWA_2], Presensi::pluck('id_siswa')->all());
    }

    public function test_hanya_wali_guru_piket_dan_admin_yang_bisa_mengisi(): void
    {
        $this->nyalakan();
        $hariIni = today()->toDateString();

        $this->actingAs($this->siswa, 'siswa')->get('/presensi')->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/presensi/kelas/'.self::KELAS)->assertForbidden();
        $this->isi($hariIni, [self::SISWA_1 => 'A'], [], $this->guru)->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/presensi')->assertOk()->assertSee('Belum ada kelas');
        $this->assertSame(0, Presensi::count());

        // Guru piket dipilih admin.
        $this->actingAs($this->guru, 'guru')->post('/presensi/piket', ['piket' => [self::GURU_MAPEL]])->assertForbidden();
        $this->actingAs($this->admin, 'user')->get('/presensi')->assertOk()->assertSee('Guru piket');
        $this->actingAs($this->admin, 'user')->post('/presensi/piket', ['piket' => [self::GURU_MAPEL]])
            ->assertRedirect('/presensi')->assertSessionHas('success', 'Guru piket disimpan.');
        $this->assertSame([self::GURU_MAPEL], app(PresensiHarian::class)->piket($this->sekolah->fresh())->all());
        $this->actingAs($this->admin, 'user')->post('/presensi/piket', ['piket' => ['tidak-ada']])->assertSessionHasErrors('piket.0');

        // Sesi admin di atas tidak ikut ke request guru.
        $this->app['auth']->forgetGuards();
        $this->isi($hariIni, [self::SISWA_1 => 'A'], [], $this->guru)->assertSessionHas('success');
        $this->assertSame('Guru Mapel', Presensi::value('oleh'));

        // Admin semua kelas.
        $this->isi($hariIni, [self::SISWA_1 => 'S'], [], $this->admin, 'user')->assertSessionHas('success');
        $this->assertSame('S', Presensi::value('status'));
        $this->assertSame('Admin Sekolah', Presensi::value('oleh'));
    }

    public function test_siswa_melihat_presensinya_sendiri(): void
    {
        $this->nyalakan();
        $this->isi(today()->toDateString(), [self::SISWA_1 => 'I', self::SISWA_2 => 'A'], [self::SISWA_1 => 'Acara keluarga']);

        $this->actingAs($this->siswa, 'siswa')->get('/presensi-saya')->assertOk()
            ->assertSee('Acara keluarga')->assertSee('Izin');
        $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertSee('/presensi-saya', false);
    }

    public function test_jumlah_dihitung_per_semester(): void
    {
        $this->nyalakan();
        $this->isi(today()->toDateString(), [self::SISWA_1 => 'A', self::SISWA_2 => 'H']);
        DB::table('presensi')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => 'KRK-LAMA',
            'tanggal' => '2026-01-05', 'status' => 'A', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $jumlah = app(PresensiHarian::class)->jumlah(self::KURIKULUM, [self::SISWA_1, self::SISWA_2]);
        $this->assertSame(['sakit' => 0, 'izin' => 0, 'alpa' => 1, 'hadir' => 0], $jumlah[self::SISWA_1]);
        $this->assertSame(1, $jumlah[self::SISWA_2]['hadir']);
    }
}
