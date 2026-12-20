<?php

namespace Tests\Feature;

use App\Models\Kurikulum;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\KunciRapot;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 4: penjaga dan bersih-bersih. Mapel yang sudah punya nilai tidak bisa
 * dihapus, kurikulum yang sudah dipakai tidak bisa diedit atau dihapus,
 * halaman nilai per mapel hanya menampilkan semester sekarang, dan baris
 * rapot kosong dihapus setelah diekspor ke CSV.
 */
class PenjagaDataTest extends TestCase
{
    private const KURIKULUM_LAMA = 'KRK-000000';
    private const KURIKULUM_BARU = 'KRK-000002';
    private const KELAS_LAIN = 'KLS-000002';
    private const MAPEL_BARU = 'MPL-000003';

    private function buatKurikulum(string $id, string $tahun, string $semester): void
    {
        $now = now();
        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => $id, 'tahun_ajaran' => $tahun, 'semester' => $semester,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function buatMapelBaru(): void
    {
        $now = now();
        DB::table('mapel')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_mapel' => self::MAPEL_BARU, 'nama_mapel' => 'Seni Budaya', 'id_guru' => self::GURU_MAPEL,
            'id_kelas' => self::KELAS, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function buatKelasLain(): void
    {
        $now = now();
        DB::table('kelas')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kelas' => self::KELAS_LAIN, 'nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT,
            'id_kuri' => self::KURIKULUM, 'id_wali' => self::GURU_MAPEL, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function hapus(string $url)
    {
        return $this->actingAs($this->admin, 'user')
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson($url, ['_method' => 'POST']);
    }

    // --- Hapus mapel ---

    public function test_mapel_yang_sudah_punya_nilai_tidak_bisa_dihapus(): void
    {
        $this->hapus('/mapel/delete/'.self::MAPEL_MTK)
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_contains($pesan, 'Matematika') && str_contains($pesan, '2 nilai'));

        $this->assertNotNull(Mapel::find(self::MAPEL_MTK));
        $this->assertSame(2, Nilai::where('id_mapel', self::MAPEL_MTK)->count());
        $this->assertSame(0, Nilai::whereNull('id_mapel')->count());
    }

    public function test_hapus_mapel_bernilai_tanpa_ajax_kembali_dengan_pesan(): void
    {
        $this->actingAs($this->admin, 'user')
            ->from('/mapel')
            ->post('/mapel/delete/'.self::MAPEL_MTK)
            ->assertRedirect('/mapel')
            ->assertSessionHas('gagal');

        $this->assertNotNull(Mapel::find(self::MAPEL_MTK));
    }

    public function test_mapel_dengan_nilai_di_semester_lama_juga_tidak_bisa_dihapus(): void
    {
        $this->buatMapelBaru();
        $this->buatKurikulum(self::KURIKULUM_LAMA, '2025/2026', 'Genap');
        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM_LAMA,
            'id_mapel' => self::MAPEL_BARU, 'nilai' => 60, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->hapus('/mapel/delete/'.self::MAPEL_BARU)->assertStatus(422);
        $this->assertNotNull(Mapel::find(self::MAPEL_BARU));
    }

    public function test_mapel_tanpa_nilai_terisi_bisa_dihapus_beserta_baris_kosongnya(): void
    {
        $this->buatMapelBaru();
        Nilai::siapkanBaris([self::SISWA_1, self::SISWA_2], [self::MAPEL_BARU], self::KURIKULUM, self::KELAS);
        $this->assertSame(2, Nilai::where('id_mapel', self::MAPEL_BARU)->whereNull('nilai')->count());

        $this->hapus('/mapel/delete/'.self::MAPEL_BARU)->assertOk();

        $this->assertNull(Mapel::find(self::MAPEL_BARU));
        $this->assertSame(0, Nilai::whereNull('id_mapel')->count(), 'tidak ada baris nilai yatim');
        $this->assertSame(4, Nilai::count(), 'nilai mapel lain tetap ada');
    }

    public function test_edit_mapel_dari_form_tidak_mengubah_id_mapel(): void
    {
        // Form edit tidak mengirim id_mapel (kolomnya disabled).
        $this->actingAs($this->admin, 'user')
            ->post('/mapel/update/'.self::MAPEL_MTK, [
                'nama_mapel' => 'Matematika Wajib', 'id_guru' => self::GURU_WALI, 'id_kelas' => self::KELAS,
            ])
            ->assertRedirect(route('mapel.index'));

        $this->assertSame('Matematika Wajib', Mapel::findOrFail(self::MAPEL_MTK)->nama_mapel);
        $this->assertSame(2, Nilai::where('id_mapel', self::MAPEL_MTK)->count());
    }

    // --- Edit dan hapus kurikulum ---

    public function test_kurikulum_yang_sudah_punya_nilai_tidak_bisa_diedit(): void
    {
        $this->actingAs($this->admin, 'user')
            ->from('/kurikulum/edit/'.self::KURIKULUM)
            ->post('/kurikulum/update/'.self::KURIKULUM, ['tahun_ajaran1' => '2027', 'tahun_ajaran2' => '2028', 'semester' => 'Genap'])
            ->assertRedirect('/kurikulum/edit/'.self::KURIKULUM)
            ->assertSessionHasErrors('semester');

        $kurikulum = Kurikulum::findOrFail(self::KURIKULUM);
        $this->assertSame('2026/2027', $kurikulum->tahun_ajaran);
        $this->assertSame('Ganjil', $kurikulum->semester);
    }

    public function test_simpan_kurikulum_terpakai_tanpa_perubahan_tetap_boleh(): void
    {
        $this->actingAs($this->admin, 'user')
            ->post('/kurikulum/update/'.self::KURIKULUM, ['tahun_ajaran1' => '2026', 'tahun_ajaran2' => '2027', 'semester' => 'Ganjil'])
            ->assertRedirect(route('kurikulum.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_kurikulum_dengan_rapot_terkunci_tanpa_nilai_juga_terkunci(): void
    {
        $this->buatKurikulum(self::KURIKULUM_LAMA, '2025/2026', 'Genap');
        $riwayat = RiwayatKelas::create([
            'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM_LAMA, 'id_kelas' => self::KELAS,
            'status' => RiwayatKelas::SELESAI, 'sumber' => 'input',
        ]);
        $this->assertFalse(Kurikulum::findOrFail(self::KURIKULUM_LAMA)->sudahDipakai());

        app(KunciRapot::class)->kunci($riwayat, 'Admin Sekolah');

        $this->assertTrue(Kurikulum::findOrFail(self::KURIKULUM_LAMA)->sudahDipakai());
    }

    public function test_kurikulum_baru_tanpa_nilai_bisa_diedit_dari_form(): void
    {
        $this->buatKurikulum(self::KURIKULUM_BARU, '2026/2027', 'Genap');

        // Form edit tidak mengirim id_kuri.
        $this->actingAs($this->admin, 'user')
            ->post('/kurikulum/update/'.self::KURIKULUM_BARU, ['tahun_ajaran1' => '2027', 'tahun_ajaran2' => '2028', 'semester' => 'Ganjil'])
            ->assertRedirect(route('kurikulum.index'))
            ->assertSessionHasNoErrors();

        $kurikulum = Kurikulum::findOrFail(self::KURIKULUM_BARU);
        $this->assertSame('2027/2028', $kurikulum->tahun_ajaran);
        $this->assertSame('Ganjil', $kurikulum->semester);
    }

    public function test_halaman_edit_kurikulum_terpakai_menampilkan_pesan_dan_tanpa_tombol_simpan(): void
    {
        $this->actingAs($this->admin, 'user')
            ->get('/kurikulum/edit/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('sudah dipakai untuk nilai atau rapot')
            ->assertDontSee('>Simpan</button>', false);

        $this->buatKurikulum(self::KURIKULUM_BARU, '2026/2027', 'Genap');
        $this->actingAs($this->admin, 'user')
            ->get('/kurikulum/edit/'.self::KURIKULUM_BARU)
            ->assertOk()
            ->assertDontSee('sudah dipakai untuk nilai atau rapot')
            ->assertSee('>Simpan</button>', false);
    }

    public function test_kurikulum_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $this->hapus('/kurikulum/delete/'.self::KURIKULUM)
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_contains($pesan, 'kelas') && str_contains($pesan, '4 nilai'));

        $this->assertNotNull(Kurikulum::find(self::KURIKULUM));
    }

    public function test_kurikulum_yang_hanya_punya_riwayat_tidak_bisa_dihapus(): void
    {
        $this->buatKurikulum(self::KURIKULUM_LAMA, '2025/2026', 'Genap');
        RiwayatKelas::create([
            'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM_LAMA, 'id_kelas' => self::KELAS,
            'status' => RiwayatKelas::SELESAI, 'sumber' => 'input',
        ]);

        $this->hapus('/kurikulum/delete/'.self::KURIKULUM_LAMA)->assertStatus(422);
        $this->assertNotNull(Kurikulum::find(self::KURIKULUM_LAMA));
    }

    public function test_kurikulum_yang_tidak_dipakai_bisa_dihapus(): void
    {
        $this->buatKurikulum(self::KURIKULUM_BARU, '2026/2027', 'Genap');

        $this->hapus('/kurikulum/delete/'.self::KURIKULUM_BARU)->assertOk();
        $this->assertNull(Kurikulum::find(self::KURIKULUM_BARU));
    }

    // --- Halaman nilai per mapel ---

    public function test_nilai_per_mapel_hanya_menampilkan_semester_sekarang(): void
    {
        // Mapel dan kelas yang sama pernah dipakai di semester lain.
        $this->buatKurikulum(self::KURIKULUM_LAMA, '2025/2026', 'Genap');
        foreach ([self::SISWA_1 => 55, self::SISWA_2 => 65] as $nisn => $angka) {
            DB::table('detnilai')->insert([
                'sekolah_id' => $this->sekolahId(), 'id_siswa' => $nisn, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM_LAMA,
                'id_mapel' => self::MAPEL_MTK, 'nilai' => $angka, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $response = $this->actingAs($this->admin, 'user')
            ->get('/nilai/mapel/detail/'.self::MAPEL_MTK)
            ->assertOk();

        $nilai = $response->viewData('nilai');
        $this->assertCount(2, $nilai, 'tiap siswa muncul sekali');
        $this->assertEqualsCanonicalizing([80, 90], $nilai->pluck('nilai')->map(fn ($n) => (int) $n)->all());
    }

    // --- Baris rapot kosong ---

    /** Riwayat semester sekarang untuk siswa contoh (data contoh tidak membuatnya). */
    private function isiRiwayat(): void
    {
        foreach (Siswa::all() as $siswa) {
            RiwayatKelas::catatSekarang($siswa);
        }
    }

    /** Siswa tambahan di kelas A, dengan riwayatnya. */
    private function siswaLain(string $nisn): string
    {
        $data = (array) DB::table('siswa')->where('id_siswa', self::SISWA_2)->first();
        DB::table('siswa')->insert(array_merge($data, ['sekolah_id' => $this->sekolahId(), 'id_siswa' => $nisn, 'nisn' => $nisn, 'email' => $nisn.'@siakad.test', 'nama' => 'Andi']));
        RiwayatKelas::catatSekarang(Siswa::findOrFail($nisn));

        return $nisn;
    }

    /** Baris rapot kosong untuk kelas lain di semester sekarang, seperti yang dulu dibuat saat halaman dibuka. */
    private function barisKosong(string $nisn, array $isi = []): int
    {
        if (! RiwayatKelas::where('id_siswa', $nisn)->exists()) {
            $this->isiRiwayat();
        }

        return DB::table('rapot')->insertGetId(array_merge([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => $nisn, 'id_kuri' => self::KURIKULUM, 'id_kelas' => self::KELAS_LAIN,
            'created_at' => now(), 'updated_at' => now(),
        ], $isi));
    }

    public function test_laporan_rapot_kosong_tidak_menghapus_apa_pun(): void
    {
        $this->buatKelasLain();
        $this->barisKosong(self::SISWA_1);
        $csv = sys_get_temp_dir().'/rapot-kosong-laporan-'.uniqid().'.csv';

        $this->artisan('siakad:rapot-kosong', ['--csv' => $csv])
            ->expectsOutputToContain('Ini hanya laporan')
            ->assertSuccessful();

        $this->assertSame(3, DB::table('rapot')->count());
        $this->assertFileExists($csv);
        $this->assertCount(2, file($csv), 'judul kolom + 1 baris');
        @unlink($csv);
    }

    public function test_rapot_kosong_diekspor_ke_csv_lalu_dihapus(): void
    {
        $this->buatKelasLain();
        $siswa3 = $this->siswaLain('0012345680');
        $kosong = $this->barisKosong(self::SISWA_1);
        $berisi = $this->barisKosong(self::SISWA_2, ['keterangan' => 'Catatan dari kelas B']);
        $bernilai = $this->barisKosong($siswa3);
        DB::table('mapel')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_mapel' => self::MAPEL_BARU, 'nama_mapel' => 'Matematika', 'id_guru' => self::GURU_MAPEL,
            'id_kelas' => self::KELAS_LAIN, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => $siswa3, 'id_kelas' => self::KELAS_LAIN, 'id_kuri' => self::KURIKULUM,
            'id_mapel' => self::MAPEL_BARU, 'nilai' => 70, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $csv = sys_get_temp_dir().'/rapot-kosong-'.uniqid().'.csv';
        $this->artisan('siakad:rapot-kosong', ['--jalankan' => true, '--csv' => $csv])
            ->expectsOutputToContain('1 baris rapot kosong dihapus')
            ->assertSuccessful();

        $this->assertNull(DB::table('rapot')->find($kosong));
        $this->assertNotNull(DB::table('rapot')->find($berisi), 'baris dengan catatan tidak dihapus');
        $this->assertNotNull(DB::table('rapot')->find($bernilai), 'baris dengan nilai di kelas itu tidak dihapus');
        $this->assertSame(2, DB::table('rapot')->where('id_kelas', self::KELAS)->count(), 'rapot di kelas riwayat tetap ada');

        $isi = array_map(fn ($l) => str_getcsv($l, escape: ''), file($csv, FILE_IGNORE_NEW_LINES));
        $this->assertCount(2, $isi);
        $baris = array_combine($isi[0], $isi[1]);
        $this->assertSame((string) $kosong, $baris['id']);
        $this->assertSame(self::SISWA_1, $baris['id_siswa']);
        $this->assertSame(self::KELAS_LAIN, $baris['id_kelas']);
        $this->assertSame(self::KELAS, $baris['kelas_riwayat']);
        @unlink($csv);
    }

    public function test_rapot_kosong_di_kelas_riwayat_sendiri_tidak_dihapus(): void
    {
        // Rapot semester sekarang yang belum diisi wali bukan sampah.
        DB::table('rapot')->where('id_siswa', self::SISWA_1)->update([
            'keterangan' => null, 'sakit' => null, 'izin' => null, 'alpa' => null,
        ]);
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->update(['nilai' => null]);
        $this->isiRiwayat();

        $this->artisan('siakad:rapot-kosong', ['--jalankan' => true])
            ->expectsOutputToContain('Tidak ada baris rapot kosong')
            ->assertSuccessful();

        $this->assertSame(2, DB::table('rapot')->count());
    }

    public function test_jalankan_tanpa_csv_menyimpan_salinan_di_storage(): void
    {
        $this->buatKelasLain();
        $this->barisKosong(self::SISWA_1);
        $folder = storage_path('app/rapot-kosong');
        $sebelum = glob($folder.'/*.csv') ?: [];

        $this->artisan('siakad:rapot-kosong', ['--jalankan' => true])->assertSuccessful();

        $baru = array_values(array_diff(glob($folder.'/*.csv') ?: [], $sebelum));
        $this->assertCount(1, $baru);
        $this->assertCount(2, file($baru[0]));
        $this->assertSame(2, DB::table('rapot')->count());
        @unlink($baru[0]);
    }

    public function test_rapot_kosong_butuh_riwayat_terisi(): void
    {
        DB::table('riwayat_kelas')->delete();

        $this->artisan('siakad:rapot-kosong')
            ->expectsOutputToContain('siakad:riwayat --jalankan')
            ->assertFailed();
    }
}
