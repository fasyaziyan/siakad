<?php

namespace Tests\Feature;

use App\Models\Kokurikuler;
use App\Models\NilaiKokurikuler;
use App\Models\Siswa;
use App\Services\RapotService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Kokurikuler: kegiatan per semester, capaian per dimensi dan deskripsi di rapor. */
class KokurikulerTest extends TestCase
{
    private function kegiatan(array $data = []): Kokurikuler
    {
        $kegiatan = Kokurikuler::create($data + [
            'id_kuri' => self::KURIKULUM, 'nama' => 'Sekolah Hijau', 'tema' => 'Gaya hidup berkelanjutan',
            'id_koordinator' => self::GURU_MAPEL, 'dimensi' => ['kolaborasi', 'kreativitas', 'cinta_lingkungan'],
        ]);
        $kegiatan->kelas()->sync([self::KELAS]);

        return $kegiatan;
    }

    private function nilaiBudi(Kokurikuler $kegiatan): ?NilaiKokurikuler
    {
        return NilaiKokurikuler::where('id_kokurikuler', $kegiatan->id)->where('id_siswa', self::SISWA_1)->first();
    }

    public function test_deskripsi_otomatis_dari_capaian_tertinggi_dan_terendah(): void
    {
        $this->assertSame(
            'Ananda sangat berkembang dalam dimensi kolaborasi, kreativitas. Masih mulai berkembang dalam dimensi cinta lingkungan.',
            Kokurikuler::deskripsiOtomatis(['kolaborasi' => 'SAB', 'kreativitas' => 'SAB', 'cinta_lingkungan' => 'MB']),
        );
        $this->assertSame('Ananda berkembang sesuai harapan dalam dimensi kolaborasi.', Kokurikuler::deskripsiOtomatis(['kolaborasi' => 'BSH', 'kreativitas' => null]));
        $this->assertNull(Kokurikuler::deskripsiOtomatis([]));
    }

    public function test_panca_cinta_hanya_untuk_madrasah(): void
    {
        // Sekolah contoh adalah madrasah (Kemenag).
        $this->actingAs($this->admin, 'user')->get('/kokurikuler/create')->assertOk()
            ->assertSee('Penalaran Kritis')->assertSee('Cinta Tanah Air');

        $this->sekolah->update(['naungan' => 'kemendikdasmen']);
        $this->actingAs($this->admin, 'user')->get('/kokurikuler/create')->assertOk()
            ->assertSee('Penalaran Kritis')->assertDontSee('Cinta Tanah Air');
        $this->actingAs($this->admin, 'user')->post('/kokurikuler', [
            'nama' => 'Kegiatan', 'id_kuri' => self::KURIKULUM, 'kelas' => [self::KELAS], 'dimensi' => ['cinta_ilmu'],
        ])->assertSessionHasErrors(['dimensi.0' => 'Pilih dimensi dari daftar.']);
    }

    public function test_admin_menambah_dan_mengubah_kegiatan(): void
    {
        $this->actingAs($this->admin, 'user')->post('/kokurikuler', [
            'nama' => 'Sekolah Hijau', 'tema' => 'Lingkungan', 'id_kuri' => self::KURIKULUM, 'id_koordinator' => self::GURU_MAPEL,
            'kelas' => [self::KELAS], 'dimensi' => ['kreativitas', 'kolaborasi'],
        ])->assertSessionHasNoErrors()->assertRedirect('/kokurikuler');

        $kegiatan = Kokurikuler::sole();
        // Urutan dimensi mengikuti daftar resmi.
        $this->assertSame(['kreativitas', 'kolaborasi'], $kegiatan->dimensi);
        $this->assertSame([self::KELAS], $kegiatan->kelas->pluck('id_kelas')->all());

        $this->actingAs($this->admin, 'user')->get('/kokurikuler')->assertOk()->assertSee('Sekolah Hijau')->assertSee('VII-A');
        $this->actingAs($this->admin, 'user')->post('/kokurikuler', ['nama' => 'Kosong', 'id_kuri' => self::KURIKULUM])
            ->assertSessionHasErrors(['kelas' => 'Pilih minimal satu kelas.', 'dimensi' => 'Pilih minimal satu dimensi.']);

        $this->actingAs($this->admin, 'user')->post('/kokurikuler/update/'.$kegiatan->id, [
            'nama' => 'Sekolah Hijau 2', 'id_kuri' => self::KURIKULUM, 'id_koordinator' => '', 'kelas' => [self::KELAS], 'dimensi' => ['kesehatan'],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['Sekolah Hijau 2', null, ['kesehatan']], [$kegiatan->fresh()->nama, $kegiatan->fresh()->id_koordinator, $kegiatan->fresh()->dimensi]);
    }

    public function test_koordinator_mengisi_capaian_dan_deskripsi_tampil_di_rapor(): void
    {
        $kegiatan = $this->kegiatan();

        $this->actingAs($this->guru, 'guru')->get('/kokurikuler-saya')->assertOk()->assertSee('Sekolah Hijau');
        $this->actingAs($this->guru, 'guru')->get('/kokurikuler/nilai/'.$kegiatan->id)->assertOk()
            ->assertSee('2 peserta')->assertSee('name="capaian['.self::SISWA_1.'][kolaborasi]"', false);

        $this->actingAs($this->guru, 'guru')->post('/kokurikuler/nilai/'.$kegiatan->id, [
            'capaian' => [
                self::SISWA_1 => ['kolaborasi' => 'SAB', 'kreativitas' => 'BSH', 'cinta_lingkungan' => 'MB', 'bukan_dimensi' => 'SAB'],
                self::SISWA_2 => ['kolaborasi' => 'BSH'],
            ],
            'deskripsi' => [self::SISWA_1 => '', self::SISWA_2 => 'Siti memimpin kelompok penanaman pohon.'],
        ])->assertSessionHasNoErrors()->assertRedirect('/kokurikuler/nilai/'.$kegiatan->id);

        $budi = $this->nilaiBudi($kegiatan);
        $this->assertSame(['kolaborasi' => 'SAB', 'kreativitas' => 'BSH', 'cinta_lingkungan' => 'MB'], $budi->capaian);
        $this->assertNull($budi->deskripsi);
        $this->assertSame(self::KURIKULUM, $budi->id_kuri);

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $data = app(RapotService::class)->kelasSekarang($siswa);
        $this->assertSame([['Sekolah Hijau', 'Ananda sangat berkembang dalam dimensi kolaborasi. Masih mulai berkembang dalam dimensi cinta lingkungan.']],
            $data->kokurikuler->map(fn ($k) => [$k->nama, $k->deskripsi])->all());
        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_2)->assertOk()
            ->assertSeeInOrder(['Kokurikuler', 'Sekolah Hijau', 'Siti memimpin kelompok penanaman pohon.']);
        $html = view('rapot.cetak', $data->toView() + ['siswa' => $siswa, 'no' => 1])->render();
        $this->assertMatchesRegularExpression('/A\. INTRAKURIKULER.*B\. KOKURIKULER.*Sekolah Hijau.*sangat berkembang.*C\. EKSTRAKURIKULER/s', $html);

        // Semua capaian dan deskripsi dikosongkan: nilainya dihapus.
        $this->actingAs($this->guru, 'guru')->post('/kokurikuler/nilai/'.$kegiatan->id, ['capaian' => [self::SISWA_1 => ['kolaborasi' => '']]])->assertRedirect();
        $this->assertNull($this->nilaiBudi($kegiatan));

        $this->actingAs($this->guru, 'guru')->post('/kokurikuler/nilai/'.$kegiatan->id, ['capaian' => [self::SISWA_1 => ['kolaborasi' => 'X']]])
            ->assertSessionHasErrors('capaian.'.self::SISWA_1.'.kolaborasi');
    }

    public function test_hanya_koordinator_dan_saat_jadwal_aktif(): void
    {
        $kegiatan = $this->kegiatan();

        $this->actingAs($this->wali, 'guru')->get('/kokurikuler/nilai/'.$kegiatan->id)->assertForbidden();
        $this->actingAs($this->wali, 'guru')->post('/kokurikuler/nilai/'.$kegiatan->id, ['capaian' => [self::SISWA_1 => ['kolaborasi' => 'SAB']]])->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get('/kokurikuler/nilai/'.$kegiatan->id)->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/kokurikuler')->assertForbidden();

        DB::table('jadwal')->update(['status' => 'Disabled']);
        $this->actingAs($this->guru, 'guru')->get('/kokurikuler/nilai/'.$kegiatan->id)->assertOk()->assertSee('Jadwal input nilai sedang ditutup');
        $this->actingAs($this->guru, 'guru')->post('/kokurikuler/nilai/'.$kegiatan->id, ['capaian' => [self::SISWA_1 => ['kolaborasi' => 'SAB']]])->assertForbidden();
        $this->assertSame(0, NilaiKokurikuler::count());

        // Siswa di luar kelas peserta diabaikan.
        $this->actingAs($this->admin, 'user')->post('/kokurikuler/nilai/'.$kegiatan->id, ['capaian' => ['siswa-lain' => ['kolaborasi' => 'SAB']]])->assertRedirect();
        $this->assertSame(0, NilaiKokurikuler::count());
    }

    public function test_tutup_semester_membekukan_nama_dan_deskripsi(): void
    {
        $kegiatan = $this->kegiatan();
        NilaiKokurikuler::create(['id_kokurikuler' => $kegiatan->id, 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'capaian' => ['kolaborasi' => 'BSH']]);

        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => 'KRK-000002', 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->tutupInputNilai();
        $this->actingAs($this->admin, 'user')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => 'KRK-000002', 'konfirmasi' => '1'])
            ->assertSessionHas('success');

        $budi = $this->nilaiBudi($kegiatan);
        $this->assertSame(['Sekolah Hijau', 'Ananda berkembang sesuai harapan dalam dimensi kolaborasi.'], [$budi->snapshot_nama, $budi->deskripsi]);

        $kegiatan->update(['nama' => 'Nama Baru', 'dimensi' => ['kesehatan']]);
        $data = app(RapotService::class)->semester(Siswa::findOrFail(self::SISWA_1), self::KURIKULUM);
        $this->assertSame('Sekolah Hijau', $data->kokurikuler->first()->nama);

        // Kelas sudah pindah semester: kegiatan semester lalu tidak punya peserta lagi.
        $this->actingAs($this->admin, 'user')->get('/kokurikuler/nilai/'.$kegiatan->id)->assertOk()->assertSee('0 peserta');
        // Kegiatan yang sudah dinilai tidak bisa dihapus atau dipindah semester.
        $this->actingAs($this->admin, 'user')->postJson('/kokurikuler/delete/'.$kegiatan->id)->assertStatus(422);
        $this->actingAs($this->admin, 'user')->post('/kokurikuler/update/'.$kegiatan->id, [
            'nama' => 'Nama Baru', 'id_kuri' => 'KRK-000002', 'kelas' => [self::KELAS], 'dimensi' => ['kesehatan'],
        ])->assertSessionHasErrors(['id_kuri' => 'Semester tidak bisa diganti karena sudah ada siswa yang dinilai.']);
    }
}
