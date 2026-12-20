<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PenerbitanRapor;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rapot semester lalu harus tetap bisa dibuka setelah siswa naik kelas atau
 * kurikulum (semester) kelasnya diganti.
 *
 * Dulu semua halaman rapot membaca nilai lewat kelas siswa sekarang, jadi
 * nilai dari kelas lama tidak terbaca walaupun masih ada di database, dan
 * header rapot memakai kelas, semester dan wali yang sekarang.
 */
class RiwayatRapotTest extends TestCase
{
    private const KURIKULUM_2 = 'KRK-000002';
    private const TINGKAT_8 = 'TKT-000002';
    private const KELAS_8 = 'KLS-000002';
    private const MAPEL_MTK_8 = 'MPL-000003';

    /**
     * Semester baru (Genap) dan kelas VIII-B dengan wali Guru Mapel.
     */
    private function siapkanSemesterBaru(): void
    {
        $now = now();

        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => self::KURIKULUM_2, 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('tingkat')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_tingkat' => self::TINGKAT_8, 'nama_tingkat' => 'VIII', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('kelas')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kelas' => self::KELAS_8, 'nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT_8,
            'id_kuri' => self::KURIKULUM_2, 'id_wali' => self::GURU_MAPEL, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('mapel')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_mapel' => self::MAPEL_MTK_8, 'nama_mapel' => 'Matematika Lanjut', 'id_guru' => self::GURU_MAPEL,
            'id_kelas' => self::KELAS_8, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /** Budi naik dari VII-A (Ganjil) ke VIII-B (Genap), lewat model seperti form edit siswa. */
    private function naikKelas(): Siswa
    {
        $this->siapkanSemesterBaru();
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $siswa->id_kelas = self::KELAS_8;
        $siswa->save();

        return $siswa->fresh();
    }

    /** Kelas VII-A pindah ke semester Genap, siswanya tetap. */
    private function gantiKurikulumKelas(): void
    {
        $this->siapkanSemesterBaru();
        $kelas = Kelas::findOrFail(self::KELAS);
        $kelas->id_kuri = self::KURIKULUM_2;
        $kelas->save();
    }

    public function test_siswa_tetap_melihat_rapot_semester_lalu_setelah_naik_kelas(): void
    {
        $siswa = $this->naikKelas();

        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('Matematika')
            ->assertSee('<th class="text-center">150</th>', false)
            ->assertSee('VII - A')
            ->assertSee('Ganjil')
            ->assertDontSee('Belum ada nilai untuk semester ini.');
    }

    public function test_membuka_rapot_lama_tidak_membuat_baris_rapot_kosong(): void
    {
        $siswa = $this->naikKelas();

        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)->assertOk();

        $this->assertDatabaseMissing('rapot', [
            'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS_8, 'id_kuri' => self::KURIKULUM,
        ]);
    }

    public function test_daftar_rapot_siswa_berisi_semua_semester(): void
    {
        $siswa = $this->naikKelas();
        $daftar = fn () => $this->actingAs($siswa, 'siswa')
            ->get('/siswa/rapot?draw=1&start=0&length=10', $this->ajaxHeaders())
            ->assertOk()->json('data');

        // Rapor semester baru belum diterbitkan: belum tampil ke siswa.
        $this->assertSame([self::KURIKULUM], array_column($daftar(), 'id_kuri'));
        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM_2)->assertForbidden();

        PenerbitanRapor::create(['id_kelas' => self::KELAS_8, 'id_kuri' => self::KURIKULUM_2, 'tanggal' => '2027-06-20']);
        $data = $daftar();
        $this->assertEqualsCanonicalizing(
            [self::KURIKULUM, self::KURIKULUM_2],
            array_column($data, 'id_kuri'),
        );
        $ganjil = collect($data)->firstWhere('id_kuri', self::KURIKULUM);
        $this->assertSame('Ganjil', $ganjil['kurikulum']['semester']);
        $this->assertSame('2026/2027', $ganjil['kurikulum']['tahun_ajaran']);
    }

    public function test_siswa_cetak_rapot_semester_lalu_memakai_kelas_dan_semester_saat_itu(): void
    {
        $siswa = $this->naikKelas();

        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot_cetak/'.self::KURIKULUM)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="VII-A_Budi Santoso_Ganjil.pdf"');
    }

    public function test_admin_bisa_membuka_semester_lalu_siswa_yang_sudah_naik_kelas(): void
    {
        $this->naikKelas();

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1.'?kuri='.self::KURIKULUM)
            ->assertOk()
            ->assertSee('<th class="text-center">150</th>', false)
            ->assertSee('VII - A')
            ->assertSee('Ganjil');

        // Tanpa pilihan semester tetap semester sekarang.
        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('VIII - B')
            ->assertSee('Genap')
            ->assertSee('Matematika Lanjut');
    }

    public function test_wali_kelas_baru_bisa_membuka_rapot_semester_lalu_tanpa_form_catatan(): void
    {
        $this->naikKelas();

        $this->actingAs($this->guru, 'guru')->get('/wali/rapot/'.self::SISWA_1.'?kuri='.self::KURIKULUM)
            ->assertOk()
            ->assertSee('<th class="text-center">150</th>', false)
            ->assertSee('VII - A')
            ->assertSee('Pertahankan prestasimu.')
            ->assertDontSee('simpan_ket');

        $this->actingAs($this->guru, 'guru')->get('/wali/cetak/'.self::SISWA_1.'?kuri='.self::KURIKULUM)
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="VII-A_Budi Santoso_Ganjil.pdf"');
    }

    public function test_semester_lalu_tetap_terbuka_setelah_kurikulum_kelas_diganti(): void
    {
        $this->gantiKurikulumKelas();

        // Header rapot (bukan tombol pilihan semester, yang menampilkan keduanya).
        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1.'?kuri='.self::KURIKULUM)
            ->assertOk()
            ->assertSee('<th class="text-center">150</th>', false)
            ->assertSee('<dd class="mt-1 font-semibold">Ganjil</dd>', false)
            ->assertDontSee('<dd class="mt-1 font-semibold">Genap</dd>', false);

        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('<dd class="mt-1 font-semibold">Genap</dd>', false)
            ->assertSee('simpan_ket');

        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('Ganjil')
            ->assertDontSee('Genap');
    }

    public function test_label_semester_lalu_tidak_ikut_berubah_saat_kelas_diedit(): void
    {
        $siswa = $this->naikKelas();

        $kelas = Kelas::findOrFail(self::KELAS);
        $kelas->nama_kelas = 'Z';
        $kelas->save();

        $this->actingAs($siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM)
            ->assertOk()
            ->assertSee('VII - A')
            ->assertDontSee('VII - Z');
    }

    public function test_wali_lama_tidak_bisa_membuka_siswa_yang_sudah_pindah_kelas(): void
    {
        $this->naikKelas();

        $this->actingAs($this->wali, 'guru')->get('/wali/rapot/'.self::SISWA_1.'?kuri='.self::KURIKULUM)
            ->assertForbidden();
    }

    public function test_semester_yang_bukan_milik_siswa_ditolak(): void
    {
        $this->siapkanSemesterBaru();

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1.'?kuri='.self::KURIKULUM_2)
            ->assertNotFound();
        $this->actingAs($this->siswa, 'siswa')->get('/siswa/rapot/'.self::KURIKULUM_2)
            ->assertNotFound();
    }
}
