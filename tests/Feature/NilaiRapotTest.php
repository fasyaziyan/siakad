<?php

namespace Tests\Feature;

use App\Models\Nilai;
use App\Models\Rapot;
use Tests\TestCase;

/** Alur isi nilai oleh guru dan catatan rapot oleh wali kelas. */
class NilaiRapotTest extends TestCase
{
    public function test_guru_menyimpan_nilai_mapel(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', [
                'nisn' => [self::NISN_1, self::NISN_2],
                'id_kelas' => [self::KELAS, self::KELAS],
                'id_mapel' => [self::MAPEL_BINDO, self::MAPEL_BINDO],
                'id_kuri' => [self::KURIKULUM, self::KURIKULUM],
                'nilai' => [88, 92],
            ])
            ->assertRedirect(route('raport.mapel'))
            ->assertSessionHas('success');

        $nilai = Nilai::where('id_mapel', self::MAPEL_BINDO)->orderBy('nisn')->pluck('nilai', 'nisn')->all();
        $this->assertSame([self::NISN_1 => 88, self::NISN_2 => 92], $nilai);
        $this->assertSame(4, Nilai::count(), 'nilai lama harus diperbarui, bukan ditambah baris baru');
    }

    public function test_wali_kelas_menyimpan_catatan_rapot(): void
    {
        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', [
                'nisn' => self::NISN_1,
                'id_kelas' => self::KELAS,
                'id_kuri' => self::KURIKULUM,
                'keterangan' => 'Tingkatkan belajar Bahasa Indonesia.',
                'sakit' => 2,
                'izin' => 1,
                'alpa' => 0,
            ])
            ->assertOk();

        $rapot = Rapot::where('nisn', self::NISN_1)->sole();
        $this->assertSame('Tingkatkan belajar Bahasa Indonesia.', $rapot->keterangan);
        $this->assertSame([2, 1, 0], [(int) $rapot->sakit, (int) $rapot->izin, (int) $rapot->alpa]);
    }

    public function test_admin_mengubah_kkm(): void
    {
        $this->actingAs($this->admin, 'user')
            ->from('/nilai/show')
            ->post('/nilai/setkkm', ['set_kkm' => 80])
            ->assertRedirect('/nilai/show');

        $this->assertDatabaseHas('kkm', ['id' => 1, 'set_kkm' => 80]);
    }

    public function test_detail_rapot_wali_menghitung_total_dan_rata_rata(): void
    {
        // Siti: Matematika 90, Bahasa Indonesia 85. Total 175, rata-rata 87.5.
        $this->actingAs($this->wali, 'guru')
            ->get('/wali/rapot/'.self::NISN_2)
            ->assertOk()
            ->assertSee('<th style="text-align: center">175</th>', false)
            ->assertSee('<th style="text-align: center">87.5</th>', false);
    }
}
