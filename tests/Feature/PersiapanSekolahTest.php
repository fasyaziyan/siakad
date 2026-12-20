<?php

namespace Tests\Feature;

use App\Models\MataPelajaran;
use App\Models\Sekolah;
use App\Models\Tingkat;
use App\Services\BuatSekolah;
use App\Support\SekolahAktif;
use App\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Halaman Persiapan Sekolah: langkah dari identitas sampai mapel tiap
 * kelas, dengan tingkat dan katalog mata pelajaran yang bisa diisi otomatis.
 */
class PersiapanSekolahTest extends TestCase
{
    use SeedsSekolahLain;

    private const HOST_BARU = 'http://sdbaru.siakad.test';

    private Sekolah $baru;
    private User $adminBaru;

    /** Sekolah baru yang masih kosong: SD di bawah Kemendikdasmen. */
    private function sekolahBaru(string $jenjang = 'sd', string $naungan = 'kemendikdasmen'): void
    {
        $this->seedSekolahLain();
        [$this->baru, $this->adminBaru] = app(BuatSekolah::class)->buat([
            'nama' => 'SD Baru', 'slug' => 'sdbaru', 'jenjang' => $jenjang, 'naungan' => $naungan,
            'admin_nama' => 'Admin SD', 'admin_email' => 'admin@sdbaru.sch.id',
        ]);
        // Anggap admin sudah mengganti password awalnya.
        DB::table('users')->where('id', $this->adminBaru->id)->update(['harus_ganti_password' => false]);
        $this->adminBaru->refresh();
    }

    private function adminBaru()
    {
        return $this->actingAs($this->adminBaru, 'user');
    }

    public function test_sekolah_contoh_sudah_lengkap_semua_langkah(): void
    {
        $this->actingAs($this->admin, 'user')->get('/persiapan')->assertOk()
            ->assertSee('8 dari 8 langkah selesai')->assertSee('Sekolah ini siap dipakai');
        $this->actingAs($this->admin, 'user')->get('/dashboard')->assertOk()->assertDontSee('Lanjutkan persiapan');
    }

    public function test_sekolah_baru_mulai_dari_nol_dan_dashboard_mengingatkan(): void
    {
        $this->sekolahBaru();

        $this->adminBaru()->get(self::HOST_BARU.'/persiapan')->assertOk()
            ->assertSee('0 dari 8 langkah selesai')->assertSee('Berikutnya: Identitas sekolah.')
            ->assertSee('Buat tingkat I, II, III, IV, V, VI')->assertSee('Isi mata pelajaran bawaan')
            ->assertDontSee('MTs Al Fajar');
        $this->adminBaru()->get(self::HOST_BARU.'/dashboard')->assertOk()
            ->assertSee('Persiapan sekolah: 0 dari 8 langkah selesai.');
    }

    public function test_buat_tingkat_sesuai_jenjang_sekali_saja(): void
    {
        $this->sekolahBaru();

        $this->adminBaru()->post(self::HOST_BARU.'/persiapan/tingkat')->assertSessionHas('success', '6 tingkat dibuat.');
        $this->adminBaru()->post(self::HOST_BARU.'/persiapan/tingkat')->assertSessionHas('success', 'Semua tingkat sudah ada.');

        $nama = DB::table('tingkat')->where('sekolah_id', $this->baru->id)->orderBy('created_at')->pluck('nama_tingkat')->all();
        $this->assertEqualsCanonicalizing(['I', 'II', 'III', 'IV', 'V', 'VI'], $nama);
        $this->assertSame(1, DB::table('tingkat')->where('sekolah_id', $this->sekolah->id)->count(), 'sekolah lain tidak berubah');
        $this->assertSame(26, strlen((string) DB::table('tingkat')->where('sekolah_id', $this->baru->id)->value('id_tingkat')));
    }

    public function test_isi_katalog_bawaan_sd_umum(): void
    {
        $this->sekolahBaru();

        $this->adminBaru()->post(self::HOST_BARU.'/persiapan/katalog')->assertSessionHas('success');
        $katalog = SekolahAktif::pakai($this->baru, fn () => MataPelajaran::urut()->get());

        $this->assertSame(['PABP', 'PP', 'BIND', 'MTK', 'IPAS', 'BING', 'PJOK', 'SBD', 'BDR'], $katalog->pluck('kode')->all());
        $this->assertSame('agama', $katalog->firstWhere('kode', 'PABP')->kelompok);
        $this->assertSame('mulok', $katalog->firstWhere('kode', 'BDR')->kelompok);

        $this->adminBaru()->post(self::HOST_BARU.'/persiapan/katalog')
            ->assertSessionHas('success', 'Semua mata pelajaran bawaan sudah ada di katalog.');
    }

    public function test_isi_katalog_madrasah_melewati_yang_sudah_ada(): void
    {
        // MTs contoh sudah punya Matematika (MTK) dan Bahasa Indonesia (BIND).
        $this->actingAs($this->admin, 'user')->post('/persiapan/katalog')
            ->assertSessionHas('success', '14 mata pelajaran ditambahkan ke katalog. Cek dan sesuaikan di menu Mata Pelajaran.');

        $kode = MataPelajaran::urut()->pluck('kode')->all();
        $this->assertSame(['QH', 'AA', 'FIK', 'SKI', 'BAR', 'PP', 'BIND', 'MTK', 'IPA', 'IPS', 'BING', 'PJOK', 'SBD', 'PRK', 'INF', 'BDR'], $kode);
        $this->assertSame(1, MataPelajaran::where('nama', 'Matematika')->count());
    }

    public function test_langkah_penugasan_menunjuk_kelas_tanpa_mapel(): void
    {
        DB::table('kelas')->insert([
            'id_kelas' => 'KLS-000009', 'nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_WALI, 'sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'user')->get('/persiapan')->assertOk()
            ->assertSee('7 dari 8 langkah selesai')
            ->assertSee('1 kelas belum punya mapel: VII B.')
            ->assertSee(route('mapel.kelas', 'KLS-000009'), false);
    }

    public function test_hanya_admin(): void
    {
        $this->actingAs($this->wali, 'guru')->get('/persiapan')->assertForbidden();
        $this->actingAs($this->wali, 'guru')->post('/persiapan/katalog')->assertForbidden();
        $this->assertSame(2, MataPelajaran::count());
    }
}
