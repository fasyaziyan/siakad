<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Support\ModulSekolah;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pengumuman dan agenda sekolah (modul pengumuman). */
class PengumumanTest extends TestCase
{
    private function nyalakan(): void
    {
        ModulSekolah::simpan($this->sekolah, ['pengumuman' => true]);
    }

    private function buat(array $data = []): Pengumuman
    {
        return Pengumuman::create($data + [
            'judul' => 'Libur semester',
            'isi' => 'Sekolah libur dua minggu.',
            'untuk_guru' => true,
            'untuk_siswa' => true,
            'untuk_ortu' => true,
            'tampil_mulai' => today()->toDateString(),
        ]);
    }

    public function test_modul_mati_halamannya_404(): void
    {
        $this->actingAs($this->siswa, 'siswa')->get('/papan-pengumuman')->assertNotFound();
        $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk()->assertDontSee('Agenda');
        $this->actingAs($this->admin, 'user')->get('/pengumuman')->assertNotFound();
    }

    public function test_admin_menulis_mengubah_dan_menghapus_pengumuman(): void
    {
        $this->nyalakan();
        $this->actingAs($this->admin, 'user')->get('/pengumuman')->assertOk()->assertSee('Belum ada pengumuman');
        $this->actingAs($this->admin, 'user')->get('/pengumuman/create')->assertOk()->assertSee('Tanggal kegiatan');

        $this->actingAs($this->admin, 'user')->post('/pengumuman', [
            'judul' => ' Pembagian rapor ',
            'isi' => "Rapor dibagikan di kelas.\nOrang tua hadir.",
            'sasaran' => ['untuk_siswa', 'untuk_ortu'],
            'id_kelas' => self::KELAS,
            'tampil_mulai' => today()->toDateString(),
            'tanggal_kegiatan' => today()->addWeek()->toDateString(),
            'penting' => '1',
        ])->assertRedirect('/pengumuman')->assertSessionHas('success', 'Pengumuman "Pembagian rapor" disimpan.');

        $p = Pengumuman::firstOrFail();
        $this->assertSame('Pembagian rapor', $p->judul);
        $this->assertFalse($p->untuk_guru);
        $this->assertTrue($p->untuk_siswa && $p->untuk_ortu && $p->penting);
        $this->assertSame('Admin Sekolah', $p->oleh);
        $this->actingAs($this->admin, 'user')->get('/pengumuman')->assertSee('Siswa dan Orang tua, kelas VII - A');

        $this->actingAs($this->admin, 'user')->post('/pengumuman/update/'.$p->id, [
            'judul' => 'Pembagian rapor', 'isi' => 'Diubah', 'sasaran' => ['untuk_guru'],
            'tampil_mulai' => today()->toDateString(), 'penting' => '0',
        ])->assertRedirect('/pengumuman');
        $p->refresh();
        $this->assertSame('Diubah', $p->isi);
        $this->assertTrue($p->untuk_guru);
        $this->assertFalse($p->untuk_siswa);
        $this->assertNull($p->id_kelas);

        $this->actingAs($this->admin, 'user')->post('/pengumuman/delete/'.$p->id)->assertRedirect('/pengumuman');
        $this->assertSame(0, Pengumuman::count());
    }

    public function test_validasi_pengumuman(): void
    {
        $this->nyalakan();
        $this->actingAs($this->admin, 'user')->post('/pengumuman', [
            'judul' => '', 'isi' => '', 'sasaran' => [], 'id_kelas' => 'tidak-ada',
            'tampil_mulai' => '2026-12-10', 'tampil_sampai' => '2026-12-01',
        ])->assertSessionHasErrors([
            'judul' => 'Judul wajib diisi.',
            'isi' => 'Isi pengumuman wajib diisi.',
            'sasaran' => 'Pilih minimal satu sasaran: guru, siswa atau orang tua.',
            'id_kelas' => 'Kelas tidak dikenal atau sudah nonaktif.',
            'tampil_sampai' => 'Tanggal selesai tampil tidak boleh sebelum tanggal mulai.',
        ]);
        $this->assertSame(0, Pengumuman::count());
    }

    public function test_guru_dan_siswa_hanya_membaca_yang_ditujukan_ke_mereka(): void
    {
        $this->nyalakan();
        $this->actingAs($this->admin, 'user')->get('/papan-pengumuman')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $semua = $this->buat(['judul' => 'Untuk Semua']);
        $guru = $this->buat(['judul' => 'Rapat Guru', 'untuk_siswa' => false, 'untuk_ortu' => false]);
        $kelasLain = $this->buat(['judul' => 'Kelas Lain Saja', 'untuk_guru' => false, 'id_kelas' => 'KLS-LAIN']);
        $kelasIni = $this->buat(['judul' => 'Kelas VII A Saja', 'untuk_guru' => false, 'id_kelas' => self::KELAS]);
        $lewat = $this->buat(['judul' => 'Sudah Lewat', 'tampil_mulai' => '2026-01-01', 'tampil_sampai' => today()->subDay()->toDateString()]);
        $nanti = $this->buat(['judul' => 'Belum Tampil', 'tampil_mulai' => today()->addDay()->toDateString()]);
        $agenda = $this->buat(['judul' => 'Ujian Akhir', 'tanggal_kegiatan' => today()->addDays(3)->toDateString()]);

        $this->actingAs($this->siswa, 'siswa')->get('/papan-pengumuman')->assertOk()
            ->assertSee('Untuk Semua')->assertSee('Kelas VII A Saja')->assertSee('Ujian Akhir')
            ->assertDontSee('Rapat Guru')->assertDontSee('Kelas Lain Saja')->assertDontSee('Sudah Lewat')->assertDontSee('Belum Tampil');
        $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk()->assertSee('Untuk Semua')->assertSee('Agenda');
        $this->actingAs($this->siswa, 'siswa')->get('/papan-pengumuman/'.$kelasIni->id)->assertOk()->assertSee('Kelas VII A Saja');
        foreach ([$guru, $kelasLain, $lewat, $nanti] as $p) {
            $this->actingAs($this->siswa, 'siswa')->get('/papan-pengumuman/'.$p->id)->assertNotFound();
        }

        $this->actingAs($this->wali, 'guru')->get('/dashboard')->assertOk()->assertSee('Rapat Guru')->assertSee('Ujian Akhir');
        $this->actingAs($this->wali, 'guru')->get('/papan-pengumuman/'.$semua->id)->assertOk();
        $this->actingAs($this->wali, 'guru')->get('/papan-pengumuman/'.$kelasIni->id)->assertNotFound();

        $this->assertSame(['Ujian Akhir'], Pengumuman::agenda($this->siswa)->pluck('judul')->all());
    }

    public function test_hanya_admin_yang_menulis_pengumuman(): void
    {
        $this->nyalakan();
        $this->actingAs($this->wali, 'guru')->post('/pengumuman', ['judul' => 'X', 'isi' => 'Y', 'sasaran' => ['untuk_guru'], 'tampil_mulai' => today()->toDateString()])->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get('/pengumuman/create')->assertForbidden();
        $this->assertSame(0, DB::table('pengumuman')->count());
    }
}
