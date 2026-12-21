<?php

namespace Tests\Feature;

use App\Models\JenisTagihan;
use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Support\ModulSekolah;
use App\Support\SekolahAktif;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Notifikasi orang tua untuk alpa (modul presensi) dan tagihan (modul keuangan). */
class NotifikasiAlpaTagihanTest extends TestCase
{
    private OrangTua $ibu;

    protected function setUp(): void
    {
        parent::setUp();
        // Senin, 15 Februari 2027 pukul 09.00 WIB.
        $this->travelTo('2027-02-15 02:00:00');
        ModulSekolah::simpan($this->sekolah, ['ortu' => true, 'notifikasi' => true, 'presensi' => true, 'keuangan' => true]);
        foreach ([self::SISWA_1, self::SISWA_2] as $id) {
            RiwayatKelas::catatSekarang(Siswa::findOrFail($id));
        }
        RiwayatKelas::query()->update(['created_at' => now()->subDays(30)]);

        $this->ibu = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => '081234567890', 'password' => Hash::make(self::PASSWORD), 'aktif' => true]);
        $this->ibu->harus_ganti_password = false;
        $this->ibu->save();
        $this->ibu->anak()->sync([self::SISWA_1]);
    }

    private function isi(string $tanggal, array $status)
    {
        return $this->actingAs($this->wali, 'guru')->post('/presensi/kelas/'.self::KELAS, ['tanggal' => $tanggal, 'status' => $status])
            ->assertSessionHasNoErrors();
    }

    private function notifikasi(): \Illuminate\Support\Collection
    {
        return $this->ibu->kotakNotifikasi()->orderBy('id')->get();
    }

    public function test_alpa_diberitahukan_setelah_jeda_dan_ditarik_kalau_dikoreksi(): void
    {
        $this->isi('2027-02-15', [self::SISWA_1 => 'A', self::SISWA_2 => 'H']);
        $this->assertCount(1, $this->notifikasi());
        $n = $this->notifikasi()->first();
        $this->assertSame('alpa', $n->jenis);
        $this->assertStringContainsString('Senin, 15 Februari 2027', $n->isi);
        $this->assertTrue($n->tampil_pada->isFuture());

        // Disimpan ulang tetap satu notifikasi.
        $this->isi('2027-02-15', [self::SISWA_1 => 'A', self::SISWA_2 => 'H']);
        $this->assertCount(1, $this->notifikasi());

        // Dikoreksi jadi sakit dalam jeda: ditarik.
        $this->isi('2027-02-15', [self::SISWA_1 => 'S', self::SISWA_2 => 'H']);
        $this->assertCount(0, $this->notifikasi());

        // Alpa lagi lalu lewat jeda: tampil dan tidak ditarik lagi.
        $this->isi('2027-02-15', [self::SISWA_1 => 'A', self::SISWA_2 => 'H']);
        $this->travel(20)->minutes();
        $this->isi('2027-02-15', [self::SISWA_1 => 'I', self::SISWA_2 => 'H']);
        $this->assertCount(1, $this->notifikasi());
    }

    public function test_hapus_presensi_menarik_notifikasi_dan_presensi_lama_tidak_dikabarkan(): void
    {
        $this->isi('2027-02-15', [self::SISWA_1 => 'A']);
        $this->actingAs($this->wali, 'guru')->post('/presensi/kelas/'.self::KELAS.'/hapus', ['tanggal' => '2027-02-15']);
        $this->assertCount(0, $this->notifikasi());

        // Kemarin masih dikabarkan, seminggu lalu tidak.
        $this->isi('2027-02-14', [self::SISWA_1 => 'A']);
        $this->isi('2027-02-08', [self::SISWA_1 => 'A']);
        $this->assertCount(1, $this->notifikasi());
        $this->assertStringContainsString('14 Februari 2027', $this->notifikasi()->first()->isi);
    }

    public function test_alpa_tidak_dikabarkan_kalau_dimatikan_orang_tua_atau_modul_mati(): void
    {
        $this->ibu->forceFill(['notifikasi' => ['jenis' => ['alpa' => false]]])->save();
        $this->isi('2027-02-15', [self::SISWA_1 => 'A']);
        $this->assertCount(0, $this->notifikasi());

        $this->ibu->forceFill(['notifikasi' => null])->save();
        ModulSekolah::simpan($this->sekolah, ['notifikasi' => false]);
        $this->isi('2027-02-15', [self::SISWA_1 => 'H']);
        $this->isi('2027-02-15', [self::SISWA_1 => 'A']);
        $this->assertCount(0, $this->notifikasi());
    }

    private function tagihan(array $isi): TagihanSiswa
    {
        $spp = JenisTagihan::firstOrCreate(['nama' => 'SPP'], ['periode' => 'bulanan', 'nominal' => 150000]);

        return TagihanSiswa::create($isi + ['id_siswa' => self::SISWA_1, 'jenis_tagihan_id' => $spp->id, 'id_kelas' => self::KELAS, 'nominal' => 150000]);
    }

    private function jalankanPengingat(): void
    {
        SekolahAktif::set(null);
        $this->artisan('siakad:pengingat-tagihan', ['--sekarang' => true])->assertSuccessful();
    }

    public function test_pengingat_tagihan_jatuh_tempo_dan_lewat(): void
    {
        $this->tagihan(['nama' => 'SPP Februari 2027', 'bulan' => '2027-02-01', 'jatuh_tempo' => '2027-02-18']);
        $lewat = $this->tagihan(['nama' => 'SPP Januari 2027', 'bulan' => '2027-01-01', 'jatuh_tempo' => '2027-02-08']);
        $lunas = $this->tagihan(['nama' => 'Seragam', 'jatuh_tempo' => '2027-02-15']);
        $lunas->forceFill(['dibayar' => 150000])->save();
        // Tagihan lama yang tidak jatuh pada hari pengingat: tidak disebut.
        $this->tagihan(['nama' => 'SPP Desember 2026', 'bulan' => '2026-12-01', 'jatuh_tempo' => '2027-01-10'])
            ->forceFill(['created_at' => now()->subMonth()])->save();
        // Tagihan bulan depan yang diterbitkan jauh hari: belum berlaku, tidak ikut total.
        $this->tagihan(['nama' => 'SPP April 2027', 'bulan' => '2027-04-01', 'jatuh_tempo' => '2027-04-10']);
        TagihanSiswa::query()->update(['created_at' => now()->subWeek()]);

        $this->jalankanPengingat();
        $n = $this->notifikasi();
        $this->assertCount(1, $n);
        $this->assertSame('tagihan', $n[0]->jenis);
        $this->assertSame('Tagihan Budi Santoso lewat jatuh tempo', $n[0]->judul);
        $this->assertStringContainsString('SPP Januari 2027 Rp 150.000, lewat jatuh tempo sejak 8 Februari 2027', $n[0]->isi);
        $this->assertStringContainsString('SPP Februari 2027 Rp 150.000, jatuh tempo 18 Februari 2027', $n[0]->isi);
        $this->assertStringNotContainsString('Seragam', $n[0]->isi);
        $this->assertStringNotContainsString('Desember', $n[0]->isi);
        $this->assertStringNotContainsString('April', $n[0]->isi);
        // Total semua yang sudah berlaku dan belum lunas, termasuk Desember yang tidak disebut.
        $this->assertStringContainsString('Total yang belum dibayar: Rp 450.000', $n[0]->isi);

        // Dijalankan lagi di hari yang sama: tidak ganda.
        $this->jalankanPengingat();
        $this->assertCount(1, $this->notifikasi());

        // Besok tidak ada yang jatuh pada hari pengingat.
        $this->travel(1)->days();
        $this->jalankanPengingat();
        $this->assertCount(1, $this->notifikasi());

        // Lunas sebelum hari pengingat berikutnya: tidak diingatkan.
        $lewat->forceFill(['dibayar' => 150000])->save();
        $this->travelTo('2027-02-18 02:00:00');
        $this->jalankanPengingat();
        $this->assertCount(2, $this->notifikasi());
        $this->assertStringContainsString('jatuh tempo hari ini', $this->notifikasi()->last()->isi);
        $this->assertStringNotContainsString('Januari', $this->notifikasi()->last()->isi);
    }

    public function test_tagihan_baru_dan_tagihan_bulan_depan(): void
    {
        $this->admin->refresh();
        $spp = JenisTagihan::create(['nama' => 'SPP', 'periode' => 'bulanan', 'nominal' => 150000]);
        $this->actingAs($this->admin, 'user')->post('/keuangan/terbitkan', [
            'jenis_tagihan_id' => $spp->id, 'nominal' => '150.000', 'sasaran' => 'kelas', 'kelas' => [self::KELAS],
            'bulan_mulai' => '2027-02', 'bulan_sampai' => '2027-03',
        ])->assertSessionHasNoErrors();

        $this->travel(2)->hours();
        $this->jalankanPengingat();
        $this->assertCount(1, $this->notifikasi());
        $this->assertStringContainsString('SPP Februari 2027', $this->notifikasi()->first()->isi);
        $this->assertStringNotContainsString('Maret', $this->notifikasi()->first()->isi);
        $this->assertSame('Tagihan Budi Santoso', $this->notifikasi()->first()->judul);

        // Tanggal 1 Maret: SPP Maret mulai berlaku.
        $this->travelTo('2027-03-01 02:00:00');
        $this->jalankanPengingat();
        $this->assertCount(2, $this->notifikasi());
        $this->assertStringContainsString('SPP Maret 2027', $this->notifikasi()->last()->isi);
    }

    public function test_pengingat_hanya_pada_jamnya_dan_butuh_modul_keuangan(): void
    {
        $this->tagihan(['nama' => 'SPP Februari 2027', 'bulan' => '2027-02-01', 'jatuh_tempo' => '2027-02-18']);
        TagihanSiswa::query()->update(['created_at' => now()->subWeek()]);

        // Pukul 09.00 WIB, jam pengingat bawaan 07.00: dilewati.
        SekolahAktif::set(null);
        $this->artisan('siakad:pengingat-tagihan')->assertSuccessful();
        $this->assertCount(0, $this->notifikasi());

        config(['siakad.notifikasi.jam_pengingat' => 9]);
        ModulSekolah::simpan($this->sekolah, ['keuangan' => false]);
        $this->artisan('siakad:pengingat-tagihan')->assertSuccessful();
        $this->assertCount(0, $this->notifikasi());

        ModulSekolah::simpan($this->sekolah, ['keuangan' => true]);
        $this->artisan('siakad:pengingat-tagihan')->assertSuccessful();
        $this->assertCount(1, $this->notifikasi());
        $this->assertInstanceOf(Notifikasi::class, $this->notifikasi()->first());
    }
}
