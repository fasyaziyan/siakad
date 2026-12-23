<?php

namespace Tests\Feature;

use App\Models\LogKunciRapot;
use App\Models\Nilai;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\StatusSiswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\PengaturanRapor;
use Tests\TestCase;

/**
 * Siswa lulus dan keluar: dicatat dari halaman Lulus/Keluar per siswa atau
 * dari kenaikan kelas, hilang dari daftar dan input semester berjalan, tidak
 * bisa login, tapi rapot lamanya tetap bisa dibuka admin dan wali kelas
 * terakhirnya. Bisa dibatalkan.
 */
class LulusKeluarTest extends TestCase
{
    private const KURIKULUM_2 = 'KRK-000002';
    private const KELAS_LAIN = 'KLS-000003';

    private function tutupSemester(): void
    {
        $now = now();
        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => self::KURIKULUM_2, 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->tutupInputNilai();
        $this->actingAs($this->admin, 'user')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => self::KURIKULUM_2, 'konfirmasi' => '1'])
            ->assertSessionHas('success');
    }

    private function riwayat(string $nisn, string $idKuri): ?RiwayatKelas
    {
        return RiwayatKelas::where('id_siswa', $nisn)->where('id_kuri', $idKuri)->first();
    }

    private function catat(string $nisn, string $status, ?string $keterangan = null)
    {
        return $this->actingAs($this->admin, 'user')->post('/siswa/status/'.$nisn, [
            'status' => $status,
            'tanggal_keluar' => '2026-12-19',
            'keterangan_keluar' => $keterangan,
        ]);
    }

    private function daftarSiswa(string $url): array
    {
        return collect($this->actingAs($this->admin, 'user')->getJson($url, $this->ajaxHeaders())->assertOk()->json('data'))
            ->pluck('nama')->all();
    }

    public function test_migration_menambah_status_dan_siswa_lama_aktif(): void
    {
        $this->assertTrue(Schema::hasColumn('siswa', 'status'));
        $this->assertTrue(Schema::hasColumn('siswa', 'tanggal_keluar'));
        $this->assertTrue(Schema::hasColumn('siswa', 'keterangan_keluar'));

        // Data contoh dimasukkan tanpa kolom status: default kolom membuatnya aktif.
        $this->assertSame(['aktif', 'aktif'], DB::table('siswa')->orderBy('id_siswa')->pluck('status')->all());
        $this->assertTrue(Siswa::findOrFail(self::SISWA_1)->isAktif());

        $migration = require database_path('migrations/2026_12_23_000000_add_status_siswa.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('siswa', 'status'));
        $this->assertSame(2, DB::table('siswa')->count());
        $migration->up();
        $migration->up();
        $this->assertSame(['aktif', 'aktif'], DB::table('siswa')->orderBy('id_siswa')->pluck('status')->all());
    }

    public function test_admin_mencatat_siswa_keluar_dan_rapot_semester_ini_dikunci(): void
    {
        $this->actingAs($this->admin, 'user')->get('/siswa/status/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Rapot semester ini sudah ada isinya');

        $this->catat(self::SISWA_1, 'keluar', 'Pindah ke SMP Negeri 2 Kediri')
            ->assertRedirect(route('siswa.index'))
            ->assertSessionHas('edit', 'Budi Santoso dicatat keluar.');

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $this->assertSame('keluar', $siswa->status);
        $this->assertSame('2026-12-19', $siswa->tanggal_keluar->format('Y-m-d'));
        $this->assertSame('Pindah ke SMP Negeri 2 Kediri', $siswa->keterangan_keluar);
        $this->assertSame(self::KELAS, $siswa->id_kelas, 'kelas terakhir tetap disimpan');

        $riwayat = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertNotNull($riwayat->dikunci_at);
        $this->assertSame(RiwayatKelas::SELESAI, $riwayat->status);
        $this->assertSame(self::GURU_WALI, $riwayat->id_wali);
        $this->assertSame('Keluar', LogKunciRapot::where('id_siswa', self::SISWA_1)->value('alasan'));
        $this->assertSame(2, Nilai::where('id_siswa', self::SISWA_1)->whereNotNull('nilai')->count(), 'nilai tetap ada');

        // Siswa lain tidak berubah.
        $this->assertTrue(Siswa::findOrFail(self::SISWA_2)->isAktif());
    }

    public function test_keluar_butuh_keterangan_lulus_tidak(): void
    {
        $this->catat(self::SISWA_1, 'keluar')->assertSessionHasErrors('keterangan_keluar');
        $this->assertTrue(Siswa::findOrFail(self::SISWA_1)->isAktif());

        $this->catat(self::SISWA_1, 'pindah')->assertSessionHasErrors('status');
        $this->assertTrue(Siswa::findOrFail(self::SISWA_1)->isAktif());

        $this->catat(self::SISWA_1, 'lulus')->assertSessionHasNoErrors();
        $this->assertSame('lulus', Siswa::findOrFail(self::SISWA_1)->status);

        // Tidak bisa dicatat dua kali.
        $this->catat(self::SISWA_1, 'keluar', 'Salah')->assertSessionHasErrors('status');
        $this->assertSame('lulus', Siswa::findOrFail(self::SISWA_1)->status);
    }

    public function test_daftar_siswa_admin_bisa_difilter_per_status(): void
    {
        $this->catat(self::SISWA_1, 'lulus');

        $this->assertSame(['Siti Aminah'], $this->daftarSiswa('/siswa'));
        $this->assertSame(['Siti Aminah'], $this->daftarSiswa('/siswa?status=aktif'));
        $this->assertSame(['Budi Santoso'], $this->daftarSiswa('/siswa?status=lulus'));
        $this->assertSame([], $this->daftarSiswa('/siswa?status=keluar'));
        $this->assertEqualsCanonicalizing(['Budi Santoso', 'Siti Aminah'], $this->daftarSiswa('/siswa?status=semua'));
        $this->assertSame(['Siti Aminah'], $this->daftarSiswa('/siswa?status=ngawur'));

        // Menu rapot admin memakai filter yang sama.
        $this->assertSame(['Siti Aminah'], $this->daftarSiswa('/nilai/show'));
        $this->assertSame(['Budi Santoso'], $this->daftarSiswa('/nilai/show?status=lulus'));

        $json = $this->actingAs($this->admin, 'user')->getJson('/siswa?status=lulus', $this->ajaxHeaders())->json('data.0');
        $this->assertSame('lulus', $json['status']);
    }

    public function test_siswa_keluar_tidak_muncul_di_kelas_input_nilai_dan_daftar_perhatian(): void
    {
        $this->catat(self::SISWA_1, 'keluar', 'Pindah sekolah');

        // Input nilai guru.
        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');

        $this->actingAs($this->guru, 'guru')->post('/rapot/mapel/create', [
            'id_mapel' => [self::MAPEL_BINDO],
            'id_siswa' => [self::SISWA_1],
            'nilai' => [99],
        ])->assertStatus(422);
        $this->assertSame(70, (int) Nilai::where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_BINDO)->value('nilai'));

        // Daftar siswa wali kelas.
        $wali = collect($this->actingAs($this->wali, 'guru')->getJson('/wali/'.self::KELAS, $this->ajaxHeaders())->json('data'))
            ->pluck('nama')->all();
        $this->assertSame(['Siti Aminah'], $wali);

        // Siswa perlu perhatian, detail kelas dan nilai per mapel admin. Budi
        // (70 di Bahasa Indonesia) sudah keluar; Siti diberi nilai kurang.
        Nilai::where('id_siswa', self::SISWA_2)->where('id_mapel', self::MAPEL_MTK)->update(['nilai' => 50]);
        $perhatian = $this->actingAs($this->admin, 'user')->get('/dashboard/perhatian?id_kelas='.self::KELAS)->json();
        $this->assertSame(['Siti Aminah'], array_column($perhatian, 'nama'));
        $this->actingAs($this->admin, 'user')->get('/kelas/show/'.self::KELAS)
            ->assertOk()->assertSee('Siti Aminah')->assertDontSee('Budi Santoso');
        $this->actingAs($this->admin, 'user')->get('/nilai/mapel/detail/'.self::MAPEL_MTK)
            ->assertOk()->assertSee('Siti Aminah')->assertDontSee('Budi Santoso');

        // Kenaikan kelas hanya untuk siswa aktif.
        $this->actingAs($this->admin, 'user')->get('/semester/kenaikan?kelas='.self::KELAS)
            ->assertOk()->assertSee('Siti Aminah')->assertDontSee('Budi Santoso');
    }

    public function test_siswa_lulus_tidak_bisa_login_dan_sesinya_ditutup_kalau_sekolah_tidak_memberi_akses_rapor(): void
    {
        // Akses rapor setelah lulus dimatikan sekolah (lihat AksesRaporLulusTest).
        PengaturanRapor::simpan($this->sekolah, ['akses_lulus' => 0]);

        // Sesi yang masih terbuka saat dicatat lulus.
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot')->assertOk();

        app(StatusSiswa::class)->keluarkan($siswa, Siswa::LULUS, '2026-12-19', null, 'Admin');

        $this->actingAs(Siswa::findOrFail(self::SISWA_1), 'siswa')->get('/siswa/rapot')
            ->assertRedirect('/')
            ->assertSessionHas('nonaktif');
        $this->assertGuest('siswa');

        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/')
            ->assertSessionHas('nonaktif');
        $this->assertGuest('siswa');

        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => 'salah'])
            ->assertRedirect('/')
            ->assertSessionHas('error');

        // Siswa aktif tetap bisa login.
        $this->post('/postlogin', ['email' => 'siti@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard2');
        $this->assertAuthenticated('siswa');
    }

    public function test_admin_tetap_bisa_membuka_dan_mencetak_rapot_siswa_lulus(): void
    {
        $this->catat(self::SISWA_1, 'lulus');
        $baris = Nilai::count() + Rapot::count();

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Budi Santoso sudah lulus pada 19-12-2026', false)
            ->assertSee('Matematika')
            ->assertSee('Pertahankan prestasimu.');

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1.'?kuri='.self::KURIKULUM)->assertOk();
        $this->assertSame($baris, Nilai::count() + Rapot::count(), 'membuka rapot tidak menambah baris');

        // Admin bisa membuka kunci untuk koreksi, lalu mengoreksi nilainya.
        $this->actingAs($this->admin, 'user')
            ->post('/nilai/buka/'.self::SISWA_1, ['alasan' => 'Salah input'])
            ->assertSessionHas('success');
        $this->assertTrue($this->riwayat(self::SISWA_1, self::KURIKULUM)->dibuka());
        $id = Nilai::where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->value('id');
        $this->actingAs($this->admin, 'user')
            ->post('/nilai/koreksi/'.self::SISWA_1.'?kuri='.self::KURIKULUM, ['nilai' => [$id => 88]])
            ->assertSessionHas('success');
        $this->assertSame(88, (int) Nilai::whereKey($id)->value('nilai'));
    }

    public function test_wali_kelas_terakhir_tetap_bisa_membuka_rapot_siswa_lulus(): void
    {
        $this->tutupSemester();
        $this->actingAs($this->admin, 'user')
            ->post('/semester/kenaikan', ['kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => 'lulus', self::SISWA_2 => 'tetap']])
            ->assertSessionHas('success', '0 siswa dipindahkan. 1 siswa dicatat lulus.');

        // Tahun berikutnya kelas itu dipegang guru lain; wali lama memegang kelas lain.
        DB::table('kelas')->where('id_kelas', self::KELAS)->update(['id_wali' => self::GURU_MAPEL]);
        DB::table('kelas')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kelas' => self::KELAS_LAIN, 'nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT,
            'id_kuri' => self::KURIKULUM_2, 'id_wali' => self::GURU_WALI, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->wali, 'guru')->get('/wali')
            ->assertOk()
            ->assertSee('Siswa lulus atau keluar')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah');

        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Matematika')
            ->assertSee('hanya bisa dilihat dan dicetak');
        $this->actingAs($this->wali, 'guru')->get('/wali/cetak/'.self::SISWA_1)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Catatan tidak bisa diubah lagi, walaupun input nilai semester baru dibuka.
        DB::table('jadwal')->update(['status' => 'Active']);
        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', ['id_siswa' => self::SISWA_1, 'keterangan' => 'Baru', 'sakit' => 0, 'izin' => 0, 'alpa' => 0])
            ->assertStatus(422);
        $this->assertSame('Pertahankan prestasimu.', Rapot::where('id_siswa', self::SISWA_1)->value('keterangan'));

        // Wali kelas itu sekarang tidak ikut membuka rapot siswa yang sudah lulus.
        $this->actingAs($this->guru, 'guru')->get('/wali/rapot/'.self::SISWA_1)->assertForbidden();
        $this->actingAs($this->guru, 'guru')->get('/wali')->assertOk()->assertDontSee('Budi Santoso');
    }

    public function test_lulus_dari_kenaikan_kelas_menghapus_semester_baru_yang_kosong(): void
    {
        $this->tutupSemester();

        // Membuka rapot semester baru membuat baris nilai dan rapot kosong.
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)->assertOk();
        $this->assertNotNull($this->riwayat(self::SISWA_1, self::KURIKULUM_2));
        $this->assertSame(2, Nilai::where('id_siswa', self::SISWA_1)->where('id_kuri', self::KURIKULUM_2)->count());

        $this->actingAs($this->admin, 'user')->get('/semester/kenaikan?kelas='.self::KELAS)
            ->assertOk()->assertSee('<option value="lulus">Lulus</option>', false);
        $this->actingAs($this->admin, 'user')
            ->post('/semester/kenaikan', [
                'kelas' => self::KELAS,
                'tujuan' => [self::SISWA_1 => 'lulus', self::SISWA_2 => 'lulus'],
                'tanggal_lulus' => '2027-06-20',
            ])
            ->assertSessionHas('success', '0 siswa dipindahkan. 2 siswa dicatat lulus.');

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $this->assertSame('lulus', $siswa->status);
        $this->assertSame('2027-06-20', $siswa->tanggal_keluar->format('Y-m-d'));

        // Semester baru yang belum dijalani hilang dari riwayatnya, termasuk barisnya.
        $this->assertNull($this->riwayat(self::SISWA_1, self::KURIKULUM_2));
        $this->assertSame(0, Nilai::where('id_siswa', self::SISWA_1)->where('id_kuri', self::KURIKULUM_2)->count());
        $this->assertSame(0, Rapot::where('id_siswa', self::SISWA_1)->where('id_kuri', self::KURIKULUM_2)->count());

        // Rapot terakhir: semester yang sudah ditutup.
        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Ganjil')
            ->assertSee('Matematika');
    }

    public function test_kenaikan_kelas_tidak_meluluskan_siswa_yang_sudah_punya_nilai_semester_ini(): void
    {
        $this->actingAs($this->admin, 'user')
            ->post('/semester/kenaikan', ['kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => 'lulus']])
            ->assertSessionHasErrors('tujuan');

        $this->assertTrue(Siswa::findOrFail(self::SISWA_1)->isAktif());
    }

    public function test_tutup_semester_tidak_membawa_siswa_keluar_ke_semester_baru(): void
    {
        $this->catat(self::SISWA_1, 'keluar', 'Pindah sekolah');
        $this->tutupSemester();

        $this->assertNull($this->riwayat(self::SISWA_1, self::KURIKULUM_2));
        $this->assertNotNull($this->riwayat(self::SISWA_2, self::KURIKULUM_2));
        $this->assertNotNull($this->riwayat(self::SISWA_1, self::KURIKULUM)->dikunci_at);
        $this->assertSame('Keluar', LogKunciRapot::where('id_siswa', self::SISWA_1)->value('alasan'), 'tidak dikunci dua kali');
    }

    public function test_siswa_tanpa_semester_lain_tetap_punya_rapot_yang_bisa_dibuka(): void
    {
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->update(['nilai' => null]);
        DB::table('rapot')->where('id_siswa', self::SISWA_1)->delete();

        $this->catat(self::SISWA_1, 'keluar', 'Berhenti');

        $riwayat = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertNotNull($riwayat, 'satu-satunya semester tidak dihapus');
        $this->assertNotNull($riwayat->dikunci_at);
        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)->assertOk();
    }

    public function test_siswa_lulus_tidak_bisa_dipindah_kelas(): void
    {
        $this->catat(self::SISWA_1, 'lulus');

        $this->actingAs($this->admin, 'user')->get('/siswa/pindah/'.self::SISWA_1)->assertStatus(422);
        $this->actingAs($this->admin, 'user')->post('/siswa/pindah/'.self::SISWA_1, ['id_kelas' => self::KELAS])->assertStatus(422);
        $this->actingAs($this->admin, 'user')->get('/siswa/edit/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Lulus, kelas terakhir')
            ->assertDontSee(route('siswa.pindah', self::SISWA_1));
    }

    public function test_batalkan_lulus_mengaktifkan_siswa_lagi(): void
    {
        $this->tutupSemester();
        $this->actingAs($this->admin, 'user')
            ->post('/semester/kenaikan', ['kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => 'lulus']]);
        $this->assertNull($this->riwayat(self::SISWA_1, self::KURIKULUM_2));

        $this->actingAs($this->admin, 'user')->get('/siswa/status/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Aktifkan lagi');
        $this->actingAs($this->admin, 'user')->post('/siswa/aktifkan/'.self::SISWA_1)
            ->assertRedirect(route('siswa.index'));

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $this->assertTrue($siswa->isAktif());
        $this->assertNull($siswa->tanggal_keluar);
        $this->assertSame(RiwayatKelas::AKTIF, $this->riwayat(self::SISWA_1, self::KURIKULUM_2)->status);
        $this->assertNotNull($this->riwayat(self::SISWA_1, self::KURIKULUM)->dikunci_at, 'rapot lama tetap dikunci');

        $this->post('/postlogin', ['email' => 'budi@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard2');
    }

    public function test_perintah_riwayat_tidak_mencatat_siswa_lulus_di_semester_berjalan(): void
    {
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['status' => 'lulus']);

        $this->artisan('siakad:riwayat', ['--jalankan' => true])->assertSuccessful();

        $this->assertSame(RiwayatKelas::AKTIF, $this->riwayat(self::SISWA_2, self::KURIKULUM)->status);
        $lulus = $this->riwayat(self::SISWA_1, self::KURIKULUM);
        $this->assertNotNull($lulus, 'semester dengan nilai tetap dicatat');
        $this->assertSame(RiwayatKelas::SELESAI, $lulus->status);
    }
}
