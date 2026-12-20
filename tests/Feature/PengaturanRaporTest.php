<?php

namespace Tests\Feature;

use App\Models\AnggotaEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Rapot;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Services\RapotService;
use App\Support\PengaturanRapor;
use Tests\TestCase;

/** Pengaturan rapor per sekolah: komponen yang dipakai, kolom tambahan, kertas dan tempat. */
class PengaturanRaporTest extends TestCase
{
    private function cetakBudi(): string
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $data = app(RapotService::class)->kelasSekarang($siswa);

        return view('rapot.cetak', $data->toView() + ['siswa' => $siswa, 'no' => 1])->render();
    }

    private function atur(array $data): void
    {
        PengaturanRapor::simpan($this->sekolah, $data);
    }

    public function test_bawaan_sama_dengan_rapor_sebelumnya(): void
    {
        $rapor = PengaturanRapor::untuk();
        foreach (array_keys(PengaturanRapor::KOMPONEN) as $komponen) {
            $this->assertTrue($rapor->pakai($komponen), $komponen);
        }
        $this->assertFalse($rapor->kolom('kriteria'));
        $this->assertFalse($rapor->kolom('predikat'));
        $this->assertSame('a4', $rapor->kertas());
        $this->assertSame('a4', $rapor->ukuranPdf());
        $this->assertNull($rapor->tempat());
        $this->assertSame(['kokurikuler' => 'B', 'ekskul' => 'C', 'presensi' => 'D', 'catatan_wali' => 'E'], $rapor->hurufBagian());

        $html = $this->cetakBudi();
        $this->assertMatchesRegularExpression('/A\. INTRAKURIKULER.*B\. KOKURIKULER.*C\. EKSTRAKURIKULER.*D\. KETIDAKHADIRAN.*E\. CATATAN WALI KELAS.*Orang Tua\/Wali Siswa/s', $html);
        $this->assertStringNotContainsString('PREDIKAT</td>', str_replace('EKSTRAKURIKULER', '', explode('B. KOKURIKULER', $html)[0]));
    }

    public function test_admin_mengubah_pengaturan_rapor(): void
    {
        $this->actingAs($this->admin, 'user')->get('/pengaturan-rapor')->assertOk()
            ->assertSee('Komponen rapor')->assertSee('Ekstrakurikuler')->assertSee('F4/Folio');

        $this->actingAs($this->admin, 'user')->post('/pengaturan-rapor', [
            'komponen' => ['kokurikuler' => '1', 'presensi' => '1', 'catatan_wali' => '1'],
            'kolom' => ['predikat' => '1'],
            'kertas' => 'f4',
            'tempat' => '  Kediri ',
        ])->assertRedirect('/pengaturan-rapor')->assertSessionHas('success', 'Pengaturan rapor disimpan.');

        $rapor = PengaturanRapor::untuk($this->sekolah->fresh());
        $this->assertFalse($rapor->pakai('ekskul'));
        $this->assertFalse($rapor->pakai('ttd_ortu'));
        $this->assertTrue($rapor->pakai('kokurikuler'));
        $this->assertTrue($rapor->kolom('predikat'));
        $this->assertFalse($rapor->kolom('kriteria'));
        $this->assertSame([0, 0, 609.45, 935.43], $rapor->ukuranPdf());
        $this->assertSame('Kediri', $rapor->tempat());

        $this->actingAs($this->admin, 'user')->post('/pengaturan-rapor', ['kertas' => 'letter'])
            ->assertSessionHasErrors(['kertas' => 'Ukuran kertas tidak dikenal.']);
    }

    public function test_hanya_admin_yang_bisa_mengatur_rapor(): void
    {
        $this->actingAs($this->wali, 'guru')->get('/pengaturan-rapor')->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->post('/pengaturan-rapor', ['kertas' => 'f4'])->assertForbidden();
        $this->assertSame('a4', PengaturanRapor::untuk($this->sekolah->fresh())->kertas());
    }

    public function test_komponen_yang_dimatikan_tidak_tampil_dan_huruf_bagian_bergeser(): void
    {
        $pramuka = Ekstrakurikuler::create(['nama' => 'Pramuka', 'wajib' => true]);
        AnggotaEkskul::create(['id_ekskul' => $pramuka->id, 'id_siswa' => self::SISWA_1, 'id_kuri' => self::KURIKULUM, 'predikat' => 'SB']);
        Rapot::updateOrCreate(['id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM], ['keterangan' => 'Rajin sekali.', 'sakit' => 2]);

        $this->atur(['komponen' => ['kokurikuler' => false, 'presensi' => false, 'ttd_ortu' => false], 'kolom' => ['kriteria' => true, 'predikat' => true], 'tempat' => 'Kediri']);

        $html = $this->cetakBudi();
        $this->assertMatchesRegularExpression('/A\. INTRAKURIKULER.*KRITERIA.*NILAI AKHIR.*PREDIKAT.*B\. EKSTRAKURIKULER.*Pramuka.*C\. CATATAN WALI KELAS.*Rajin sekali\..*Kediri, /s', $html);
        $this->assertStringNotContainsString('KOKURIKULER</p>', str_replace('B. EKSTRAKURIKULER', '', $html));
        $this->assertStringNotContainsString('KETIDAKHADIRAN', $html);
        $this->assertStringNotContainsString('Orang Tua/Wali Siswa', $html);

        // Halaman rapor juga mengikuti.
        $this->atur(['komponen' => ['ekskul' => false]]);
        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)->assertOk()
            ->assertSee('Rajin sekali.')->assertDontSee('Pramuka')->assertDontSee('name="sakit"', false);
    }

    public function test_menyimpan_catatan_tidak_menghapus_isian_komponen_yang_dimatikan(): void
    {
        Rapot::updateOrCreate(['id_siswa' => self::SISWA_1, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM], ['keterangan' => 'Lama', 'sakit' => 3, 'izin' => 1, 'alpa' => 0]);
        $this->atur(['komponen' => ['presensi' => false]]);

        // Form tanpa ketidakhadiran mengirim isian kosong.
        $this->actingAs($this->wali, 'guru')
            ->post('/wali/catatan', ['id_siswa' => self::SISWA_1, 'keterangan' => 'Baru', 'sakit' => '', 'izin' => '', 'alpa' => ''])
            ->assertOk();

        $rapot = Rapot::where('id_siswa', self::SISWA_1)->sole();
        $this->assertSame('Baru', $rapot->keterangan);
        $this->assertSame([3, 1, 0], [(int) $rapot->sakit, (int) $rapot->izin, (int) $rapot->alpa]);
    }

    public function test_pengaturan_rapor_milik_sekolahnya_sendiri(): void
    {
        $lain = Sekolah::create(['slug' => 'lain', 'nama' => 'Sekolah Lain', 'jenjang' => 'smp', 'naungan' => 'kemendikdasmen', 'aktif' => true]);
        $this->atur(['kertas' => 'f4', 'komponen' => ['ekskul' => false]]);

        $this->assertSame('a4', PengaturanRapor::untuk($lain)->kertas());
        $this->assertTrue(PengaturanRapor::untuk($lain)->pakai('ekskul'));
        // Pengaturan penilaian sekolah tidak ikut berubah.
        $this->assertSame(75, \App\Support\Penilaian::untuk($this->sekolah->fresh())->kriteria());
    }
}
