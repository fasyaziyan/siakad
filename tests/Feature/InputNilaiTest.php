<?php

namespace Tests\Feature;

use App\Models\MataPelajaran;
use App\Models\Nilai;
use Tests\TestCase;

/** Form input nilai guru: batas 0-100, tanda kriteria dan ringkasan setelah simpan. */
class InputNilaiTest extends TestCase
{
    private function simpan(array $nilai)
    {
        return $this->actingAs($this->guru, 'guru')
            ->from('/rapot/mapel/'.self::MAPEL_BINDO)
            ->post('/rapot/mapel/create', [
                'id_mapel' => [self::MAPEL_BINDO],
                'id_siswa' => [self::SISWA_1, self::SISWA_2],
                'nilai' => $nilai,
            ]);
    }

    private function nilaiBindo(): array
    {
        return Nilai::where('id_mapel', self::MAPEL_BINDO)->orderBy('id_siswa')->pluck('nilai', 'id_siswa')->all();
    }

    public function test_form_memakai_input_angka_dan_menandai_nilai_di_bawah_kriteria(): void
    {
        // Seed: Budi 70 (di bawah kriteria 75), Siti 85.
        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertSee('Siakad | Input Nilai', false)
            ->assertSee('type="number" min="0" max="100"', false)
            ->assertSee('name="nilai[0]"', false)
            ->assertSee('name="id_siswa[1]"', false)
            ->assertSee('Di bawah kriteria (75)')
            ->assertSeeInOrder(['data-jumlah="kosong">0<', 'data-jumlah="kurang">1<'], false);
    }

    public function test_nilai_di_luar_0_sampai_100_ditolak_per_baris(): void
    {
        $this->simpan([80, 101])
            ->assertRedirect('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertSessionHasErrors(['nilai.1' => 'Nilai harus 0 sampai 100.'])
            ->assertSessionDoesntHaveErrors('nilai.0');

        $this->simpan([-1, 80])->assertSessionHasErrors('nilai.0');
        $this->simpan(['delapan', 80])->assertSessionHasErrors(['nilai.0' => 'Nilai harus angka bulat.']);
        $this->simpan([80.5, 80])->assertSessionHasErrors('nilai.0');

        $this->assertSame([self::SISWA_1 => 70, self::SISWA_2 => 85], $this->nilaiBindo(), 'tidak ada nilai yang tersimpan');
    }

    public function test_pesan_error_dan_isian_lama_tampil_di_baris_yang_salah(): void
    {
        $this->simpan([80, 101]);

        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertSee('Nilai belum disimpan')
            ->assertSee('Nilai harus 0 sampai 100.')
            ->assertSee('value="101"', false)
            ->assertSee('value="80"', false);
    }

    public function test_nilai_kosong_boleh_dan_ringkasan_tampil_setelah_simpan(): void
    {
        $this->simpan([60, null])
            ->assertRedirect(route('raport.mapel'))
            ->assertSessionHas('success', 'Nilai Bahasa Indonesia disimpan: 1 siswa dinilai, 1 belum dinilai, 1 di bawah kriteria (75).');

        $this->assertSame([self::SISWA_1 => 60, self::SISWA_2 => null], $this->nilaiBindo());
    }

    public function test_kriteria_mata_pelajaran_menggantikan_kriteria_bawaan(): void
    {
        MataPelajaran::whereKey($this->mpBindo)->update(['kriteria' => 65]);

        // Budi 70 tidak lagi di bawah kriteria Bahasa Indonesia (65).
        $this->actingAs($this->guru, 'guru')->get('/rapot/mapel/'.self::MAPEL_BINDO)
            ->assertOk()
            ->assertDontSee('Di bawah kriteria')
            ->assertSee('di bawah kriteria (65)')
            ->assertSeeInOrder(['data-jumlah="kosong">0<', 'data-jumlah="kurang">0<'], false);

        $this->simpan([60, 90])->assertSessionHas('success', 'Nilai Bahasa Indonesia disimpan: 2 siswa dinilai, 1 di bawah kriteria (65).');
    }
}
