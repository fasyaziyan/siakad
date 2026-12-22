<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Support\FotoProfil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guru, siswa dan kelas yang masih dipakai tidak bisa dihapus: admin mendapat
 * pesan yang jelas (dulu error 500), dan fotonya tetap ada (dulu terhapus
 * walau datanya tidak jadi dihapus).
 */
class HapusMasterTest extends TestCase
{
    private const GURU_BARU = '01JGURU000000000000BARU001';
    private const KELAS_KOSONG = 'KLS-000009';

    private function hapus(string $url)
    {
        return $this->actingAs($this->admin, 'user')
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->postJson($url);
    }

    private function pasangFoto(string $jenis, string $id): string
    {
        $path = FotoProfil::folder($jenis).'/foto-tes.jpg';
        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, 'foto');
        DB::table($jenis)->where('id_'.$jenis, $id)->update(['foto' => 'foto-tes.jpg']);

        return $path;
    }

    private function buatKelasKosong(): void
    {
        DB::table('kelas')->insert([
            'id_kelas' => self::KELAS_KOSONG, 'nama_kelas' => 'Z', 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_WALI, 'sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function buatSiswaBaru(): Siswa
    {
        $siswa = Siswa::findOrFail(self::SISWA_2)->replicate(['id_siswa']);
        $siswa->fill(['nisn' => '0099999999', 'nama' => 'Siswa Baru', 'email' => 'siswabaru@siakad.test']);
        $siswa->save();

        return $siswa;
    }

    // Guru

    public function test_guru_yang_masih_dipakai_tidak_terhapus_dan_fotonya_tetap_ada(): void
    {
        $foto = $this->pasangFoto('guru', self::GURU_WALI);

        $this->hapus('/guru/delete/'.self::GURU_WALI)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Guru Wali Kelas tidak bisa dihapus karena masih dipakai (1 mapel, 1 kelas sebagai wali). '
                .'Kalau guru ini tidak mengajar lagi, nonaktifkan saja dari halaman ubah guru.');

        $this->assertNotNull(Guru::find(self::GURU_WALI));
        $this->assertFileExists($foto);
    }

    public function test_guru_yang_hanya_jadi_pembina_ekskul_tidak_terhapus(): void
    {
        Guru::factory()->create(['id_guru' => self::GURU_BARU, 'nama_guru' => 'Guru Baru', 'email' => 'baru@siakad.test']);
        DB::table('ekstrakurikuler')->insert([
            'sekolah_id' => $this->sekolahId(), 'nama' => 'Pramuka', 'id_pembina' => self::GURU_BARU,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->hapus('/guru/delete/'.self::GURU_BARU)
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_contains($pesan, '1 ekstrakurikuler'));

        $this->assertNotNull(Guru::find(self::GURU_BARU));
    }

    public function test_guru_yang_tidak_dipakai_terhapus_beserta_fotonya(): void
    {
        Guru::factory()->create(['id_guru' => self::GURU_BARU, 'nama_guru' => 'Guru Baru', 'email' => 'baru@siakad.test']);
        $foto = $this->pasangFoto('guru', self::GURU_BARU);

        $this->hapus('/guru/delete/'.self::GURU_BARU)->assertOk();

        $this->assertNull(Guru::find(self::GURU_BARU));
        $this->assertFileDoesNotExist($foto);
    }

    // Siswa

    public function test_siswa_yang_masih_dipakai_tidak_terhapus_dan_fotonya_tetap_ada(): void
    {
        $foto = $this->pasangFoto('siswa', self::SISWA_1);

        $this->hapus('/siswa/delete/'.self::SISWA_1)
            ->assertStatus(422)
            ->assertJsonPath('message', 'Siswa Budi Santoso tidak bisa dihapus karena masih dipakai (2 nilai, 1 rapot). '
                .'Kalau siswa ini tidak bersekolah di sini lagi, catat lewat tombol Lulus/Keluar supaya rapornya tetap ada.');

        $this->assertNotNull(Siswa::find(self::SISWA_1));
        $this->assertFileExists($foto);
    }

    public function test_siswa_yang_hanya_punya_tabungan_tidak_terhapus(): void
    {
        // tabungan_siswa.id_siswa tidak punya foreign key: dulu siswanya
        // terhapus dan uang tabungannya tertinggal tanpa pemilik.
        $siswa = $this->buatSiswaBaru();
        DB::table('tabungan_siswa')->insert([
            'sekolah_id' => $this->sekolahId(), 'nomor' => 1, 'id_siswa' => $siswa->id_siswa, 'tanggal' => '2026-12-01',
            'jenis' => 'setor', 'jumlah' => 50000, 'oleh' => 'Admin', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->hapus('/siswa/delete/'.$siswa->id_siswa)
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_contains($pesan, '1 transaksi tabungan'));

        $this->assertNotNull(Siswa::find($siswa->id_siswa));
    }

    public function test_siswa_yang_tidak_dipakai_terhapus_beserta_foto_dan_riwayatnya(): void
    {
        $siswa = $this->buatSiswaBaru();
        $foto = $this->pasangFoto('siswa', $siswa->id_siswa);
        $this->assertSame(1, RiwayatKelas::where('id_siswa', $siswa->id_siswa)->count());

        $this->hapus('/siswa/delete/'.$siswa->id_siswa)->assertOk();

        $this->assertNull(Siswa::find($siswa->id_siswa));
        $this->assertSame(0, RiwayatKelas::where('id_siswa', $siswa->id_siswa)->count());
        $this->assertFileDoesNotExist($foto);
    }

    // Kelas

    public function test_kelas_yang_masih_dipakai_tidak_terhapus(): void
    {
        $this->hapus('/kelas/delete/'.self::KELAS)
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_starts_with($pesan, 'Kelas VII A tidak bisa dihapus karena masih dipakai (2 siswa, 2 mapel,')
                && str_contains($pesan, 'nonaktifkan saja'));

        $this->assertNotNull(Kelas::find(self::KELAS));
    }

    public function test_kelas_yang_hanya_punya_siswa_tidak_terhapus(): void
    {
        // siswa.id_kelas tidak punya foreign key: dulu kelasnya terhapus dan
        // siswanya tertinggal tanpa kelas.
        $this->buatKelasKosong();
        DB::table('siswa')->where('id_siswa', self::SISWA_2)->update(['id_kelas' => self::KELAS_KOSONG]);

        $this->hapus('/kelas/delete/'.self::KELAS_KOSONG)
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_contains($pesan, '(1 siswa)'));

        $this->assertNotNull(Kelas::find(self::KELAS_KOSONG));
    }

    public function test_kelas_yang_tidak_dipakai_terhapus(): void
    {
        $this->buatKelasKosong();

        $this->hapus('/kelas/delete/'.self::KELAS_KOSONG)->assertOk();

        $this->assertNull(Kelas::find(self::KELAS_KOSONG));
    }

    // Umum

    public function test_tanpa_ajax_kembali_ke_daftar_dengan_pesan(): void
    {
        foreach (['guru' => self::GURU_MAPEL, 'siswa' => self::SISWA_1, 'kelas' => self::KELAS] as $jenis => $id) {
            $this->actingAs($this->admin, 'user')->from("/$jenis")->followingRedirects()
                ->post("/$jenis/delete/$id")
                ->assertOk()->assertSee('tidak bisa dihapus karena masih dipakai');
            $this->assertDatabaseHas($jenis, ['id_'.$jenis => $id]);
        }
    }

    public function test_ditolak_foreign_key_saat_menghapus_tetap_dapat_pesan_dan_foto_tetap_ada(): void
    {
        Guru::factory()->create(['id_guru' => self::GURU_BARU, 'nama_guru' => 'Guru Baru', 'email' => 'baru@siakad.test']);
        $foto = $this->pasangFoto('guru', self::GURU_BARU);
        // Mapel diberikan ke guru ini tepat setelah pemakaiannya diperiksa.
        Guru::deleting(fn () => DB::table('mapel')->where('id_mapel', self::MAPEL_BINDO)->update(['id_guru' => self::GURU_BARU]));

        $this->hapus('/guru/delete/'.self::GURU_BARU)
            ->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_contains($pesan, 'masih dipakai data lain'));

        $this->assertNotNull(Guru::find(self::GURU_BARU));
        $this->assertFileExists($foto);
    }

    /** Tabel baru yang menunjuk guru, siswa atau kelas wajib masuk kolomPemakaian() atau dikecualikan di sini. */
    public function test_semua_kolom_yang_menunjuk_data_master_diperiksa(): void
    {
        $kolom = [
            Guru::class => ['id_guru', 'id_wali', 'id_pembina', 'id_koordinator'],
            Siswa::class => ['id_siswa'],
            Kelas::class => ['id_kelas'],
        ];
        $kecuali = [
            'guru.id_guru', 'siswa.id_siswa', 'kelas.id_kelas',
            // Ikut dihapus bersama siswanya, atau terhapus sendiri (notifikasi).
            'riwayat_kelas.id_siswa', 'orang_tua_siswa.id_siswa', 'notifikasi.id_siswa',
        ];

        foreach ($kolom as $model => $nama) {
            $diperiksa = array_map(fn ($k) => implode('.', $k), array_values($model::kolomPemakaian()));
            foreach (Schema::getTableListing(schemaQualified: false) as $tabel) {
                foreach (array_intersect($nama, Schema::getColumnListing($tabel)) as $k) {
                    if (! in_array("$tabel.$k", $kecuali, true)) {
                        $this->assertContains("$tabel.$k", $diperiksa, "$tabel.$k belum diperiksa sebelum menghapus ".class_basename($model));
                    }
                }
            }
        }
    }
}
