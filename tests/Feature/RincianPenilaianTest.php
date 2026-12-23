<?php

namespace Tests\Feature;

use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\Siswa;
use App\Models\TujuanPembelajaran;
use App\Services\RapotService;
use App\Services\RincianNilai;
use App\Support\Penilaian;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rincian penilaian guru: tujuan pembelajaran, nilai per tujuan, sumatif
 * akhir semester, nilai akhir dengan bobot sekolah, dan deskripsi capaian
 * otomatis atau tulisan guru di rapor.
 */
class RincianPenilaianTest extends TestCase
{
    private const TP_1 = 'Menentukan ide pokok teks eksposisi.';
    private const TP_2 = 'Menulis teks prosedur';

    private function tambahTujuan(string $teks)
    {
        return $this->actingAs($this->guru, 'guru')
            ->from('/rapot/mapel/'.self::MAPEL_BINDO)
            ->post('/rapot/mapel/'.self::MAPEL_BINDO.'/tujuan', ['baru' => $teks]);
    }

    /** @return array<int, int> id tujuan pembelajaran Bahasa Indonesia, urut */
    private function tujuan(): array
    {
        return TujuanPembelajaran::untuk(self::MAPEL_BINDO, self::KURIKULUM)->pluck('id')->all();
    }

    private function siapkanDuaTujuan(): array
    {
        $this->tambahTujuan(self::TP_1)->assertRedirect('/rapot/mapel/'.self::MAPEL_BINDO);
        $this->tambahTujuan(self::TP_2)->assertRedirect();

        return $this->tujuan();
    }

    private function simpanRincian(array $tp, array $sas, array $deskripsi = [])
    {
        return $this->actingAs($this->guru, 'guru')
            ->from('/rapot/mapel/'.self::MAPEL_BINDO)
            ->post('/rapot/mapel/create', [
                'id_mapel' => [self::MAPEL_BINDO],
                'id_siswa' => [self::SISWA_1, self::SISWA_2],
                'tp' => $tp,
                'sas' => $sas,
                'deskripsi' => $deskripsi,
            ]);
    }

    private function nilaiBindo(string $idSiswa): Nilai
    {
        return Nilai::where('id_mapel', self::MAPEL_BINDO)->where('id_siswa', $idSiswa)->sole();
    }

    // ---------------------------------------------------------------- hitungan

    public function test_nilai_akhir_dari_rata_rata_tujuan_dan_sumatif_akhir_semester(): void
    {
        $penilaian = Penilaian::dari(['bobot_tp' => 60]);

        $this->assertSame(82, $penilaian->nilaiAkhir(80.0, 85));  // 48 + 34
        $this->assertSame(80, $penilaian->nilaiAkhir(80.0, null));
        $this->assertSame(85, $penilaian->nilaiAkhir(null, 85));
        $this->assertNull($penilaian->nilaiAkhir(null, null));
        $this->assertSame(40, $penilaian->bobotSas());
        $this->assertSame(50, Penilaian::dari([])->bobotTp());
    }

    public function test_deskripsi_otomatis_dari_tujuan_tertinggi_dan_terendah(): void
    {
        $p = Penilaian::dari([]);

        $this->assertSame(
            'Menunjukkan penguasaan yang sangat baik dalam menentukan ide pokok teks eksposisi. Perlu bantuan dalam menulis teks prosedur.',
            RincianNilai::deskripsiOtomatis([[self::TP_1, 92], [self::TP_2, 60]], 75, $p),
        );
        $this->assertSame(
            'Menunjukkan penguasaan yang baik dalam menulis teks prosedur. Perlu peningkatan dalam menentukan ide pokok teks eksposisi.',
            RincianNilai::deskripsiOtomatis([[self::TP_1, 76], [self::TP_2, 80]], 75, $p),
        );
        // Satu tujuan di bawah kriteria; tujuan tanpa nilai diabaikan.
        $this->assertSame('Perlu bantuan dalam menulis teks prosedur.', RincianNilai::deskripsiOtomatis([[self::TP_1, null], [self::TP_2, 50]], 75, $p));
        $this->assertSame('Menunjukkan penguasaan yang baik dalam menulis teks prosedur.', RincianNilai::deskripsiOtomatis([[self::TP_2, 80]], 75, $p));
        $this->assertNull(RincianNilai::deskripsiOtomatis([[self::TP_1, null]], 75, $p));
    }

    public function test_admin_mengatur_bobot_nilai_akhir(): void
    {
        $this->actingAs($this->admin, 'user')->get('/pengaturan-penilaian')->assertOk()->assertSee('Bobot rata-rata nilai TP (%)');

        $this->actingAs($this->admin, 'user')->post('/pengaturan-penilaian', [
            'kriteria' => 75, 'predikat' => ['A' => 90, 'B' => 75, 'C' => 70], 'bobot_tp' => 70,
        ])->assertSessionHasNoErrors();
        $this->assertSame(70, Penilaian::untuk($this->sekolah->fresh())->bobotTp());

        $this->actingAs($this->admin, 'user')->post('/pengaturan-penilaian', [
            'kriteria' => 75, 'predikat' => ['A' => 90, 'B' => 75, 'C' => 70], 'bobot_tp' => 120,
        ])->assertSessionHasErrors(['bobot_tp' => 'Bobot harus 0 sampai 100.']);
    }

    // ---------------------------------------------------------------- guru

    public function test_tanpa_tujuan_pembelajaran_guru_mengisi_nilai_akhir_dan_deskripsi(): void
    {
        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertSee('Belum ada tujuan pembelajaran')
            ->assertSee('name="nilai[0]"', false)
            ->assertDontSee('name="sas[0]"', false)
            ->assertSee('name="deskripsi[0]"', false);

        $this->actingAs($this->guru, 'guru')->post('/rapot/mapel/create', [
            'id_mapel' => [self::MAPEL_BINDO],
            'id_siswa' => [self::SISWA_1, self::SISWA_2],
            'nilai' => [78, 88],
            'deskripsi' => ['Mampu membaca teks dengan lancar.', '  '],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame([78, 'Mampu membaca teks dengan lancar.'], [$this->nilaiBindo(self::SISWA_1)->nilai, $this->nilaiBindo(self::SISWA_1)->deskripsi]);
        $this->assertNull($this->nilaiBindo(self::SISWA_2)->deskripsi);

        $data = app(RapotService::class)->kelasSekarang(Siswa::findOrFail(self::SISWA_1));
        $this->assertSame('Mampu membaca teks dengan lancar.', $data->nilai->firstWhere('nama_mapel', 'Bahasa Indonesia')->deskripsi_capaian);
    }

    public function test_guru_menambah_mengubah_dan_menghapus_tujuan_pembelajaran(): void
    {
        [$tp1, $tp2] = $this->siapkanDuaTujuan();

        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertSee('Nilai akhir = rata-rata nilai TP × 50% + sumatif akhir semester × 50%.')
            ->assertSeeInOrder(['TP1', 'TP2', 'SAS', 'Nilai Akhir', 'Deskripsi Capaian'])
            ->assertSee('name="tp[0]['.$tp1.']"', false)
            ->assertSee('name="sas[1]"', false)
            ->assertDontSee('name="nilai[0]"', false);

        // Nilai akhir yang diisi langsung sebelum ada tujuan pembelajaran tetap.
        $this->assertSame(70, $this->nilaiBindo(self::SISWA_1)->nilai);

        $this->actingAs($this->guru, 'guru')->post('/rapot/mapel/'.self::MAPEL_BINDO.'/tujuan', [
            'tujuan' => [$tp1 => 'Menentukan gagasan utama', $tp2 => 'Diabaikan karena dihapus'],
            'hapus' => [$tp2],
        ])->assertRedirect('/rapot/mapel/'.self::MAPEL_BINDO);

        $this->assertSame(['Menentukan gagasan utama'], TujuanPembelajaran::pluck('deskripsi')->all());
    }

    public function test_simpan_rincian_menghitung_nilai_akhir_dan_deskripsi(): void
    {
        [$tp1, $tp2] = $this->siapkanDuaTujuan();
        Penilaian::simpan($this->sekolah, ['bobot_tp' => 60]);

        $this->simpanRincian(
            [[$tp1 => 92, $tp2 => 60], [$tp1 => 80, $tp2 => '']],
            [80, null],
            ['', 'Siti aktif berdiskusi.'],
        )->assertSessionHasNoErrors()->assertRedirect(route('raport.mapel'))
            ->assertSessionHas('success', 'Nilai Bahasa Indonesia disimpan: 2 siswa dinilai, 0 di bawah kriteria (75).');

        // Budi: rata-rata TP 76 × 60% + SAS 80 × 40% = 77,6 → 78. Siti: hanya TP1 (80).
        $budi = $this->nilaiBindo(self::SISWA_1);
        $this->assertSame([78, 80, null], [$budi->nilai, $budi->nilai_sas, $budi->deskripsi]);
        $siti = $this->nilaiBindo(self::SISWA_2);
        $this->assertSame([80, null, 'Siti aktif berdiskusi.'], [$siti->nilai, $siti->nilai_sas, $siti->deskripsi]);
        $this->assertSame([92, 60], NilaiTp::where('id_siswa', self::SISWA_1)->orderBy('id_tp')->pluck('nilai')->all());

        // Rapor: deskripsi otomatis untuk Budi, tulisan guru untuk Siti.
        $rapor = fn ($id) => app(RapotService::class)->kelasSekarang(Siswa::findOrFail($id))->nilai->firstWhere('nama_mapel', 'Bahasa Indonesia');
        $this->assertSame(78, $rapor(self::SISWA_1)->nilai);
        $this->assertSame(
            'Menunjukkan penguasaan yang sangat baik dalam menentukan ide pokok teks eksposisi. Perlu bantuan dalam menulis teks prosedur.',
            $rapor(self::SISWA_1)->deskripsi_capaian,
        );
        $this->assertSame('Siti aktif berdiskusi.', $rapor(self::SISWA_2)->deskripsi_capaian);

        // Halaman input menampilkan nilai akhir dan deskripsi otomatis sebagai petunjuk.
        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertSee('data-akhir>78<', false)
            ->assertSee('placeholder="Menunjukkan penguasaan yang sangat baik', false);
    }

    public function test_deskripsi_yang_sama_dengan_otomatis_tetap_otomatis(): void
    {
        [$tp1, $tp2] = $this->siapkanDuaTujuan();
        $otomatis = 'Menunjukkan penguasaan yang baik dalam menulis teks prosedur. Perlu peningkatan dalam menentukan ide pokok teks eksposisi.';

        $this->simpanRincian([[$tp1 => 76, $tp2 => 80], [$tp1 => 80, $tp2 => 80]], [80, 80], [$otomatis, ''])->assertSessionHasNoErrors();

        $this->assertNull($this->nilaiBindo(self::SISWA_1)->deskripsi);
    }

    public function test_menghapus_tujuan_menghitung_ulang_nilai_akhir(): void
    {
        [$tp1, $tp2] = $this->siapkanDuaTujuan();
        $this->simpanRincian([[$tp1 => 90, $tp2 => 50], [$tp1 => 80, $tp2 => 80]], [70, 80])->assertSessionHasNoErrors();
        $this->assertSame(70, $this->nilaiBindo(self::SISWA_1)->nilai); // (70 + 70) / 2

        $this->actingAs($this->guru, 'guru')->post('/rapot/mapel/'.self::MAPEL_BINDO.'/tujuan', ['hapus' => [$tp2]])->assertRedirect();

        $this->assertSame(80, $this->nilaiBindo(self::SISWA_1)->nilai); // (90 + 70) / 2
        $this->assertSame(0, NilaiTp::where('id_tp', $tp2)->count());
    }

    public function test_nilai_tujuan_di_luar_0_sampai_100_ditolak_per_kotak(): void
    {
        [$tp1, $tp2] = $this->siapkanDuaTujuan();

        $this->simpanRincian([[$tp1 => 101, $tp2 => 80], [$tp1 => 80, $tp2 => 80]], [80, 'x'])
            ->assertSessionHasErrors(['tp.0.'.$tp1 => 'Nilai harus 0 sampai 100.', 'sas.1' => 'Nilai harus angka bulat.']);

        $this->assertSame(70, $this->nilaiBindo(self::SISWA_1)->nilai, 'tidak ada yang tersimpan');
        $this->assertSame(0, NilaiTp::count());

        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()->assertSee('Nilai belum disimpan')->assertSee('value="101"', false);
    }

    public function test_paling_banyak_dua_belas_tujuan_dan_teks_dibatasi(): void
    {
        foreach (range(1, RincianNilai::MAKS_TUJUAN) as $n) {
            $this->tambahTujuan("Tujuan $n")->assertSessionHasNoErrors();
        }

        $this->tambahTujuan('Tujuan berlebih')->assertSessionHasErrors(['baru' => 'Paling banyak 12 tujuan pembelajaran per mapel.']);
        $this->tambahTujuan(str_repeat('a', 501))->assertSessionHasErrors('baru');
        $this->assertSame(12, TujuanPembelajaran::count());
    }

    public function test_hanya_guru_mapel_dan_saat_jadwal_aktif(): void
    {
        $this->actingAs($this->wali, 'guru')->post('/rapot/mapel/'.self::MAPEL_BINDO.'/tujuan', ['baru' => 'Bukan gurunya'])->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->post('/rapot/mapel/'.self::MAPEL_BINDO.'/tujuan', ['baru' => 'Siswa'])->assertForbidden();

        DB::table('jadwal')->update(['status' => 'Disabled']);
        $this->tambahTujuan('Di luar jadwal')->assertForbidden();

        $this->assertSame(0, TujuanPembelajaran::count());
    }

    public function test_tutup_semester_membekukan_deskripsi_otomatis(): void
    {
        [$tp1, $tp2] = $this->siapkanDuaTujuan();
        $this->simpanRincian([[$tp1 => 92, $tp2 => 60], [$tp1 => 80, $tp2 => 80]], [80, 80])->assertSessionHasNoErrors();

        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => 'KRK-000002', 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->tutupInputNilai();
        $this->actingAs($this->admin, 'user')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => 'KRK-000002', 'konfirmasi' => '1'])
            ->assertSessionHas('success');

        $beku = 'Menunjukkan penguasaan yang sangat baik dalam menentukan ide pokok teks eksposisi. Perlu bantuan dalam menulis teks prosedur.';
        $this->assertSame($beku, $this->nilaiBindo(self::SISWA_1)->deskripsi);

        // Tujuan pembelajaran semester lalu diubah: rapor yang dikunci tetap.
        TujuanPembelajaran::whereKey($tp1)->update(['deskripsi' => 'Teks lain']);
        $data = app(RapotService::class)->semester(Siswa::findOrFail(self::SISWA_1), self::KURIKULUM);
        $this->assertSame($beku, $data->nilai->firstWhere('nama_mapel', 'Bahasa Indonesia')->deskripsi_capaian);
    }

    public function test_cetak_rapor_menampilkan_nilai_akhir_dan_capaian_per_kelompok(): void
    {
        [$tp1, $tp2] = $this->siapkanDuaTujuan();
        $this->simpanRincian([[$tp1 => 92, $tp2 => 60], [$tp1 => 80, $tp2 => 80]], [80, 80])->assertSessionHasNoErrors();
        $agama = $this->mataPelajaranBaru('Akidah Akhlak', 'AA', 10);
        DB::table('mata_pelajaran')->where('id', $agama)->update(['kelompok' => 'agama']);
        DB::table('mapel')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_mapel' => 'MPL-000009', 'id_mata_pelajaran' => $agama, 'nama_mapel' => 'Akidah Akhlak',
            'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'id_mapel' => 'MPL-000009', 'nilai' => 88, 'deskripsi' => 'Hafal asmaul husna.', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $html = view('rapot.cetak', app(RapotService::class)->kelasSekarang($siswa)->toView() + ['siswa' => $siswa, 'no' => 1])->render();

        $this->assertStringContainsString('CAPAIAN KOMPETENSI', $html);
        $this->assertMatchesRegularExpression('/Agama.*Akidah Akhlak.*88.*Hafal asmaul husna\..*Umum.*Bahasa Indonesia.*78.*sangat baik dalam menentukan ide pokok.*Matematika.*80/s', $html);
    }
}
