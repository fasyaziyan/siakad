<?php

namespace Tests\Feature;

use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\Rapot;
use App\Models\Siswa;
use App\Services\RapotService;
use App\Support\Penilaian;
use Tests\TestCase;

/** Alur isi nilai oleh guru dan catatan rapot oleh wali kelas. */
class NilaiRapotTest extends TestCase
{
    public function test_guru_menyimpan_nilai_mapel(): void
    {
        $this->actingAs($this->guru, 'guru')
            ->post('/rapot/mapel/create', [
                'id_siswa' => [self::SISWA_1, self::SISWA_2],
                'id_kelas' => [self::KELAS, self::KELAS],
                'id_mapel' => [self::MAPEL_BINDO, self::MAPEL_BINDO],
                'id_kuri' => [self::KURIKULUM, self::KURIKULUM],
                'nilai' => [88, 92],
            ])
            ->assertRedirect(route('raport.mapel'))
            ->assertSessionHas('success');

        $nilai = Nilai::where('id_mapel', self::MAPEL_BINDO)->orderBy('id_siswa')->pluck('nilai', 'id_siswa')->all();
        $this->assertSame([self::SISWA_1 => 88, self::SISWA_2 => 92], $nilai);
        $this->assertSame(4, Nilai::count(), 'nilai lama harus diperbarui, bukan ditambah baris baru');
    }

    public function test_wali_kelas_menyimpan_catatan_rapot(): void
    {
        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', [
                'id_siswa' => self::SISWA_1,
                'id_kelas' => self::KELAS,
                'id_kuri' => self::KURIKULUM,
                'keterangan' => 'Tingkatkan belajar Bahasa Indonesia.',
                'sakit' => 2,
                'izin' => 1,
                'alpa' => 0,
            ])
            ->assertOk();

        $rapot = Rapot::where('id_siswa', self::SISWA_1)->sole();
        $this->assertSame('Tingkatkan belajar Bahasa Indonesia.', $rapot->keterangan);
        $this->assertSame([2, 1, 0], [(int) $rapot->sakit, (int) $rapot->izin, (int) $rapot->alpa]);
    }

    public function test_admin_mengubah_pengaturan_penilaian(): void
    {
        $this->actingAs($this->admin, 'user')->get('/pengaturan-penilaian')
            ->assertOk()
            ->assertSee('Kriteria bawaan')
            ->assertSee('Matematika')
            ->assertSee('name="kriteria_mapel['.$this->mpMtk.']"', false);

        $this->actingAs($this->admin, 'user')
            ->post('/pengaturan-penilaian', [
                'kriteria' => 80,
                'predikat' => ['A' => 92, 'B' => 82, 'C' => 72],
                'kriteria_mapel' => [$this->mpMtk => 70, $this->mpBindo => ''],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/pengaturan-penilaian');

        $penilaian = Penilaian::untuk($this->sekolah->fresh());
        $this->assertSame(80, $penilaian->kriteria());
        $this->assertSame(['A' => 92, 'B' => 82, 'C' => 72], $penilaian->batasPredikat());
        $this->assertSame(70, MataPelajaran::find($this->mpMtk)->kriteria);
        $this->assertNull(MataPelajaran::find($this->mpBindo)->kriteria);

        // Rapor memakai kriteria tiap mata pelajaran dan predikat baru.
        $data = app(RapotService::class)->kelasSekarang(Siswa::findOrFail(self::SISWA_1));
        $this->assertSame(['Bahasa Indonesia' => 80, 'Matematika' => 70], $data->nilai->pluck('kriteria', 'nama_mapel')->all());
        $this->assertSame(['Bahasa Indonesia' => 'D', 'Matematika' => 'C'], $data->nilai->pluck('predikat', 'nama_mapel')->all());
    }

    public function test_pengaturan_penilaian_ditolak_kalau_tidak_masuk_akal(): void
    {
        $this->actingAs($this->admin, 'user')
            ->post('/pengaturan-penilaian', ['kriteria' => 101, 'predikat' => ['A' => 90, 'B' => 75, 'C' => 70]])
            ->assertSessionHasErrors(['kriteria' => 'Kriteria harus 0 sampai 100.']);

        $this->actingAs($this->admin, 'user')
            ->post('/pengaturan-penilaian', ['kriteria' => 75, 'predikat' => ['A' => 70, 'B' => 75, 'C' => 60]])
            ->assertSessionHasErrors(['predikat' => 'Batas predikat harus urut: A lebih besar dari B, dan B lebih besar dari C.']);

        $this->actingAs($this->admin, 'user')
            ->post('/pengaturan-penilaian', ['kriteria' => 75, 'predikat' => ['A' => 90, 'B' => 75, 'C' => 70], 'kriteria_mapel' => [$this->mpMtk => 'abc']])
            ->assertSessionHasErrors(['kriteria_mapel.'.$this->mpMtk => 'Kriteria harus angka bulat.']);

        $this->assertSame(75, Penilaian::untuk($this->sekolah->fresh())->kriteria());
        $this->assertNull(MataPelajaran::find($this->mpMtk)->kriteria);
    }

    public function test_detail_rapot_wali_menghitung_total_dan_rata_rata(): void
    {
        // Siti: Matematika 90, Bahasa Indonesia 85. Total 175, rata-rata 87.5.
        $this->actingAs($this->wali, 'guru')
            ->get('/wali/rapot/'.self::SISWA_2)
            ->assertOk()
            ->assertSee('<th class="text-center">175</th>', false)
            ->assertSee('<th class="text-center">87.5</th>', false);
    }
}
