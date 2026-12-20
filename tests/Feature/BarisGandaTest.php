<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BarisGandaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Seperti database produksi lama: unique index belum ada.
        (require database_path('migrations/2026_12_20_000000_add_unique_index_detnilai_rapot.php'))->down();
    }

    public function test_tanpa_baris_ganda(): void
    {
        $this->artisan('siakad:baris-ganda')
            ->expectsOutputToContain('Tidak ada baris ganda')
            ->assertSuccessful();
    }

    public function test_tanpa_hapus_hanya_menampilkan(): void
    {
        $this->buatNilaiGanda();

        $this->artisan('siakad:baris-ganda')
            ->expectsOutputToContain('1 kelompok ganda, 1 baris akan dihapus')
            ->expectsOutputToContain('isinya berbeda')
            ->assertSuccessful();

        $this->assertSame(5, DB::table('detnilai')->count());
    }

    public function test_hapus_menyisakan_baris_terakhir_diubah_dan_menyimpan_salinan(): void
    {
        Storage::fake('local');
        $baru = $this->buatNilaiGanda();
        DB::table('rapot')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_2, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'sakit' => 1, 'izin' => 0, 'alpa' => 0, 'keterangan' => 'Pertahankan prestasimu.',
            'created_at' => now()->subDay(), 'updated_at' => now()->subDay(),
        ]);

        $this->artisan('siakad:baris-ganda', ['--hapus' => true, '--force' => true])
            ->expectsOutputToContain('2 baris dihapus')
            ->assertSuccessful();

        $sisa = DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->get();
        $this->assertCount(1, $sisa);
        $this->assertSame($baru, (int) $sisa->first()->id);
        $this->assertSame(65, (int) $sisa->first()->nilai);
        $this->assertSame(2, DB::table('rapot')->count());

        $files = Storage::disk('local')->files('baris-ganda');
        $this->assertCount(1, $files);
        $salinan = json_decode(Storage::disk('local')->get($files[0]), true);
        $this->assertSame(80, (int) $salinan['detnilai'][0]['nilai']);
        $this->assertCount(1, $salinan['rapot']);

        $this->artisan('siakad:baris-ganda')->expectsOutputToContain('Tidak ada baris ganda');
    }

    public function test_hapus_bisa_dibatalkan(): void
    {
        $this->buatNilaiGanda();

        $this->artisan('siakad:baris-ganda', ['--hapus' => true])
            ->expectsConfirmation('Hapus 1 baris ganda?', 'no')
            ->expectsOutputToContain('Dibatalkan')
            ->assertSuccessful();

        $this->assertSame(5, DB::table('detnilai')->count());
    }

    /** Nilai Matematika Budi tersimpan dua kali; baris kedua lebih baru (65, dari data contoh 80). */
    private function buatNilaiGanda(): int
    {
        return DB::table('detnilai')->insertGetId([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'id_mapel' => self::MAPEL_MTK, 'nilai' => 65,
            'created_at' => now()->addMinute(), 'updated_at' => now()->addMinute(),
        ]);
    }
}
