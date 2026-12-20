<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Siswa;
use Tests\TestCase;

/** Relasi hasMany yang dulu salah ketik (hashMany) dan error kalau dipanggil. */
class RelasiModelTest extends TestCase
{
    public function test_relasi_kelas(): void
    {
        $kelas = Kelas::findOrFail(self::KELAS);

        $this->assertCount(2, $kelas->siswa);
        $this->assertCount(2, $kelas->mapel);
        $this->assertCount(2, $kelas->rapot);
    }

    public function test_relasi_kurikulum(): void
    {
        $kurikulum = Kurikulum::findOrFail(self::KURIKULUM);

        $this->assertCount(1, $kurikulum->kelas);
        $this->assertCount(2, $kurikulum->rapot);
        $this->assertCount(4, $kurikulum->nilai);
    }

    public function test_relasi_guru_dan_siswa(): void
    {
        $wali = Guru::findOrFail(self::GURU_WALI);
        $this->assertSame([self::KELAS], $wali->kelas->pluck('id_kelas')->all());
        $this->assertSame([self::MAPEL_MTK], $wali->mapel->pluck('id_mapel')->all());
        $this->assertCount(0, $wali->detgurus);

        $this->assertCount(1, Siswa::findOrFail(self::SISWA_1)->rapot);
    }

    public function test_eager_loading(): void
    {
        $kelas = Kelas::with(['siswa', 'mapel', 'rapot'])->get();
        $this->assertCount(2, $kelas->first()->siswa);

        $guru = Guru::with(['kelas', 'mapel'])->orderBy('nama_guru')->get();
        $this->assertSame(['Guru Mapel', 'Wali Kelas'], $guru->pluck('nama_guru')->all());
        $this->assertCount(1, $guru->last()->kelas);
    }
}
