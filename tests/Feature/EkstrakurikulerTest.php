<?php

namespace Tests\Feature;

use App\Models\AnggotaEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Siswa;
use App\Services\RapotService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Ekstrakurikuler: kegiatan dan pembina, anggota per semester, predikat di rapor. */
class EkstrakurikulerTest extends TestCase
{
    private function pramuka(array $data = []): Ekstrakurikuler
    {
        return Ekstrakurikuler::create($data + ['nama' => 'Pramuka', 'id_pembina' => self::GURU_MAPEL, 'wajib' => true]);
    }

    private function anggota(Ekstrakurikuler $ekskul, string $idSiswa): AnggotaEkskul
    {
        return AnggotaEkskul::where('id_ekskul', $ekskul->id)->where('id_siswa', $idSiswa)->sole();
    }

    public function test_admin_menambah_mengubah_dan_menonaktifkan_ekstrakurikuler(): void
    {
        $this->actingAs($this->admin, 'user')->get('/ekstrakurikuler/create')->assertOk()->assertSee('Pembina');

        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler', ['nama' => '  Pramuka  ', 'id_pembina' => self::GURU_MAPEL, 'wajib' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect('/ekstrakurikuler');
        $pramuka = Ekstrakurikuler::where('nama', 'Pramuka')->sole();
        $this->assertTrue($pramuka->wajib);
        $this->assertSame(self::GURU_MAPEL, $pramuka->id_pembina);

        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler', ['nama' => 'pramuka'])
            ->assertSessionHasErrors(['nama' => 'Ekstrakurikuler dengan nama ini sudah ada.']);
        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler', ['nama' => 'Futsal', 'id_pembina' => 'guru-tidak-ada'])
            ->assertSessionHasErrors('id_pembina');

        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/update/'.$pramuka->id, ['nama' => 'Pramuka Penggalang', 'id_pembina' => '', 'wajib' => '0'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Pramuka Penggalang', false, null], [$pramuka->fresh()->nama, $pramuka->fresh()->wajib, $pramuka->fresh()->id_pembina]);

        $this->actingAs($this->admin, 'user')->get('/ekstrakurikuler')->assertOk()->assertSee('Pramuka Penggalang');
        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/aktif/'.$pramuka->id, ['aktif' => 0])->assertRedirect();
        $this->assertFalse($pramuka->fresh()->aktif);
        $this->actingAs($this->admin, 'user')->get('/ekstrakurikuler')->assertOk()->assertDontSee('Pramuka Penggalang');
    }

    public function test_ekstrakurikuler_yang_sudah_punya_anggota_tidak_bisa_dihapus(): void
    {
        $pramuka = $this->pramuka();
        $kosong = Ekstrakurikuler::create(['nama' => 'Futsal']);
        AnggotaEkskul::create(['id_ekskul' => $pramuka->id, 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM]);

        $this->actingAs($this->admin, 'user')->postJson('/ekstrakurikuler/delete/'.$pramuka->id)->assertStatus(422);
        $this->actingAs($this->admin, 'user')->postJson('/ekstrakurikuler/delete/'.$kosong->id)->assertOk();

        $this->assertSame(['Pramuka'], Ekstrakurikuler::pluck('nama')->all());
    }

    public function test_admin_menambah_anggota_satu_kelas_dan_mengisi_predikat(): void
    {
        $pramuka = $this->pramuka();

        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/anggota/'.$pramuka->id.'/tambah', ['kelas' => self::KELAS])
            ->assertRedirect('/ekstrakurikuler/anggota/'.$pramuka->id)
            ->assertSessionHas('success', '2 siswa ditambahkan.');
        // Ditambah lagi: tidak dobel.
        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/anggota/'.$pramuka->id.'/tambah', ['siswa' => [self::SISWA_1]])
            ->assertSessionHas('success', '0 siswa ditambahkan.');
        $this->assertSame([self::KURIKULUM, self::KURIKULUM], AnggotaEkskul::pluck('id_kuri')->all());

        $budi = $this->anggota($pramuka, self::SISWA_1);
        $siti = $this->anggota($pramuka, self::SISWA_2);
        $this->actingAs($this->admin, 'user')->get('/ekstrakurikuler/anggota/'.$pramuka->id)
            ->assertOk()->assertSee('2 anggota')->assertSee('Budi Santoso')->assertSee('name="predikat['.$budi->id.']"', false);

        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/anggota/'.$pramuka->id, [
            'predikat' => [$budi->id => 'SB', $siti->id => 'B'],
            'keterangan' => [$budi->id => 'Aktif memimpin regu.', $siti->id => ''],
            'hapus' => [$siti->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(['SB', 'Aktif memimpin regu.'], [$budi->fresh()->predikat, $budi->fresh()->keterangan]);
        $this->assertNull(AnggotaEkskul::find($siti->id));

        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/anggota/'.$pramuka->id, ['predikat' => [$budi->id => 'X']])
            ->assertSessionHasErrors(['predikat.'.$budi->id => 'Pilih predikat yang tersedia.']);
    }

    public function test_guru_pembina_mengisi_nilai_saat_jadwal_aktif(): void
    {
        $pramuka = $this->pramuka();
        AnggotaEkskul::create(['id_ekskul' => $pramuka->id, 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM]);
        $budi = $this->anggota($pramuka, self::SISWA_1);

        $this->actingAs($this->guru, 'guru')->get('/dashboard')->assertOk()->assertSee(route('ekskul.saya'), false);
        $this->actingAs($this->guru, 'guru')->get('/ekskul-saya')->assertOk()->assertSee('Pramuka')->assertSee('1 anggota semester ini');
        $this->actingAs($this->guru, 'guru')->post('/ekstrakurikuler/anggota/'.$pramuka->id, ['predikat' => [$budi->id => 'B']])->assertRedirect();
        $this->assertSame('B', $budi->fresh()->predikat);

        // Bukan pembina, siswa, dan halaman admin.
        $this->actingAs($this->wali, 'guru')->get('/ekstrakurikuler/anggota/'.$pramuka->id)->assertForbidden();
        $this->actingAs($this->wali, 'guru')->post('/ekstrakurikuler/anggota/'.$pramuka->id, ['predikat' => [$budi->id => 'K']])->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get('/ekstrakurikuler/anggota/'.$pramuka->id)->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/ekstrakurikuler')->assertForbidden();

        // Jadwal ditutup: hanya bisa dilihat.
        DB::table('jadwal')->update(['status' => 'Disabled']);
        $this->actingAs($this->guru, 'guru')->get('/ekstrakurikuler/anggota/'.$pramuka->id)
            ->assertOk()->assertSee('Jadwal input nilai sedang ditutup')->assertDontSee('name="predikat['.$budi->id.']"', false);
        $this->actingAs($this->guru, 'guru')->post('/ekstrakurikuler/anggota/'.$pramuka->id, ['predikat' => [$budi->id => 'K']])->assertForbidden();
        $this->actingAs($this->guru, 'guru')->post('/ekstrakurikuler/anggota/'.$pramuka->id.'/tambah', ['siswa' => [self::SISWA_2]])->assertForbidden();
        $this->assertSame('B', $budi->fresh()->predikat);

        // Admin tetap bisa.
        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/anggota/'.$pramuka->id, ['predikat' => [$budi->id => 'SB']])->assertRedirect();
        $this->assertSame('SB', $budi->fresh()->predikat);
    }

    public function test_rapor_menampilkan_ekstrakurikuler_dan_tutup_semester_membekukannya(): void
    {
        $pramuka = $this->pramuka();
        $futsal = Ekstrakurikuler::create(['nama' => 'Futsal']);
        AnggotaEkskul::create(['id_ekskul' => $pramuka->id, 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'predikat' => 'SB', 'keterangan' => 'Aktif memimpin regu.']);
        AnggotaEkskul::create(['id_ekskul' => $futsal->id, 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'predikat' => 'C']);

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $data = app(RapotService::class)->kelasSekarang($siswa);
        // Kegiatan wajib dulu.
        $this->assertSame([['Pramuka', 'Sangat Baik'], ['Futsal', 'Cukup']], $data->ekskul->map(fn ($e) => [$e->nama, $e->predikat])->all());

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)->assertOk()->assertSeeInOrder(['Ekstrakurikuler', 'Pramuka', 'Sangat Baik', 'Aktif memimpin regu.']);
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)->assertOk()->assertSee('Pramuka');
        $html = view('rapot.cetak', $data->toView() + ['siswa' => $siswa, 'no' => 1])->render();
        $this->assertMatchesRegularExpression('/C\. EKSTRAKURIKULER.*Pramuka.*Sangat Baik.*Aktif memimpin regu\..*Futsal.*Cukup/s', $html);

        // Tutup semester: nama dibekukan, anggota yang dikunci tidak bisa diubah.
        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => 'KRK-000002', 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->tutupInputNilai();
        $this->actingAs($this->admin, 'user')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => 'KRK-000002', 'konfirmasi' => '1'])
            ->assertSessionHas('success');
        $pramuka->update(['nama' => 'Pramuka Baru']);

        $lama = app(RapotService::class)->semester($siswa, self::KURIKULUM);
        $this->assertSame(['Pramuka', 'Futsal'], $lama->ekskul->pluck('nama')->all());

        // Semester baru belum punya anggota; menambahkan memakai semester kelas sekarang.
        $this->assertSame(0, $this->actingAs($this->admin, 'user')->get('/ekstrakurikuler')->viewData('jumlah')[$pramuka->id] ?? 0);
        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/anggota/'.$pramuka->id.'/tambah', ['siswa' => [self::SISWA_1]])
            ->assertSessionHas('success', '1 siswa ditambahkan.');
        $this->assertSame(['KRK-000001', 'KRK-000002'], AnggotaEkskul::where('id_ekskul', $pramuka->id)->orderBy('id_kuri')->pluck('id_kuri')->all());
    }

    public function test_ekstrakurikuler_nonaktif_tidak_bisa_ditambah_anggota(): void
    {
        $pramuka = $this->pramuka(['aktif' => false]);

        $this->actingAs($this->admin, 'user')->post('/ekstrakurikuler/anggota/'.$pramuka->id.'/tambah', ['kelas' => self::KELAS])->assertStatus(422);
        $this->actingAs($this->guru, 'guru')->get('/ekskul-saya')->assertOk()->assertDontSee('Pramuka');
        $this->assertSame(0, AnggotaEkskul::count());
    }
}
