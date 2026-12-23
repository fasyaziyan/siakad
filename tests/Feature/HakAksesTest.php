<?php

namespace Tests\Feature;

use App\Models\Nilai;
use App\Models\Rapot;
use App\Support\Penilaian;
use App\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Hak akses per role.
 *
 * Setiap role hanya boleh membuka menunya sendiri:
 * - admin (guard user): master data, nilai & rapot semua siswa, jadwal, akun admin
 * - guru (guard guru): profil, ganti password, mapel yang dia ajar
 * - wali kelas (guru yang jadi wali): rapot siswa di kelasnya saja
 * - siswa (guard siswa): dashboard, profil dan rapot miliknya sendiri
 *
 * Role lain yang membuka halaman itu mendapat 403 dan datanya tidak berubah.
 */
class HakAksesTest extends TestCase
{
    private const KELAS_LAIN = 'KLS-000002';
    private const SISWA_KELAS_LAIN = '0012345680';

    /** Halaman dan aksi yang hanya untuk admin. */
    public static function halamanAdmin(): array
    {
        return [
            'daftar admin' => ['get', '/admin'],
            'tambah admin' => ['get', '/admin/create'],
            'daftar guru' => ['get', '/guru'],
            'tambah guru' => ['get', '/guru/create'],
            'edit guru' => ['get', '/guru/edit/'.self::GURU_MAPEL],
            'daftar siswa' => ['get', '/siswa'],
            'edit siswa' => ['get', '/siswa/edit/'.self::SISWA_1],
            'daftar kelas' => ['get', '/kelas'],
            'absen kelas' => ['get', '/kelas/absen/'.self::KELAS],
            'daftar mapel' => ['get', '/mapel'],
            'daftar kurikulum' => ['get', '/kurikulum'],
            'daftar tingkat' => ['get', '/tingkat'],
            'rapot semua siswa' => ['get', '/nilai/show'],
            'detail rapot siswa' => ['get', '/nilai/show/'.self::SISWA_1],
            'nilai per mapel' => ['get', '/nilai/mapels'],
            'jadwal' => ['get', '/nilai/jadwal'],
            'identitas sekolah' => ['get', '/pengaturan-sekolah'],
            'simpan identitas sekolah' => ['post', '/pengaturan-sekolah'],
            'hapus siswa' => ['post', '/siswa/delete/'.self::SISWA_2],
            'hapus guru' => ['post', '/guru/delete/'.self::GURU_MAPEL],
            'hapus kelas' => ['post', '/kelas/delete/'.self::KELAS],
            'hapus admin' => ['post', '/admin/delete/1'],
            'buka jadwal' => ['post', '/nilai/jadwal/update/1'],
            'semester' => ['get', '/semester'],
            'tutup input nilai' => ['post', '/semester/tutup-input'],
            'siapkan semester' => ['post', '/semester/siapkan'],
            'kenaikan selesai' => ['post', '/semester/kenaikan/selesai'],
            'halaman pengaturan' => ['get', '/pengaturan'],
            'tutup semester' => ['post', '/semester/tutup'],
            'kenaikan kelas' => ['get', '/semester/kenaikan'],
            'simpan kenaikan kelas' => ['post', '/semester/kenaikan'],
            'pindah kelas' => ['get', '/siswa/pindah/'.self::SISWA_1],
            'simpan pindah kelas' => ['post', '/siswa/pindah/'.self::SISWA_1],
            'lulus atau keluar' => ['get', '/siswa/status/'.self::SISWA_1],
            'simpan lulus atau keluar' => ['post', '/siswa/status/'.self::SISWA_1],
            'aktifkan lagi' => ['post', '/siswa/aktifkan/'.self::SISWA_1],
            'kunci rapot' => ['post', '/nilai/kunci/'.self::SISWA_1],
            'buka kunci rapot' => ['post', '/nilai/buka/'.self::SISWA_1],
            'koreksi rapot' => ['post', '/nilai/koreksi/'.self::SISWA_1],
        ];
    }

    /** Halaman yang hanya untuk guru (termasuk wali kelas). */
    public static function halamanGuru(): array
    {
        return [
            'profil guru' => ['/profileguru'],
            'ganti password guru' => ['/guru/change_password'],
            'daftar mapel diajar' => ['/rapot/mapel'],
        ];
    }

    /** Halaman yang hanya untuk siswa. */
    public static function halamanSiswa(): array
    {
        return [
            'dashboard siswa' => ['/dashboard2'],
            'profil siswa' => ['/siswa/profil'],
            'daftar rapot' => ['/siswa/rapot'],
            'detail rapot' => ['/siswa/rapot/'.self::KURIKULUM],
            'cetak rapot' => ['/siswa/rapot_cetak/'.self::KURIKULUM],
        ];
    }

    /** Halaman wali kelas. */
    public static function halamanWali(): array
    {
        return [
            'daftar kelas wali' => ['/wali'],
            'detail rapot' => ['/wali/rapot/'.self::SISWA_1],
            'cetak rapot' => ['/wali/cetak/'.self::SISWA_1],
            'profil siswa' => ['/wali/profil/'.self::SISWA_1],
        ];
    }

    // ------------------------------------------------------------------
    // Siswa
    // ------------------------------------------------------------------

    #[DataProvider('halamanAdmin')]
    public function test_siswa_tidak_bisa_membuka_menu_admin(string $method, string $url): void
    {
        $this->actingAs($this->siswa, 'siswa')->{$method}($url)->assertForbidden();
    }

    #[DataProvider('halamanGuru')]
    public function test_siswa_tidak_bisa_membuka_menu_guru(string $url): void
    {
        $this->actingAs($this->siswa, 'siswa')->get($url)->assertForbidden();
    }

    #[DataProvider('halamanWali')]
    public function test_siswa_tidak_bisa_membuka_menu_wali(string $url): void
    {
        $this->actingAs($this->siswa, 'siswa')->get($url)->assertForbidden();
    }

    public function test_siswa_tidak_bisa_membuka_dashboard_admin_dan_guru(): void
    {
        $this->actingAs($this->siswa, 'siswa')->get('/dashboard')->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get('/dashboard/perhatian?id_kelas='.self::KELAS)->assertForbidden();
    }

    public function test_siswa_tidak_bisa_membuat_akun_admin(): void
    {
        $this->actingAs($this->siswa, 'siswa')
            ->post('/admin', ['name' => 'Penyusup', 'email' => 'penyusup@siakad.test', 'password' => 'rahasia123'])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'penyusup@siakad.test']);
        $this->assertSame(1, User::count());
    }

    public function test_siswa_tidak_bisa_mengubah_pengaturan_penilaian(): void
    {
        $this->actingAs($this->siswa, 'siswa')->get('/pengaturan-penilaian')->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')
            ->post('/pengaturan-penilaian', ['kriteria' => 10, 'predikat' => ['A' => 90, 'B' => 80, 'C' => 70]])
            ->assertForbidden();

        $this->assertSame(75, Penilaian::untuk($this->sekolah->fresh())->kriteria());
    }

    public function test_siswa_tidak_bisa_mencetak_rapot_siswa_lain(): void
    {
        $this->actingAs($this->siswa, 'siswa')
            ->get('/wali/cetak/'.self::SISWA_2)
            ->assertForbidden();
    }

    public function test_siswa_tidak_bisa_mengisi_nilai(): void
    {
        $this->actingAs($this->siswa, 'siswa')
            ->post('/rapot/mapel/create', $this->formNilai(self::MAPEL_BINDO, [self::SISWA_1 => 100]))
            ->assertForbidden();

        $this->assertNilai(self::SISWA_1, self::MAPEL_BINDO, 70);
    }

    public function test_siswa_tidak_bisa_mengisi_catatan_rapot(): void
    {
        $this->actingAs($this->siswa, 'siswa')
            ->post('/wali/catatan', $this->formCatatan(self::SISWA_1, 'Diisi sendiri'))
            ->assertForbidden();

        $this->assertSame('Pertahankan prestasimu.', Rapot::where('id_siswa', self::SISWA_1)->value('keterangan'));
    }

    // ------------------------------------------------------------------
    // Guru
    // ------------------------------------------------------------------

    #[DataProvider('halamanAdmin')]
    public function test_guru_tidak_bisa_membuka_menu_admin(string $method, string $url): void
    {
        $this->actingAs($this->guru, 'guru')->{$method}($url)->assertForbidden();
    }

    #[DataProvider('halamanSiswa')]
    public function test_guru_tidak_bisa_membuka_menu_siswa(string $url): void
    {
        $this->actingAs($this->guru, 'guru')->get($url)->assertForbidden();
    }

    public function test_guru_tidak_bisa_membuat_akun_admin(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->post('/admin', ['name' => 'Penyusup', 'email' => 'penyusup@siakad.test', 'password' => 'rahasia123'])
            ->assertForbidden();

        $this->assertSame(1, User::count());
    }

    public function test_guru_tidak_bisa_mengubah_pengaturan_penilaian(): void
    {
        $this->actingAs($this->guru, 'guru')->get('/pengaturan-penilaian')->assertForbidden();
        $this->actingAs($this->guru, 'guru')
            ->post('/pengaturan-penilaian', ['kriteria' => 10, 'predikat' => ['A' => 90, 'B' => 80, 'C' => 70]])
            ->assertForbidden();

        $this->assertSame(75, Penilaian::untuk($this->sekolah->fresh())->kriteria());
    }

    public function test_guru_bukan_wali_tidak_bisa_membuka_menu_wali(): void
    {
        $guru = $this->actingAs($this->guru, 'guru');

        $guru->get('/wali')->assertForbidden();
        $guru->get('/wali/'.self::KELAS, $this->ajaxHeaders())->assertForbidden();
        $guru->get('/wali/rapot/'.self::SISWA_1)->assertForbidden();
        $guru->get('/wali/cetak/'.self::SISWA_1)->assertForbidden();
        $guru->get('/wali/profil/'.self::SISWA_1)->assertForbidden();
    }

    public function test_guru_bukan_wali_tidak_bisa_mengisi_catatan_rapot(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->post('/wali/catatan', $this->formCatatan(self::SISWA_1, 'Bukan wali'))
            ->assertForbidden();

        $this->assertSame('Pertahankan prestasimu.', Rapot::where('id_siswa', self::SISWA_1)->value('keterangan'));
    }

    public function test_guru_tidak_bisa_membuka_input_nilai_mapel_guru_lain(): void
    {
        // Matematika diajar oleh wali kelas, bukan oleh guru ini.
        $this->actingAs($this->guru, 'guru')
            ->get('/rapot/mapel/'.self::MAPEL_MTK)
            ->assertForbidden();
    }

    public function test_guru_tidak_bisa_menyimpan_nilai_mapel_guru_lain(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', $this->formNilai(self::MAPEL_MTK, [self::SISWA_1 => 5, self::SISWA_2 => 5]))
            ->assertForbidden();

        $this->assertNilai(self::SISWA_1, self::MAPEL_MTK, 80);
        $this->assertNilai(self::SISWA_2, self::MAPEL_MTK, 90);
    }

    public function test_guru_tidak_bisa_menyelipkan_mapel_guru_lain_di_form_nilai(): void
    {
        // Baris pertama mapel miliknya, baris kedua mapel guru lain.
        $form = $this->formNilai(self::MAPEL_BINDO, [self::SISWA_1 => 60, self::SISWA_2 => 5]);
        $form['id_mapel'][1] = self::MAPEL_MTK;

        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', $form)
            ->assertStatus(422);

        $this->assertNilai(self::SISWA_2, self::MAPEL_MTK, 90);
        $this->assertNilai(self::SISWA_1, self::MAPEL_BINDO, 70);
    }

    public function test_kelas_dan_kurikulum_nilai_diambil_dari_mapel_bukan_dari_form(): void
    {
        $form = $this->formNilai(self::MAPEL_BINDO, [self::SISWA_1 => 88]);
        $form['id_kelas'] = ['KLS-PALSU'];
        $form['id_kuri'] = ['KRK-PALSU'];

        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', $form)
            ->assertRedirect(route('raport.mapel'));

        $this->assertNilai(self::SISWA_1, self::MAPEL_BINDO, 88);
        $this->assertDatabaseMissing('detnilai', ['id_kelas' => 'KLS-PALSU']);
        $this->assertDatabaseMissing('detnilai', ['id_kuri' => 'KRK-PALSU']);
        $this->assertSame(4, Nilai::count());
    }

    public function test_guru_tidak_bisa_mengisi_nilai_siswa_di_luar_kelas_mapel(): void
    {
        $this->buatKelasLain();

        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', $this->formNilai(self::MAPEL_BINDO, [self::SISWA_KELAS_LAIN => 50]))
            ->assertStatus(422);

        $this->assertDatabaseMissing('detnilai', ['id_siswa' => self::SISWA_KELAS_LAIN]);
    }

    // ------------------------------------------------------------------
    // Wali kelas
    // ------------------------------------------------------------------

    public function test_wali_tidak_bisa_membuka_siswa_kelas_lain(): void
    {
        $this->buatKelasLain();
        $wali = $this->actingAs($this->wali, 'guru');

        $wali->get('/wali/'.self::KELAS_LAIN, $this->ajaxHeaders())->assertForbidden();
        $wali->get('/wali/rapot/'.self::SISWA_KELAS_LAIN)->assertForbidden();
        $wali->get('/wali/cetak/'.self::SISWA_KELAS_LAIN)->assertForbidden();
        $wali->get('/wali/profil/'.self::SISWA_KELAS_LAIN)->assertForbidden();
    }

    public function test_wali_tidak_bisa_mengisi_catatan_siswa_kelas_lain(): void
    {
        $this->buatKelasLain();

        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', $this->formCatatan(self::SISWA_KELAS_LAIN, 'Bukan kelasku'))
            ->assertForbidden();

        $this->assertDatabaseMissing('rapot', ['id_siswa' => self::SISWA_KELAS_LAIN]);
    }

    public function test_catatan_rapot_memakai_kelas_dan_kurikulum_siswa_bukan_dari_form(): void
    {
        $form = $this->formCatatan(self::SISWA_1, 'Catatan baru');
        $form['id_kelas'] = 'KLS-PALSU';
        $form['id_kuri'] = 'KRK-PALSU';

        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', $form)
            ->assertOk();

        $this->assertSame('Catatan baru', Rapot::where('id_siswa', self::SISWA_1)->sole()->keterangan);
        $this->assertDatabaseMissing('rapot', ['id_kuri' => 'KRK-PALSU']);
    }

    // ------------------------------------------------------------------
    // Jadwal input nilai dicek di server
    // ------------------------------------------------------------------

    public function test_guru_tidak_bisa_menyimpan_nilai_saat_jadwal_tutup(): void
    {
        $this->tutupJadwal();

        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', $this->formNilai(self::MAPEL_BINDO, [self::SISWA_1 => 5]))
            ->assertForbidden();

        $this->assertNilai(self::SISWA_1, self::MAPEL_BINDO, 70);
    }

    public function test_guru_tidak_bisa_membuka_input_nilai_saat_jadwal_tutup(): void
    {
        $this->tutupJadwal();

        $this->actingAs($this->guru, 'guru')
            ->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertForbidden();

        // Daftar mapel tetap bisa dibuka; tombol Input Nilai-nya yang dimatikan.
        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel')->assertOk();
    }

    public function test_wali_tidak_bisa_mengisi_catatan_saat_jadwal_tutup(): void
    {
        $this->tutupJadwal();

        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', $this->formCatatan(self::SISWA_1, 'Lewat jadwal'))
            ->assertForbidden();

        $this->assertSame('Pertahankan prestasimu.', Rapot::where('id_siswa', self::SISWA_1)->value('keterangan'));

        // Rapot tetap bisa dilihat dan dicetak.
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)->assertOk();
    }

    public function test_jadwal_yang_belum_aktif_juga_menutup_input_nilai(): void
    {
        // Belum aktif dan tanggal mulainya belum tiba (lihat JadwalInputNilaiTest).
        DB::table('jadwal')->update(['status' => 'Inactive', 'tanggal_mulai' => now()->addDay()]);

        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', $this->formNilai(self::MAPEL_BINDO, [self::SISWA_1 => 5]))
            ->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Admin
    // ------------------------------------------------------------------

    #[DataProvider('halamanGuru')]
    public function test_admin_tidak_membuka_menu_guru(string $url): void
    {
        $this->actingAs($this->admin, 'user')->get($url)->assertForbidden();
    }

    #[DataProvider('halamanSiswa')]
    public function test_admin_tidak_membuka_menu_siswa(string $url): void
    {
        $this->actingAs($this->admin, 'user')->get($url)->assertForbidden();
    }

    public function test_admin_tidak_membuka_menu_wali(): void
    {
        $this->actingAs($this->admin, 'user')->get('/wali')->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    /** Form seperti yang dikirim guru_new/nilai.blade.php: satu baris per siswa. */
    private function formNilai(string $idMapel, array $nilaiPerNisn): array
    {
        $jumlah = count($nilaiPerNisn);

        return [
            'id_siswa' => array_keys($nilaiPerNisn),
            'id_kelas' => array_fill(0, $jumlah, self::KELAS),
            'id_mapel' => array_fill(0, $jumlah, $idMapel),
            'id_kuri' => array_fill(0, $jumlah, self::KURIKULUM),
            'nilai' => array_values($nilaiPerNisn),
        ];
    }

    private function formCatatan(string $nisn, string $keterangan): array
    {
        return [
            'id_siswa' => $nisn,
            'id_kelas' => self::KELAS,
            'id_kuri' => self::KURIKULUM,
            'keterangan' => $keterangan,
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
        ];
    }

    private function assertNilai(string $nisn, string $idMapel, int $nilai): void
    {
        $this->assertSame(
            $nilai,
            (int) Nilai::where('id_siswa', $nisn)->where('id_mapel', $idMapel)->value('nilai'),
        );
    }

    private function tutupJadwal(): void
    {
        DB::table('jadwal')->update(['status' => 'Disabled']);
    }

    /** Kelas kedua dengan wali guru lain (guru mapel) dan satu siswa. */
    private function buatKelasLain(): void
    {
        DB::table('kelas')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kelas' => self::KELAS_LAIN,
            'nama_kelas' => 'B',
            'id_tingkat' => self::TINGKAT,
            'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_MAPEL,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('siswa')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_KELAS_LAIN,
            'nama' => 'Andi Wijaya',
            'jenis_kelamin' => 'Laki-laki',
            'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-06-01',
            'nama_ayah' => 'Ayah Andi',
            'nama_ibu' => 'Ibu Andi',
            'alamat' => 'Jl. Merdeka No. 2',
            'telepon' => '081234567891',
            'agama' => 'Islam',
            'id_kelas' => self::KELAS_LAIN,
            'email' => 'andi@siakad.test',
            'password' => bcrypt(self::PASSWORD),
            'foto' => 'default.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
