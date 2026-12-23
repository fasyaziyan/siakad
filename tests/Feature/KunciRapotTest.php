<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\LogKunciRapot;
use App\Models\Nilai;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\KunciRapot;
use App\Services\RapotService;
use App\Support\Penilaian;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Fase 3: rapot dikunci di akhir semester (tutup semester), buka kunci oleh
 * admin untuk koreksi, kenaikan kelas, pindah kelas, dan perintah
 * siakad:kunci-rapot untuk semester lalu.
 */
class KunciRapotTest extends TestCase
{
    private const KURIKULUM_2 = 'KRK-000002';
    private const TINGKAT_8 = 'TKT-000002';
    private const KELAS_8 = 'KLS-000002';
    private const KELAS_7B = 'KLS-000003';

    /** Kurikulum baru (Genap) yang belum punya nilai. */
    private function buatSemesterBaru(): void
    {
        $now = now();
        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => self::KURIKULUM_2, 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function tutupSemester(): void
    {
        $this->buatSemesterBaru();
        $this->tutupInputNilai();
        $this->actingAs($this->admin, 'user')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => self::KURIKULUM_2, 'konfirmasi' => '1'])
            ->assertRedirect(route('semester.index'))
            ->assertSessionHas('success');
    }

    private function buatKelas(string $idKelas, string $nama, string $idTingkat, string $idKuri): void
    {
        $now = now();
        if ($idTingkat === self::TINGKAT_8 && ! DB::table('tingkat')->where('id_tingkat', $idTingkat)->exists()) {
            DB::table('tingkat')->insert(['sekolah_id' => $this->sekolahId(), 'id_tingkat' => $idTingkat, 'nama_tingkat' => 'VIII', 'created_at' => $now, 'updated_at' => $now]);
        }
        DB::table('kelas')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kelas' => $idKelas, 'nama_kelas' => $nama, 'id_tingkat' => $idTingkat,
            'id_kuri' => $idKuri, 'id_wali' => self::GURU_MAPEL, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    private function riwayat(string $nisn, string $idKuri): ?RiwayatKelas
    {
        return RiwayatKelas::where('id_siswa', $nisn)->where('id_kuri', $idKuri)->first();
    }

    /** Kunci rapot semester sekarang satu siswa (seperti yang terjadi saat tutup semester). */
    private function kunciSekarang(string $nisn): RiwayatKelas
    {
        $riwayat = RiwayatKelas::catatSekarang(Siswa::findOrFail($nisn));
        app(KunciRapot::class)->kunci($riwayat, 'Admin Sekolah');

        return $riwayat->fresh();
    }

    public function test_migration_menambah_kolom_kunci_dan_bisa_dibatalkan(): void
    {
        $this->assertTrue(Schema::hasColumn('rapot', 'kkm'));
        $this->assertTrue(Schema::hasColumn('detnilai', 'snapshot_nama_mapel'));
        $this->assertTrue(Schema::hasColumn('detnilai', 'snapshot_nip_guru'));
        $this->assertTrue(Schema::hasColumn('riwayat_kelas', 'dibuka_at'));
        $this->assertTrue(Schema::hasTable('log_kunci_rapot'));

        $migration = require database_path('migrations/2026_12_22_000000_add_kunci_rapot.php');
        $migration->down();

        $this->assertFalse(Schema::hasColumn('rapot', 'kkm'));
        $this->assertFalse(Schema::hasColumn('detnilai', 'snapshot_nama_mapel'));
        $this->assertFalse(Schema::hasTable('log_kunci_rapot'));
        $this->assertSame(4, DB::table('detnilai')->count(), 'data lama tidak ikut terhapus');
        $this->assertSame(2, DB::table('rapot')->count());

        $migration->up();
        $migration->up();
        $this->assertTrue(Schema::hasColumn('rapot', 'kkm'));
    }

    public function test_tutup_semester_mengunci_rapot_dan_memindahkan_kelas(): void
    {
        $this->tutupSemester();

        $this->assertSame(self::KURIKULUM_2, Kelas::findOrFail(self::KELAS)->id_kuri);
        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_1)->id_kelas, 'siswa tetap di kelasnya');

        foreach ([self::SISWA_1, self::SISWA_2] as $nisn) {
            $lama = $this->riwayat($nisn, self::KURIKULUM);
            $this->assertNotNull($lama->dikunci_at);
            $this->assertSame('Admin Sekolah', $lama->dikunci_oleh);
            $this->assertSame('A', $lama->nama_kelas);
            $this->assertSame('Wali Kelas', $lama->nama_wali);

            $baru = $this->riwayat($nisn, self::KURIKULUM_2);
            $this->assertNotNull($baru);
            $this->assertNull($baru->dikunci_at);
            $this->assertSame(self::KELAS, $baru->id_kelas);
        }

        $this->assertSame(['Matematika'], Nilai::where('id_mapel', self::MAPEL_MTK)->distinct()->pluck('snapshot_nama_mapel')->all());
        // NIP guru yang tercatat, bukan ID internalnya.
        $this->assertSame([self::NIP_GURU], Nilai::where('id_mapel', self::MAPEL_BINDO)->distinct()->pluck('snapshot_nip_guru')->all());
        $this->assertSame([75, 75], Rapot::where('id_kuri', self::KURIKULUM)->pluck('kkm')->all());
        $this->assertSame(2, LogKunciRapot::where('aksi', 'kunci')->where('id_kuri', self::KURIKULUM)->count());
    }

    public function test_tutup_semester_menyalin_kriteria_tiap_mata_pelajaran(): void
    {
        MataPelajaran::whereKey($this->mpMtk)->update(['kriteria' => 80]);

        $this->tutupSemester();

        $this->assertSame([80], Nilai::where('id_mapel', self::MAPEL_MTK)->distinct()->pluck('snapshot_kriteria')->all());
        $this->assertSame([75], Nilai::where('id_mapel', self::MAPEL_BINDO)->distinct()->pluck('snapshot_kriteria')->all());

        // Rapot yang dikunci sebelum ada kriteria per mapel memakai rapot.kkm.
        Nilai::where('id_kuri', self::KURIKULUM)->update(['snapshot_kriteria' => null]);
        Rapot::where('id_kuri', self::KURIKULUM)->update(['kkm' => 65]);
        $data = app(RapotService::class)->semester(Siswa::findOrFail(self::SISWA_1), self::KURIKULUM);
        $this->assertSame([65, 65], $data->nilai->pluck('kriteria')->all());
    }

    public function test_rapot_terkunci_tidak_berubah_saat_mapel_dan_kriteria_diubah(): void
    {
        $this->tutupSemester();

        DB::table('mapel')->where('id_mapel', self::MAPEL_MTK)->update(['nama_mapel' => 'Matematika Baru']);
        DB::table('mapel')->where('id_mapel', self::MAPEL_BINDO)->delete();
        DB::table('kelas')->where('id_kelas', self::KELAS)->update(['nama_kelas' => 'Z']);
        Penilaian::simpan($this->sekolah, ['kriteria' => 90]);
        MataPelajaran::whereKey($this->mpMtk)->update(['kriteria' => 85]);

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $data = app(RapotService::class)->semester($siswa, self::KURIKULUM);
        $this->assertSame(['Matematika', 'Bahasa Indonesia'], $data->nilai->pluck('nama_mapel')->sort()->reverse()->values()->all());
        $this->assertEquals(150, $data->total);
        // Kriteria tiap mapel disalin saat dikunci.
        $this->assertSame([75, 75], $data->nilai->pluck('kriteria')->all());
        $this->assertSame('A', $data->label['kelas']);

        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('Matematika')
            ->assertDontSee('Matematika Baru')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('VII - A');

        // Semester berjalan memakai data sekarang.
        $this->assertSame(90, app(RapotService::class)->kelasSekarang($siswa)->penilaian->kriteria());
    }

    public function test_tutup_semester_menolak_tujuan_yang_sudah_punya_nilai(): void
    {
        $this->buatSemesterBaru();
        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM_2,
            'id_mapel' => self::MAPEL_MTK, 'nilai' => 60, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->tutupInputNilai();
        $this->actingAs($this->admin, 'user')->from('/semester')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => self::KURIKULUM_2, 'konfirmasi' => '1'])
            ->assertRedirect('/semester')
            ->assertSessionHasErrors('tujuan');

        $this->actingAs($this->admin, 'user')->from('/semester')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => self::KURIKULUM, 'konfirmasi' => '1'])
            ->assertSessionHasErrors('tujuan');

        $this->assertSame(self::KURIKULUM, Kelas::findOrFail(self::KELAS)->id_kuri);
        $this->assertSame(0, RiwayatKelas::whereNotNull('dikunci_at')->count());
    }

    public function test_tutup_semester_butuh_konfirmasi(): void
    {
        $this->buatSemesterBaru();

        $this->actingAs($this->admin, 'user')->from('/semester')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => self::KURIKULUM_2])
            ->assertSessionHasErrors('konfirmasi');

        $this->assertSame(self::KURIKULUM, Kelas::findOrFail(self::KELAS)->id_kuri);
    }

    public function test_halaman_semester_menampilkan_semester_berjalan_dan_tujuan(): void
    {
        $this->buatSemesterBaru();

        $this->actingAs($this->admin, 'user')->get('/semester')
            ->assertOk()
            ->assertSee('Semester Ganjil 2026/2027')
            ->assertSee('Semester Genap 2026/2027 siap dipakai.');
    }

    public function test_guru_tidak_bisa_mengisi_nilai_rapot_yang_dikunci(): void
    {
        $this->kunciSekarang(self::SISWA_1);

        $this->actingAs($this->guru, 'guru')
            ->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertSee('(rapot dikunci)', false)
            ->assertDontSee('value="'.self::SISWA_1.'"', false)
            ->assertSee('value="'.self::SISWA_2.'"', false);

        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', [
                'id_siswa' => [self::SISWA_1, self::SISWA_2],
                'id_mapel' => [self::MAPEL_BINDO, self::MAPEL_BINDO],
                'nilai' => [10, 10],
            ])
            ->assertStatus(422);

        $this->assertSame(70, Nilai::where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_BINDO)->value('nilai'));
        $this->assertSame(85, Nilai::where('id_siswa', self::SISWA_2)->where('id_mapel', self::MAPEL_BINDO)->value('nilai'));

        // Siswa lain yang rapotnya belum dikunci tetap bisa diisi.
        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', ['id_siswa' => [self::SISWA_2], 'id_mapel' => [self::MAPEL_BINDO], 'nilai' => [99]])
            ->assertRedirect(route('raport.mapel'));
        $this->assertSame(99, Nilai::where('id_siswa', self::SISWA_2)->where('id_mapel', self::MAPEL_BINDO)->value('nilai'));
    }

    public function test_wali_tidak_bisa_mengubah_catatan_rapot_yang_dikunci(): void
    {
        $this->kunciSekarang(self::SISWA_1);

        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Rapot ini sudah dikunci')
            ->assertDontSee('simpan_ket');

        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', ['id_siswa' => self::SISWA_1, 'keterangan' => 'Diubah', 'sakit' => 5])
            ->assertStatus(422);

        $this->assertSame('Pertahankan prestasimu.', Rapot::where('id_siswa', self::SISWA_1)->value('keterangan'));
    }

    public function test_membuka_rapot_yang_dikunci_tidak_menambah_baris_nilai(): void
    {
        $this->kunciSekarang(self::SISWA_1);
        DB::table('mapel')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_mapel' => 'MPL-000009', 'nama_mapel' => 'IPA', 'id_guru' => self::GURU_MAPEL,
            'id_kelas' => self::KELAS, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)->assertOk()->assertDontSee('IPA');
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)->assertOk();

        $this->assertSame(2, Nilai::where('id_siswa', self::SISWA_1)->count());
    }

    public function test_admin_buka_kunci_koreksi_lalu_kunci_lagi(): void
    {
        $this->tutupSemester();
        $url = fn (string $aksi) => '/nilai/'.$aksi.'/'.self::SISWA_1.'?kuri='.self::KURIKULUM;
        $halaman = '/nilai/show/'.self::SISWA_1.'?kuri='.self::KURIKULUM;

        $this->actingAs($this->admin, 'user')->get($halaman)
            ->assertOk()
            ->assertSee('Rapot ini dikunci')
            ->assertSee('Buka kunci')
            ->assertDontSee('Simpan koreksi');

        $idMtk = Nilai::where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->value('id');
        $this->actingAs($this->admin, 'user')
            ->post($url('koreksi'), ['nilai' => [$idMtk => 10]])
            ->assertStatus(422);

        $this->actingAs($this->admin, 'user')->from($halaman)
            ->post($url('buka'), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');
        $this->assertNotNull($this->riwayat(self::SISWA_1, self::KURIKULUM)->dikunci_at);

        $this->actingAs($this->admin, 'user')
            ->post($url('buka'), ['alasan' => 'Salah input nilai Matematika'])
            ->assertRedirect($halaman);

        $riwayat = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertNull($riwayat->dikunci_at);
        $this->assertNotNull($riwayat->dibuka_at);
        $this->assertDatabaseHas('log_kunci_rapot', [
            'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'aksi' => 'buka',
            'alasan' => 'Salah input nilai Matematika', 'oleh' => 'Admin Sekolah',
        ]);
        $this->assertNotNull($this->riwayat(self::SISWA_2, self::KURIKULUM)->dikunci_at, 'rapot siswa lain tetap dikunci');

        $this->actingAs($this->admin, 'user')->get($halaman)
            ->assertOk()
            ->assertSee('Simpan koreksi')
            ->assertSee('Salah input nilai Matematika');

        // Baris nilai siswa lain tidak bisa diselipkan.
        $idSiti = Nilai::where('id_siswa', self::SISWA_2)->where('id_mapel', self::MAPEL_MTK)->value('id');
        $this->actingAs($this->admin, 'user')
            ->post($url('koreksi'), ['nilai' => [$idSiti => 10]])
            ->assertStatus(422);
        $this->assertSame(90, Nilai::whereKey($idSiti)->value('nilai'));

        $this->actingAs($this->admin, 'user')
            ->post($url('koreksi'), ['nilai' => [$idMtk => 95], 'keterangan' => 'Sudah dikoreksi', 'sakit' => 2, 'izin' => 0, 'alpa' => 0])
            ->assertRedirect($halaman);
        $this->assertSame(95, Nilai::whereKey($idMtk)->value('nilai'));
        $rapot = Rapot::where('id_siswa', self::SISWA_1)->where('id_kuri', self::KURIKULUM)->first();
        $this->assertSame('Sudah dikoreksi', $rapot->keterangan);
        $this->assertSame(75, $rapot->kkm, 'KKM yang dibekukan tetap');

        $this->actingAs($this->admin, 'user')->post($url('kunci'))->assertRedirect($halaman);
        $this->assertNotNull($this->riwayat(self::SISWA_1, self::KURIKULUM)->dikunci_at);
        $this->assertNull($this->riwayat(self::SISWA_1, self::KURIKULUM)->dibuka_at);

        $this->actingAs($this->admin, 'user')
            ->post($url('koreksi'), ['nilai' => [$idMtk => 50]])
            ->assertStatus(422);
        $this->assertSame(95, Nilai::whereKey($idMtk)->value('nilai'));
    }

    public function test_perintah_kunci_rapot_mengunci_semester_lalu_saja(): void
    {
        // Semester lalu yang lewat sebelum fitur kunci ada (kurikulum kelas diganti langsung).
        $this->buatSemesterBaru();
        $kelas = Kelas::findOrFail(self::KELAS);
        $kelas->id_kuri = self::KURIKULUM_2;
        $kelas->save();
        $this->assertSame(0, RiwayatKelas::whereNotNull('dikunci_at')->count());

        $this->artisan('siakad:kunci-rapot')
            ->expectsOutputToContain('Ini hanya laporan')
            ->assertSuccessful();
        $this->assertSame(0, RiwayatKelas::whereNotNull('dikunci_at')->count());
        $this->assertNull(Rapot::where('id_siswa', self::SISWA_1)->value('kkm'));

        // Rapot yang dibuka admin tidak ikut dikunci.
        app(KunciRapot::class)->kunci($this->riwayat(self::SISWA_2, self::KURIKULUM), 'Admin Sekolah');
        app(KunciRapot::class)->buka($this->riwayat(self::SISWA_2, self::KURIKULUM), 'Admin Sekolah', 'Koreksi');

        $this->artisan('siakad:kunci-rapot --jalankan')
            ->expectsOutputToContain('1 rapot dikunci')
            ->assertSuccessful();

        $this->assertNotNull($this->riwayat(self::SISWA_1, self::KURIKULUM)->dikunci_at);
        $this->assertNull($this->riwayat(self::SISWA_2, self::KURIKULUM)->dikunci_at);
        $this->assertNull($this->riwayat(self::SISWA_1, self::KURIKULUM_2)->dikunci_at, 'semester berjalan tidak dikunci');
        $this->assertSame(75, Rapot::where('id_siswa', self::SISWA_1)->where('id_kuri', self::KURIKULUM)->value('kkm'));
        $this->assertSame('Matematika', Nilai::where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->value('snapshot_nama_mapel'));

        $this->artisan('siakad:kunci-rapot --jalankan')
            ->expectsOutputToContain('0 rapot dikunci')
            ->assertSuccessful();
    }

    public function test_mengunci_tidak_mengubah_updated_at_nilai(): void
    {
        DB::table('detnilai')->update(['updated_at' => '2026-01-01 00:00:00']);

        $this->kunciSekarang(self::SISWA_1);

        $this->assertSame(['2026-01-01 00:00:00'], Nilai::where('id_siswa', self::SISWA_1)->toBase()->distinct()->pluck('updated_at')->all());
    }

    public function test_siswa_tanpa_nilai_dikunci_tanpa_membuat_baris_rapot(): void
    {
        DB::table('rapot')->where('id_siswa', self::SISWA_1)->delete();
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->delete();

        $this->kunciSekarang(self::SISWA_1);

        $this->assertSame(0, Rapot::where('id_siswa', self::SISWA_1)->count());
    }

    public function test_pindah_kelas_hanya_ke_kelas_di_semester_yang_sama(): void
    {
        $this->buatKelas(self::KELAS_7B, 'B', self::TINGKAT, self::KURIKULUM);
        $this->buatSemesterBaru();
        $this->buatKelas(self::KELAS_8, 'A', self::TINGKAT_8, self::KURIKULUM_2);

        $this->actingAs($this->admin, 'user')->get('/siswa/pindah/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('VII - B')
            ->assertDontSee('VIII - A')
            ->assertSee('sudah punya 2 nilai');

        $this->actingAs($this->admin, 'user')->from('/siswa/pindah/'.self::SISWA_1)
            ->post('/siswa/pindah/'.self::SISWA_1, ['id_kelas' => self::KELAS_8])
            ->assertSessionHasErrors('id_kelas');
        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_1)->id_kelas);

        $this->actingAs($this->admin, 'user')
            ->post('/siswa/pindah/'.self::SISWA_1, ['id_kelas' => self::KELAS_7B])
            ->assertRedirect(route('siswa.index'));
        $this->assertSame(self::KELAS_7B, Siswa::findOrFail(self::SISWA_1)->id_kelas);
        $this->assertSame(self::KELAS_7B, $this->riwayat(self::SISWA_1, self::KURIKULUM)->id_kelas);
    }

    public function test_pindah_kelas_ditolak_kalau_rapot_dikunci(): void
    {
        $this->buatKelas(self::KELAS_7B, 'B', self::TINGKAT, self::KURIKULUM);
        $this->kunciSekarang(self::SISWA_1);

        $this->actingAs($this->admin, 'user')->from('/siswa/pindah/'.self::SISWA_1)
            ->post('/siswa/pindah/'.self::SISWA_1, ['id_kelas' => self::KELAS_7B])
            ->assertSessionHasErrors('id_kelas');
        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_1)->id_kelas);
    }

    public function test_edit_siswa_tidak_lagi_mengubah_kelas(): void
    {
        $this->buatKelas(self::KELAS_7B, 'B', self::TINGKAT, self::KURIKULUM);

        $this->actingAs($this->admin, 'user')->get('/siswa/edit/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Pindah kelas')
            ->assertDontSee('name="id_kelas"', false);

        $this->actingAs($this->admin, 'user')->post('/siswa/update/'.self::SISWA_1, [
            'nisn' => self::NISN_1, 'nama' => 'Budi Santoso', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-05-01', 'nama_ayah' => 'Ayah Budi', 'nama_ibu' => 'Ibu Budi', 'alamat' => 'Jl. Merdeka No. 1',
            'telepon' => '081234567890', 'agama' => 'Islam', 'email' => 'budi@siakad.test', 'id_kelas' => self::KELAS_7B,
        ])->assertRedirect(route('siswa.index'));

        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_1)->id_kelas);
    }

    public function test_kenaikan_kelas_setelah_tutup_semester(): void
    {
        $this->tutupSemester();
        $this->buatKelas(self::KELAS_8, 'A', self::TINGKAT_8, self::KURIKULUM_2);

        $this->actingAs($this->admin, 'user')->get('/semester/kenaikan?kelas='.self::KELAS)
            ->assertOk()
            ->assertSee('Budi Santoso')
            // Nama semester tanpa spasi sebelum tanda kurung tutup.
            ->assertSee('(2026/2027 Genap).', false)
            ->assertSee('Naik ke VIII - A')
            ->assertSee('tujuan naik', false);

        $this->actingAs($this->admin, 'user')
            ->post('/semester/kenaikan', ['kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => self::KELAS_8, self::SISWA_2 => 'tetap']])
            ->assertRedirect(route('semester.kenaikan', ['kelas' => self::KELAS]))
            ->assertSessionHas('success', '1 siswa dipindahkan.');

        $this->assertSame(self::KELAS_8, Siswa::findOrFail(self::SISWA_1)->id_kelas);
        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_2)->id_kelas);
        $this->assertSame(self::KELAS_8, $this->riwayat(self::SISWA_1, self::KURIKULUM_2)->id_kelas);

        $lama = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertSame(self::KELAS, $lama->id_kelas, 'semester lalu tetap di kelas lama');
        $this->assertNotNull($lama->dikunci_at);

        $this->actingAs(Siswa::findOrFail(self::SISWA_1), 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('VII - A')
            ->assertSee('Matematika');
    }

    public function test_kenaikan_kelas_ditolak_untuk_siswa_yang_sudah_punya_nilai_di_semester_ini(): void
    {
        $this->tutupSemester();
        $this->buatKelas(self::KELAS_8, 'A', self::TINGKAT_8, self::KURIKULUM_2);
        DB::table('detnilai')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_2, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM_2,
            'id_mapel' => self::MAPEL_MTK, 'nilai' => 80, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'user')->from('/semester/kenaikan?kelas='.self::KELAS)
            ->post('/semester/kenaikan', ['kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => self::KELAS_8, self::SISWA_2 => self::KELAS_8]])
            ->assertSessionHasErrors('tujuan');

        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_1)->id_kelas, 'tidak ada yang dipindah kalau ada yang ditolak');
        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_2)->id_kelas);
    }

    public function test_kenaikan_kelas_hanya_ke_kelas_di_semester_yang_sama(): void
    {
        $this->buatSemesterBaru();
        $this->buatKelas(self::KELAS_8, 'A', self::TINGKAT_8, self::KURIKULUM_2);
        DB::table('detnilai')->update(['nilai' => null]);

        $this->actingAs($this->admin, 'user')->from('/semester/kenaikan')
            ->post('/semester/kenaikan', ['kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => self::KELAS_8]])
            ->assertSessionHasErrors('tujuan');

        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_1)->id_kelas);
    }

    public function test_edit_kelas_tidak_bisa_ganti_semester_kalau_sudah_ada_nilai(): void
    {
        $this->buatSemesterBaru();
        $form = [
            'id_kelas' => self::KELAS, 'nama_kelas' => 'A', 'id_wali' => self::GURU_WALI,
            'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM_2,
        ];

        $this->actingAs($this->admin, 'user')->get('/kelas/edit/'.self::KELAS)
            ->assertOk()
            ->assertSee('Kelas ini sudah punya nilai');

        $this->actingAs($this->admin, 'user')->from('/kelas/edit/'.self::KELAS)
            ->post('/kelas/update/'.self::KELAS, $form)
            ->assertSessionHasErrors('id_kuri');
        $this->assertSame(self::KURIKULUM, Kelas::findOrFail(self::KELAS)->id_kuri);

        // Nama kelas tetap bisa diubah.
        $this->actingAs($this->admin, 'user')
            ->post('/kelas/update/'.self::KELAS, ['id_kuri' => self::KURIKULUM] + $form)
            ->assertRedirect(route('kelas.index'));

        // Tanpa nilai yang terisi, semester boleh diganti.
        DB::table('detnilai')->update(['nilai' => null]);
        $this->actingAs($this->admin, 'user')
            ->post('/kelas/update/'.self::KELAS, $form)
            ->assertRedirect(route('kelas.index'));
        $this->assertSame(self::KURIKULUM_2, Kelas::findOrFail(self::KELAS)->id_kuri);
    }
}
