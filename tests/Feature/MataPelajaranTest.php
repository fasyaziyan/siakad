<?php

namespace Tests\Feature;

use App\Models\Mapel;
use App\Models\MataPelajaran;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Services\KunciRapot;
use App\Services\RapotService;
use App\Support\KatalogMapel;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Katalog mata pelajaran per sekolah dan penugasan mengajar per kelas
 * (mapel = mata pelajaran di satu kelas dengan gurunya).
 */
class MataPelajaranTest extends TestCase
{
    use SeedsSekolahLain;

    private const MIGRATION = '2026_12_28_000000_create_mata_pelajaran.php';

    private function admin()
    {
        return $this->actingAs($this->admin, 'user');
    }

    /** Sekolah kedua; setelah itu sekolah pertama dibuka di HOST_A. */
    private function denganSekolahLain(): string
    {
        $this->seedSekolahLain();

        return self::HOST_A;
    }

    // Katalog

    public function test_katalog_tampil_urut_dan_tanpa_data_sekolah_lain(): void
    {
        $a = $this->denganSekolahLain();
        $this->admin()->get($a.'/mata-pelajaran')->assertOk()
            ->assertSeeInOrder(['BIND', 'Bahasa Indonesia', 'MTK', 'Matematika'])
            ->assertDontSee('Fisika Sekolah Lain');
    }

    public function test_tambah_mata_pelajaran_dengan_kode_otomatis(): void
    {
        $this->admin()->post('/mata-pelajaran', ['nama' => '  Ilmu Pengetahuan   Alam ', 'kelompok' => 'umum'])
            ->assertSessionHasNoErrors()->assertRedirect(route('mata-pelajaran.index'));

        $mp = MataPelajaran::where('nama', 'Ilmu Pengetahuan Alam')->firstOrFail();
        $this->assertSame('IPA', $mp->kode);
        $this->assertSame(KatalogMapel::urutan('IPA'), $mp->urutan);
        $this->assertSame($this->sekolah->id, $mp->sekolah_id);
    }

    public function test_kode_dan_nama_unik_per_sekolah(): void
    {
        $this->admin()->post('/mata-pelajaran', ['nama' => 'matematika', 'kode' => 'mtk', 'kelompok' => 'umum'])
            ->assertSessionHasErrors(['nama', 'kode']);

        // Kode dan nama yang dipakai sekolah lain boleh.
        $this->admin()->post('/mata-pelajaran', ['nama' => 'Fisika Sekolah Lain', 'kode' => 'fis', 'kelompok' => 'umum'])
            ->assertSessionHasNoErrors();
        $this->assertSame('FIS', MataPelajaran::where('nama', 'Fisika Sekolah Lain')->value('kode'));

        $this->admin()->post('/mata-pelajaran', ['nama' => 'Kimia', 'kode' => 'KI MIA', 'kelompok' => 'umum'])
            ->assertSessionHasErrors('kode');
        $this->admin()->post('/mata-pelajaran', ['nama' => 'Kimia', 'kelompok' => 'lain'])
            ->assertSessionHasErrors('kelompok');
    }

    public function test_ganti_nama_ikut_mengganti_nama_mapel_di_kelas_tapi_tidak_rapot_terkunci(): void
    {
        app(KunciRapot::class)->kunci(RiwayatKelas::catatSekarang(Siswa::findOrFail(self::SISWA_1)), 'Admin Sekolah');

        $this->admin()->post('/mata-pelajaran/update/'.$this->mpMtk, ['nama' => 'Matematika Wajib', 'kode' => 'MTK', 'kelompok' => 'umum', 'urutan' => 5])
            ->assertSessionHasNoErrors();

        $this->assertSame('Matematika Wajib', Mapel::findOrFail(self::MAPEL_MTK)->nama_mapel);
        $this->assertSame('Matematika', DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->value('snapshot_nama_mapel'));

        $rapot = app(RapotService::class);
        $this->assertSame(['Matematika Wajib', 'Bahasa Indonesia'], $rapot->kelasSekarang(Siswa::findOrFail(self::SISWA_2))->nilai->pluck('nama_mapel')->all());
    }

    public function test_hapus_ditolak_kalau_dipakai_kelas(): void
    {
        $this->admin()->post('/mata-pelajaran/delete/'.$this->mpMtk, [], $this->ajaxHeaders())->assertStatus(422)
            ->assertJsonPath('message', fn ($pesan) => str_contains($pesan, 'dipakai di 1 kelas'));
        $this->assertNotNull(MataPelajaran::find($this->mpMtk));

        $ipa = $this->mataPelajaranBaru('IPA', 'IPA');
        $this->admin()->post('/mata-pelajaran/delete/'.$ipa, [], $this->ajaxHeaders())->assertOk();
        $this->assertNull(MataPelajaran::find($ipa));
    }

    public function test_mata_pelajaran_nonaktif_tidak_bisa_dipilih(): void
    {
        $ipa = $this->mataPelajaranBaru('Ilmu Alam Lama', 'IAL');
        $this->admin()->post('/mata-pelajaran/aktif/'.$ipa, ['aktif' => 0])->assertSessionHas('status_master');

        $this->admin()->get('/mapel/create')->assertOk()->assertDontSee('Ilmu Alam Lama')->assertSee('Matematika');
        $this->admin()->post('/mapel', ['id_mata_pelajaran' => $ipa, 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS])
            ->assertSessionHasErrors(['id_mata_pelajaran' => 'Mata pelajaran tidak ditemukan di sekolah ini atau sudah nonaktif.']);
        $this->admin()->get('/mata-pelajaran?status=nonaktif')->assertOk()->assertSee('Ilmu Alam Lama')->assertDontSee('Matematika');
    }

    // Mapel per kelas lewat form satu per satu

    public function test_tambah_mapel_memakai_nama_katalog_dan_id_ulid(): void
    {
        $ipa = $this->mataPelajaranBaru('IPA Terpadu', 'IPA');
        $this->admin()->post('/mapel', ['id_mata_pelajaran' => $ipa, 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS])
            ->assertSessionHasNoErrors();

        $mapel = Mapel::where('id_mata_pelajaran', $ipa)->firstOrFail();
        $this->assertSame('IPA Terpadu', $mapel->nama_mapel);
        $this->assertSame(26, strlen($mapel->id_mapel));
    }

    public function test_satu_mata_pelajaran_hanya_sekali_di_satu_kelas(): void
    {
        $this->admin()->post('/mapel', ['id_mata_pelajaran' => $this->mpMtk, 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS])
            ->assertSessionHasErrors(['id_mata_pelajaran' => 'Mata pelajaran ini sudah ada di kelas itu.']);

        // Mengubah mapel lain menjadi mata pelajaran yang sudah ada juga ditolak.
        $this->admin()->post('/mapel/update/'.self::MAPEL_BINDO, ['id_mata_pelajaran' => $this->mpMtk, 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS])
            ->assertSessionHasErrors('id_mata_pelajaran');
    }

    // Penugasan satu kelas sekaligus

    public function test_halaman_kelas_menampilkan_mapel_tercentang_dan_gurunya(): void
    {
        $this->mataPelajaranBaru('Informatika', 'INF');

        $isi = $this->admin()->get('/mapel/kelas/'.self::KELAS)->assertOk()
            ->assertSee('Mapel Kelas VII A')->assertSee('Informatika')
            ->getContent();

        $this->assertMatchesRegularExpression('/name="mapel\['.$this->mpMtk.'\]\[ajar\]" value="1" checked/', $isi);
        $this->assertDoesNotMatchRegularExpression('/name="mapel\[\d+\]\[ajar\]" value="1" checked aria-label="Ajarkan Informatika"/', $isi);
    }

    public function test_simpan_penugasan_menambah_mengubah_dan_menonaktifkan(): void
    {
        $inf = $this->mataPelajaranBaru('Informatika', 'INF');

        $this->admin()->post('/mapel/kelas/'.self::KELAS, ['mapel' => [
            $this->mpMtk => ['ajar' => 1, 'guru' => self::GURU_MAPEL],
            // Bahasa Indonesia tidak dicentang: sudah ada nilainya, jadi dinonaktifkan.
            $this->mpBindo => ['guru' => self::GURU_MAPEL],
            $inf => ['ajar' => 1, 'guru' => self::GURU_WALI],
        ]])->assertRedirect(route('mapel.kelas', self::KELAS))
            ->assertSessionHas('success', '1 mapel ditambahkan, 1 diubah, 1 dinonaktifkan karena sudah punya nilai.');

        $this->assertSame(self::GURU_MAPEL, Mapel::findOrFail(self::MAPEL_MTK)->id_guru);
        $this->assertFalse(Mapel::findOrFail(self::MAPEL_BINDO)->aktif);
        $baru = Mapel::where('id_mata_pelajaran', $inf)->firstOrFail();
        $this->assertSame(['Informatika', self::GURU_WALI, self::KELAS, true], [$baru->nama_mapel, $baru->id_guru, $baru->id_kelas, $baru->aktif]);
        $this->assertSame(4, DB::table('detnilai')->where('sekolah_id', $this->sekolahId())->whereNotNull('nilai')->count(), 'nilai lama utuh');

        // Informatika belum punya nilai: tidak dicentang lagi berarti dihapus.
        // Bahasa Indonesia dicentang lagi: aktif kembali.
        $this->admin()->post('/mapel/kelas/'.self::KELAS, ['mapel' => [
            $this->mpMtk => ['ajar' => 1, 'guru' => self::GURU_MAPEL],
            $this->mpBindo => ['ajar' => 1, 'guru' => self::GURU_MAPEL],
        ]])->assertSessionHas('success', '1 diubah, 1 dihapus.');
        $this->assertNull(Mapel::find($baru->id_mapel));
        $this->assertTrue(Mapel::findOrFail(self::MAPEL_BINDO)->aktif);
    }

    public function test_simpan_penugasan_menolak_tanpa_guru_dan_guru_sekolah_lain(): void
    {
        $a = $this->denganSekolahLain();
        $this->admin()->from($a.'/mapel/kelas/'.self::KELAS)->post($a.'/mapel/kelas/'.self::KELAS, ['mapel' => [
            $this->mpMtk => ['ajar' => 1, 'guru' => self::B_GURU],
            $this->mpBindo => ['ajar' => 1],
        ]])->assertRedirect($a.'/mapel/kelas/'.self::KELAS)
            ->assertSessionHasErrors(["mapel.{$this->mpMtk}.guru", "mapel.{$this->mpBindo}.guru"]);

        $this->assertSame(self::GURU_WALI, Mapel::findOrFail(self::MAPEL_MTK)->id_guru);
    }

    public function test_mata_pelajaran_sekolah_lain_tidak_bisa_ditambahkan(): void
    {
        $a = $this->denganSekolahLain();
        $this->admin()->post($a.'/mapel/kelas/'.self::KELAS, ['mapel' => [
            $this->mpMtk => ['ajar' => 1, 'guru' => self::GURU_WALI],
            $this->mpBindo => ['ajar' => 1, 'guru' => self::GURU_MAPEL],
            $this->bMataPelajaran => ['ajar' => 1, 'guru' => self::GURU_WALI],
        ]])->assertSessionHasErrors(["mapel.{$this->bMataPelajaran}.ajar" => 'Mata pelajaran tidak ditemukan atau sudah nonaktif.']);

        $this->assertSame(0, DB::table('mapel')->where('id_mata_pelajaran', $this->bMataPelajaran)->where('sekolah_id', $this->sekolahId())->count());
    }

    public function test_salin_dari_kelas_lain_mengisi_form_tanpa_menyimpan(): void
    {
        DB::table('kelas')->insert([
            'id_kelas' => 'KLS-000009', 'nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_WALI, 'sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $isi = $this->admin()->get('/mapel/kelas/KLS-000009?salin='.self::KELAS)->assertOk()
            ->assertSee('Isian disalin dari kelas VII A')->getContent();
        $this->assertMatchesRegularExpression('/name="mapel\['.$this->mpBindo.'\]\[ajar\]" value="1" checked/', $isi);
        $this->assertSame(0, Mapel::where('id_kelas', 'KLS-000009')->count());

        $a = $this->denganSekolahLain();
        $this->admin()->get($a.'/mapel/kelas/KLS-000009?salin='.self::B_KELAS)->assertNotFound();
    }

    // Rapor

    public function test_rapor_menampilkan_kode_mapel_bukan_id(): void
    {
        $this->admin()->get('/nilai/show/'.self::SISWA_1)->assertOk()
            ->assertSeeInOrder(['BIND', 'Bahasa Indonesia', 'MTK', 'Matematika'])
            ->assertDontSee(self::MAPEL_MTK.'</td>', false);
    }

    // Migration

    public function test_migration_mengelompokkan_mapel_lama_per_nama_dan_sekolah(): void
    {
        $this->seedSekolahLain();
        $migration = require database_path('migrations/'.self::MIGRATION);
        $migration->down();

        $baris = fn ($id, $nama, $kelas = self::KELAS, $sekolah = null) => [
            'id_mapel' => $id, 'nama_mapel' => $nama, 'id_guru' => self::GURU_MAPEL, 'id_kelas' => $kelas,
            'sekolah_id' => $sekolah ?? $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('mapel')->insert([
            $baris('MPL-000011', 'matematika '),
            $baris('MPL-000012', "Al-Qur'an Hadis"),
            $baris('MPL-000013', 'Al Quran Hadis'),
            $baris('MPL-000014', 'Al Quran Hadis'),
            $baris('MPL-000015', 'Bahasa Jawa'),
            $baris('MPL-000016', 'Tahfidz Juz Amma'),
            $baris('MPL-000017', 'Tahsin'),
            $baris('MPL-000018', 'Tari Jaipong'),
        ]);

        $migration->up();

        $katalog = DB::table('mata_pelajaran')->where('sekolah_id', $this->sekolahId())->orderBy('urutan')->orderBy('nama')->get()->keyBy('nama');
        $this->assertSame(['Al Quran Hadis', 'Bahasa Indonesia', 'Matematika', 'Bahasa Jawa', 'Tahfidz Juz Amma', 'Tahsin', 'Tari Jaipong'], $katalog->keys()->all());
        $this->assertSame(['QH', 'agama'], [$katalog['Al Quran Hadis']->kode, $katalog['Al Quran Hadis']->kelompok]);
        $this->assertSame(['BJW', 'mulok'], [$katalog['Bahasa Jawa']->kode, $katalog['Bahasa Jawa']->kelompok]);
        $this->assertSame('TJA', $katalog['Tahfidz Juz Amma']->kode);
        $this->assertSame('TAHS', $katalog['Tahsin']->kode);
        $this->assertSame('TJ', $katalog['Tari Jaipong']->kode);

        // Semua mapel lama menunjuk katalog, dengan ejaan yang paling sering dipakai.
        $this->assertSame(0, DB::table('mapel')->whereNull('id_mata_pelajaran')->count());
        $this->assertSame(3, DB::table('mapel')->where('id_mata_pelajaran', $katalog['Al Quran Hadis']->id)->count());
        $this->assertSame('Al Quran Hadis', DB::table('mapel')->where('id_mapel', 'MPL-000012')->value('nama_mapel'));
        $this->assertSame(2, DB::table('mapel')->where('id_mata_pelajaran', $katalog['Matematika']->id)->count());

        // Sekolah lain punya katalognya sendiri.
        $this->assertSame(['Fisika Sekolah Lain'], DB::table('mata_pelajaran')->where('sekolah_id', $this->sekolahB->id)->pluck('nama')->all());
        $this->assertSame(4, DB::table('detnilai')->where('sekolah_id', $this->sekolahId())->whereNotNull('nilai')->count());
    }

    public function test_tebakan_kode_dan_kode_unik(): void
    {
        $this->assertSame(['PJOK', 'umum'], KatalogMapel::tebak('Pendidikan Jasmani, Olahraga & Kesehatan'));
        $this->assertSame(['AA', 'agama'], KatalogMapel::tebak('Aqidah-Akhlak'));
        $this->assertSame(['PAB', 'agama'], KatalogMapel::tebak('Pendidikan Agama Buddha'));
        $this->assertSame('MTK3', KatalogMapel::kodeUnik('mtk', ['MTK' => true, 'MTK2' => true]));
    }
}
