<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\PenerbitanRapor;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Halaman Akhir Semester: urutan langkah, peringatan rapor belum lengkap, dan kenaikan kelas yang menunggu. */
class AkhirSemesterTest extends TestCase
{
    private const KELAS_8 = 'KLS-000008';

    private function admin(): static
    {
        return $this->actingAs($this->admin, 'user');
    }

    private function terbitkan(array $tambahan = [])
    {
        return $this->admin()->post('/penerbitan-rapor/terbitkan', $tambahan + [
            'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-20',
        ]);
    }

    /** Siti belum punya nilai Matematika dan catatan wali. */
    private function buatBelumLengkap(): void
    {
        PenerbitanRapor::query()->delete();
        DB::table('detnilai')->where('id_siswa', self::SISWA_2)->where('id_mapel', self::MAPEL_MTK)->update(['nilai' => null]);
        DB::table('rapot')->where('id_siswa', self::SISWA_2)->update(['keterangan' => null]);
    }

    /** Semester berjalan menjadi Genap, dengan kelas VIII A di semester yang sama. */
    private function jadikanGenap(): void
    {
        DB::table('kurikulum')->where('id_kuri', self::KURIKULUM)->update(['semester' => 'Genap']);
        $n = ['sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now()];
        DB::table('tingkat')->insert($n + ['id_tingkat' => 'TKT-000008', 'nama_tingkat' => 'VIII']);
        DB::table('kelas')->insert($n + [
            'id_kelas' => self::KELAS_8, 'nama_kelas' => 'A', 'id_tingkat' => 'TKT-000008', 'id_kuri' => self::KURIKULUM, 'id_wali' => self::GURU_MAPEL,
        ]);
    }

    private function tutupGenap(): void
    {
        $this->jadikanGenap();
        $this->tutupInputNilai();
        $this->admin()->post('/semester/siapkan', ['asal' => self::KURIKULUM]);
        $this->admin()->post('/semester/tutup', [
            'asal' => self::KURIKULUM, 'tujuan' => Kurikulum::where('tahun_ajaran', '2027/2028')->sole()->id_kuri, 'konfirmasi' => '1',
        ])->assertRedirect('/semester')->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn ($pesan) => str_contains($pesan, 'Lanjutkan dengan kenaikan kelas.'));
    }

    public function test_langkah_terbuka_berurutan(): void
    {
        PenerbitanRapor::query()->delete();

        // Input nilai masih dibuka: langkah lain belum bisa dikerjakan.
        $this->admin()->get('/semester')->assertOk()
            ->assertSee('Semester Ganjil 2026/2027')->assertSee('Tutup input nilai')
            ->assertDontSee('Tanggal rapor VII A')->assertDontSee('name="konfirmasi"', false)
            ->assertDontSee('Kenaikan kelas dan kelulusan');

        $this->admin()->post('/semester/tutup-input')->assertRedirect('/semester')->assertSessionHas('success');
        $this->assertFalse(Jadwal::adaYangBuka());

        // Rapor belum terbit: semester berikutnya belum bisa dibuat, kecuali dilewati.
        $this->admin()->get('/semester')->assertSee('Tanggal rapor VII A')->assertSee('0 dari 1 kelas terbit')
            ->assertDontSee('Buat Genap 2026/2027');
        $this->admin()->get('/semester?lewati=1')->assertSee('Buat Genap 2026/2027');

        $this->terbitkan(['dari' => 'semester'])->assertRedirect('/semester')->assertSessionHas('success');
        $this->admin()->get('/semester')->assertSee('1 dari 1 kelas terbit')->assertSee('20 Desember 2026')
            ->assertSee('Buat Genap 2026/2027')->assertDontSee('name="konfirmasi"', false);

        $this->admin()->post('/semester/siapkan', ['asal' => self::KURIKULUM])->assertRedirect('/semester')
            ->assertSessionHas('success', 'Semester Genap 2026/2027 siap dipakai.');
        // Ditekan dua kali tidak membuat semester kembar.
        $this->admin()->post('/semester/siapkan', ['asal' => self::KURIKULUM]);
        $genap = Kurikulum::where('tahun_ajaran', '2026/2027')->where('semester', 'Genap')->sole();
        $this->admin()->get('/semester')->assertSee('name="konfirmasi"', false)->assertSee('value="'.$genap->id_kuri.'"', false);

        $this->admin()->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => $genap->id_kuri, 'konfirmasi' => '1'])
            ->assertRedirect('/semester')->assertSessionHasNoErrors();
        // Setelah Ganjil tidak ada kenaikan kelas: langsung semester baru.
        $this->admin()->get('/semester')->assertOk()->assertSee('Semester Genap 2026/2027')
            ->assertSee('belum punya nilai')->assertDontSee('Naikkan atau luluskan');
    }

    public function test_tutup_semester_ditolak_selama_input_nilai_dibuka(): void
    {
        $this->admin()->post('/semester/siapkan', ['asal' => self::KURIKULUM]);
        $genap = Kurikulum::where('semester', 'Genap')->sole();

        $this->admin()->from('/semester')
            ->post('/semester/tutup', ['asal' => self::KURIKULUM, 'tujuan' => $genap->id_kuri, 'konfirmasi' => '1'])
            ->assertRedirect('/semester')->assertSessionHasErrors(['asal' => 'Input nilai masih dibuka. Tutup input nilai dulu.']);

        $this->assertSame(self::KURIKULUM, Kelas::findOrFail(self::KELAS)->id_kuri);
    }

    public function test_tahun_ajaran_yang_tidak_dikenali_dibuat_lewat_pengaturan(): void
    {
        DB::table('kurikulum')->where('id_kuri', self::KURIKULUM)->update(['tahun_ajaran' => '2026']);
        $this->tutupInputNilai();

        $this->admin()->get('/semester?lewati=1')->assertOk()->assertSee('Tambah tahun ajaran');
        $this->admin()->post('/semester/siapkan', ['asal' => self::KURIKULUM])->assertSessionHasErrors('asal');
        $this->admin()->post('/semester/siapkan', ['asal' => 'KRK-999999'])->assertNotFound();
        $this->assertSame(1, Kurikulum::count());
    }

    public function test_kelas_di_dua_semester_menutup_yang_lama_ke_semester_yang_sama(): void
    {
        $this->jadikanGenap();
        $this->tutupInputNilai();
        DB::table('kurikulum')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kuri' => 'KRK-000009', 'tahun_ajaran' => '2027/2028', 'semester' => 'Ganjil',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('kelas')->where('id_kelas', self::KELAS_8)->update(['id_kuri' => 'KRK-000009']);

        $this->admin()->get('/semester')->assertOk()->assertSee('Kelas memakai lebih dari satu semester')
            ->assertSee('name="tujuan" value="KRK-000009"', false);
    }

    public function test_rapor_belum_lengkap_diperingatkan_sebelum_terbit(): void
    {
        $this->buatBelumLengkap();
        $periksa = route('rapor_kelas.periksa', ['kelas' => self::KELAS, 'kuri' => self::KURIKULUM, 'tanggal' => '2026-12-20', 'dari' => 'semester']);

        $this->terbitkan(['dari' => 'semester'])->assertRedirect($periksa)->assertSessionHasNoErrors();
        $this->assertSame(0, PenerbitanRapor::count());

        $this->admin()->get($periksa)->assertOk()
            ->assertSee('1 rapor kelas VII A belum lengkap')
            ->assertSeeInOrder(['Siti Aminah', 'Nilai Matematika', 'Wali Kelas', 'Catatan wali', 'Wali kelas, Wali Kelas'])
            ->assertDontSee('Budi Santoso');

        // Tanpa centang tetap ditolak di server.
        $this->terbitkan(['dari' => 'semester', 'peringatan' => '1'])->assertRedirect($periksa)->assertSessionHasErrors('tetap');
        $this->assertSame(0, PenerbitanRapor::count());

        $this->terbitkan(['dari' => 'semester', 'peringatan' => '1', 'tetap' => '1'])->assertRedirect('/semester')->assertSessionHas('success');
        $this->assertSame('2026-12-20', PenerbitanRapor::sole()->tanggal->toDateString());
    }

    public function test_peringatan_menyebut_mapel_yang_baris_nilainya_belum_ada(): void
    {
        $this->buatBelumLengkap();
        DB::table('detnilai')->where('id_siswa', self::SISWA_2)->where('id_mapel', self::MAPEL_BINDO)->delete();

        $this->admin()->get('/penerbitan-rapor/'.self::KELAS.'/periksa?kuri='.self::KURIKULUM)->assertOk()
            ->assertSee('Nilai Matematika')->assertSee('Nilai Bahasa Indonesia');
        $this->actingAs($this->wali, 'guru');
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->wali, 'guru')->get('/penerbitan-rapor/'.self::KELAS.'/periksa')->assertForbidden();
    }

    public function test_kenaikan_kelas_menunggu_setelah_genap_ditutup(): void
    {
        $this->tutupGenap();

        $this->admin()->get('/semester')->assertOk()
            ->assertSee('Semester Genap 2026/2027 sudah ditutup')->assertSee('Semester Ganjil 2027/2028')
            ->assertSee('2 siswa')->assertSee('Naikkan atau luluskan');

        // Semua siswa sudah dipindahkan: halaman kembali ke semester berjalan.
        $this->admin()->post('/semester/kenaikan', [
            'kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => self::KELAS_8, self::SISWA_2 => 'lulus'], 'tanggal_lulus' => '2027-06-20',
        ])->assertSessionHas('success');
        $this->assertSame(self::KELAS_8, Siswa::findOrFail(self::SISWA_1)->id_kelas);
        $this->admin()->get('/semester')->assertOk()->assertDontSee('Naikkan atau luluskan')->assertSee('Input nilai ditutup');
    }

    public function test_kenaikan_kelas_bisa_ditandai_selesai_walau_ada_yang_tinggal_kelas(): void
    {
        $this->tutupGenap();

        $this->admin()->post('/semester/kenaikan/selesai')->assertRedirect('/semester')->assertSessionHas('success');
        $this->admin()->get('/semester')->assertOk()->assertDontSee('Naikkan atau luluskan')->assertSee('Input nilai ditutup');
        $this->assertSame(self::KELAS, Siswa::findOrFail(self::SISWA_1)->id_kelas);
    }

    public function test_kelas_diurutkan_menurut_tingkat(): void
    {
        $this->jadikanGenap();
        $n = ['sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now()];
        DB::table('tingkat')->insert($n + ['id_tingkat' => 'TKT-000009', 'nama_tingkat' => 'IX']);
        DB::table('kelas')->insert($n + [
            'id_kelas' => 'KLS-000009', 'nama_kelas' => 'A', 'id_tingkat' => 'TKT-000009', 'id_kuri' => self::KURIKULUM, 'id_wali' => self::GURU_MAPEL,
        ]);

        $this->admin()->get('/penerbitan-rapor')->assertOk()->assertSeeInOrder(['VII - A', 'VIII - A', 'IX - A']);
        $this->admin()->get('/semester/kenaikan')->assertOk()->assertSeeInOrder(['VII - A', 'VIII - A', 'IX - A']);
    }

    public function test_sekolah_tanpa_kelas_diarahkan_ke_persiapan(): void
    {
        DB::table('kelas')->update(['id_kuri' => null]);

        $this->admin()->get('/semester')->assertOk()->assertSee('Belum ada kelas yang memakai semester');
    }
}
