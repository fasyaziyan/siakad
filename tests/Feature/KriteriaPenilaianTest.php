<?php

namespace Tests\Feature;

use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Services\RapotService;
use App\Support\Penilaian;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Kriteria ketercapaian per mata pelajaran dan predikat dari pengaturan
 * sekolah, menggantikan satu KKM untuk semua mapel.
 */
class KriteriaPenilaianTest extends TestCase
{
    use SeedsSekolahLain;

    private const MIGRATION = '2026_12_30_000000_kriteria_penilaian.php';

    public function test_bawaan_untuk_sekolah_yang_belum_mengatur(): void
    {
        $penilaian = Penilaian::dari([]);

        $this->assertSame(75, $penilaian->kriteria());
        $this->assertSame(['A' => 90, 'B' => 75, 'C' => 70], $penilaian->batasPredikat());
        $this->assertSame(60, $penilaian->kriteriaMapel(60));
        $this->assertSame(75, $penilaian->kriteriaMapel(null));
    }

    public function test_predikat_dari_batas_sekolah(): void
    {
        $penilaian = Penilaian::dari(['predikat' => ['A' => 88, 'B' => 78, 'C' => 68]]);

        $this->assertSame('A', $penilaian->predikat(88));
        $this->assertSame('B', $penilaian->predikat(87));
        $this->assertSame('C', $penilaian->predikat('68'));
        $this->assertSame('D', $penilaian->predikat(0));
        $this->assertNull($penilaian->predikat(null));
        $this->assertNull($penilaian->predikat(''));
    }

    public function test_simpan_tidak_menghapus_pengaturan_lain(): void
    {
        $this->sekolah->forceFill(['pengaturan' => ['lain' => 'tetap', 'penilaian' => ['kriteria' => 70]]])->save();

        Penilaian::simpan($this->sekolah, ['predikat' => ['A' => 95]]);
        Penilaian::simpan($this->sekolah, ['kriteria' => 80]);

        $this->assertSame('tetap', $this->sekolah->fresh()->pengaturan['lain']);
        $penilaian = Penilaian::untuk($this->sekolah->fresh());
        $this->assertSame(80, $penilaian->kriteria());
        $this->assertSame(['A' => 95, 'B' => 75, 'C' => 70], $penilaian->batasPredikat(), 'batas yang sudah disimpan tidak kembali ke bawaan');
    }

    public function test_cetak_rapor_memakai_kriteria_tiap_mapel_dan_predikat(): void
    {
        MataPelajaran::whereKey($this->mpBindo)->update(['kriteria' => 65]);
        Penilaian::simpan($this->sekolah, ['predikat' => ['A' => 95, 'B' => 79, 'C' => 69]]);

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $rapot = app(RapotService::class)->kelasSekarang($siswa);
        $html = view('rapot.cetak', $rapot->toView() + ['siswa' => $siswa, 'no' => 1])->render();

        // Budi: Bahasa Indonesia 70 (kriteria 65, C), Matematika 80 (kriteria 75, B).
        $this->assertStringContainsString('KRITERIA', $html);
        $this->assertStringNotContainsString('KKM', $html);
        $this->assertMatchesRegularExpression('/Bahasa Indonesia.*?65.*?70.*?TUNTAS.*?C/s', $html);
        $this->assertMatchesRegularExpression('/Matematika.*?75.*?80.*?TUNTAS.*?B/s', $html);
        $this->assertStringNotContainsString('TIDAK TUNTAS', $html);
    }

    public function test_halaman_rapot_admin_menampilkan_kriteria_dan_predikat(): void
    {
        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()
            ->assertSee('Kriteria')
            ->assertSee('Predikat')
            ->assertDontSee('KKM');

        $this->actingAs($this->admin, 'user')->get('/nilai/show')
            ->assertOk()
            ->assertSee('Pengaturan Penilaian')
            ->assertDontSee('Nilai KKM');
    }

    public function test_form_mata_pelajaran_menyimpan_kriteria(): void
    {
        $this->actingAs($this->admin, 'user')->post('/mata-pelajaran/update/'.$this->mpMtk, [
            'kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'umum', 'urutan' => 100, 'kriteria' => 72,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(72, MataPelajaran::find($this->mpMtk)->kriteria);

        $this->actingAs($this->admin, 'user')->post('/mata-pelajaran/update/'.$this->mpMtk, [
            'kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'umum', 'urutan' => 100, 'kriteria' => 120,
        ])->assertSessionHasErrors(['kriteria' => 'Kriteria harus 0 sampai 100.']);

        $this->actingAs($this->admin, 'user')->get('/mata-pelajaran')
            ->assertOk()->assertSeeInOrder(['Bahasa Indonesia', '75', '(bawaan)', 'Matematika', '72']);
    }

    public function test_migration_memindahkan_kkm_tiap_sekolah_ke_pengaturan_dan_bisa_dibatalkan(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            // MySQL dan MariaDB tidak bisa membatalkan perubahan skema di dalam
            // transaksi tes. Di CI, langkah "Migrasi data lama" mengecek hal yang sama.
            $this->markTestSkipped('Hanya di SQLite.');
        }
        DB::statement('PRAGMA defer_foreign_keys = ON');
        $this->seedSekolahLain();
        $migration = require database_path('migrations/'.self::MIGRATION);
        MataPelajaran::whereKey($this->mpMtk)->update(['kriteria' => 80]);

        $migration->down();
        $this->assertSame([[$this->sekolah->id, 75], [$this->sekolahB->id, 60]],
            DB::table('kkm')->orderBy('sekolah_id')->get()->map(fn ($r) => [(int) $r->sekolah_id, (int) $r->set_kkm])->all());
        $this->assertFalse(Schema::hasColumn('mata_pelajaran', 'kriteria'));
        $this->assertArrayNotHasKey('penilaian', $this->sekolah->fresh()->pengaturan ?? []);

        DB::table('kkm')->where('sekolah_id', $this->sekolah->id)->update(['set_kkm' => 70]);
        $migration->up();

        $this->assertFalse(Schema::hasTable('kkm'));
        $this->assertSame(70, Penilaian::untuk($this->sekolah->fresh())->kriteria());
        $this->assertSame(60, Penilaian::untuk($this->sekolahB->fresh())->kriteria());
        $this->assertNull(MataPelajaran::find($this->mpMtk)->kriteria);
    }
}
