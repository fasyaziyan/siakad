<?php

namespace Tests\Feature;

use App\Models\Nilai;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Langkah performa: jumlah query tidak bertambah per kelas, per siswa atau
 * per mapel, DataTables hanya memuat satu halaman dari database, dan hasil
 * yang tampil tetap sama seperti sebelumnya.
 */
class PerformaTest extends TestCase
{
    // ---------------------------------------------------------------- siswa perlu perhatian

    public function test_siswa_perlu_perhatian_urut_dari_jumlah_mapel_kurang_lalu_alpa(): void
    {
        $this->tambahSiswa('0012345680', 'Andi Wijaya', [self::MAPEL_MTK => 60, self::MAPEL_BINDO => 50]);
        $this->tambahSiswa('0012345681', 'Cici Lestari', []);
        $this->tambahSiswa('0012345682', 'Dedi Kurniawan', [self::MAPEL_MTK => 90]);
        // Nilai yang masih kosong tidak dihitung kurang.
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->update(['nilai' => null]);
        // Alpa 3 hari masuk daftar walaupun nilainya cukup.
        DB::table('rapot')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => '0012345682', 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'alpa' => 3, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'user')
            ->get('/dashboard/perhatian?id_kelas='.self::KELAS)
            ->assertOk();

        $this->assertSame([
            ['nama' => 'Andi Wijaya', 'di_bawah' => 2, 'mapel' => 'Bahasa Indonesia, Matematika', 'alpa' => 0],
            ['nama' => 'Budi Santoso', 'di_bawah' => 1, 'mapel' => 'Bahasa Indonesia', 'alpa' => 0],
            ['nama' => 'Dedi Kurniawan', 'di_bawah' => 0, 'mapel' => '', 'alpa' => 3],
        ], $response->json());
    }

    public function test_siswa_perlu_perhatian_tidak_menambah_query_per_siswa(): void
    {
        $sedikit = $this->hitungQuery(fn () => $this->actingAs($this->admin, 'user')
            ->get('/dashboard/perhatian?id_kelas='.self::KELAS)->assertOk());

        for ($i = 0; $i < 20; $i++) {
            $this->tambahSiswa(sprintf('00999%05d', $i), "Siswa $i", [self::MAPEL_MTK => 60 + $i]);
        }

        $banyak = $this->hitungQuery(fn () => $this->actingAs($this->admin, 'user')
            ->get('/dashboard/perhatian?id_kelas='.self::KELAS)->assertOk());

        $this->assertSame($sedikit, $banyak);
    }

    // ---------------------------------------------------------------- dashboard

    public function test_dashboard_admin_tidak_menambah_query_per_kelas_dan_jumlah_siswa_tetap_benar(): void
    {
        $sedikit = $this->hitungQuery(fn () => $this->actingAs($this->admin, 'user')->get('/dashboard')->assertOk());

        $this->tambahKelas('KLS-000002', 'B');
        $this->tambahKelas('KLS-000003', 'C');
        $this->tambahSiswa('0012345690', 'Dodi', [], 'KLS-000003');

        $response = null;
        $banyak = $this->hitungQuery(function () use (&$response) {
            $response = $this->actingAs($this->admin, 'user')->get('/dashboard')->assertOk();
        });

        $this->assertSame($sedikit, $banyak);
        // Urut id_kelas, sama seperti dulu.
        $this->assertSame('[2,0,1]', $response->viewData('siswa_kelas_count'));
    }

    public function test_dashboard_siswa_rata_rata_per_mapel_dan_query_tidak_bertambah_per_mapel(): void
    {
        $response = null;
        $sedikit = $this->hitungQuery(function () use (&$response) {
            $response = $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk();
        });

        // Matematika (80 + 90) / 2, Bahasa Indonesia (70 + 85) / 2.
        $this->assertSame('["Matematika","Bahasa Indonesia"]', $response->viewData('mapel'));
        $this->assertSame('[85,77.5]', $response->viewData('nilai_rata'));

        foreach (['MPL-000003' => 'IPA', 'MPL-000004' => 'IPS', 'MPL-000005' => 'Fiqih'] as $id => $nama) {
            DB::table('mapel')->insert(['sekolah_id' => $this->sekolahId(), 'id_mapel' => $id, 'nama_mapel' => $nama, 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS, 'created_at' => now(), 'updated_at' => now()]);
        }

        $banyak = $this->hitungQuery(function () use (&$response) {
            $response = $this->actingAs($this->siswa, 'siswa')->get('/dashboard2')->assertOk();
        });

        $this->assertSame($sedikit, $banyak);
        // Mapel tanpa nilai tetap tampil dengan rata-rata 0.
        $this->assertSame('[85,77.5,0,0,0]', $response->viewData('nilai_rata'));
    }

    // ---------------------------------------------------------------- DataTables

    public function test_datatables_siswa_hanya_memuat_satu_halaman_dari_database(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->tambahSiswa(sprintf('00888%05d', $i), "Siswa $i", []);
        }

        $dimuat = 0;
        Event::listen('eloquent.retrieved: '.Siswa::class, function () use (&$dimuat) {
            $dimuat++;
        });

        $this->actingAs($this->admin, 'user')
            ->get('/siswa?'.$this->dt($this->kolomSiswa(), length: 10), $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonPath('recordsTotal', 32)
            ->assertJsonPath('recordsFiltered', 32)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.DT_RowIndex', 1)
            ->assertJsonPath('data.0.kelas.tingkat.nama_tingkat', 'VII');

        $this->assertSame(10, $dimuat);
    }

    public function test_datatables_siswa_urutan_dan_pencarian_sama_seperti_dulu(): void
    {
        $this->tambahSiswa('0012345683', 'andi kecil', []);
        $kolom = $this->kolomSiswa();
        $nama = fn (string $query) => collect($this->actingAs($this->admin, 'user')
            ->get('/siswa?'.$query, $this->ajaxHeaders())->assertOk()->json('data'))->pluck('nama')->all();

        // Bawaan: urut kelas lalu nama, dengan collation database (sama seperti dulu).
        $bawaan = Siswa::orderBy('id_kelas')->orderBy('nama')->pluck('nama')->all();
        $this->assertSame($bawaan, $nama($this->dt($kolom)));
        // Klik kolom nama: tanpa membedakan huruf besar/kecil.
        $this->assertSame(['Siti Aminah', 'Budi Santoso', 'andi kecil'], $nama($this->dt($kolom, order: 1, dir: 'desc')));
        // Kolom kelas (nama tingkat) sama semua: pemecah serinya urutan bawaan.
        $this->assertSame($bawaan, $nama($this->dt($kolom, order: 3, dir: 'desc')));

        $this->assertSame(['Budi Santoso'], $nama($this->dt($kolom, search: 'BUD')));
        $this->assertSame(['Siti Aminah'], $nama($this->dt($kolom, search: 'siti  ami')));
        $this->assertSame($bawaan, $nama($this->dt($kolom, search: 'vii')));
        $this->assertSame([], $nama($this->dt($kolom, search: 'budi zz')));
        // % dan _ dicari apa adanya, bukan wildcard.
        $this->assertSame([], $nama($this->dt($kolom, search: '%')));
        $this->assertSame([], $nama($this->dt($kolom, search: '_')));
        // Kolom yang tidak tampil di tabel tidak ikut dicari.
        $this->assertSame([], $nama($this->dt($kolom, search: 'kediri')));
    }

    public function test_datatables_paging_mengikuti_urutan(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->tambahSiswa(sprintf('00777%05d', $i), sprintf('Zaki %02d', $i), []);
        }

        $this->actingAs($this->admin, 'user')
            ->get('/siswa?'.$this->dt($this->kolomSiswa(), order: 1, dir: 'desc', start: 10, length: 5), $this->ajaxHeaders())
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 14)
            ->assertJsonPath('data.0.nama', 'Zaki 01')
            ->assertJsonPath('data.0.DT_RowIndex', 11)
            ->assertJsonPath('data.1.nama', 'Zaki 00')
            ->assertJsonPath('data.2.nama', 'Siti Aminah')
            ->assertJsonPath('data.3.nama', 'Budi Santoso')
            ->assertJsonCount(4, 'data');
    }

    public function test_datatables_mapel_cari_dan_urut_nama_guru(): void
    {
        $kolom = [
            ['DT_RowIndex', 'DT_RowIndex', true, false],
            ['nama_mapel', 'nama_mapel', true, true],
            ['2', 'kelas.tingkat.nama_tingkat', true, true],
            ['guru.nama_guru', 'guru.nama_guru', true, true],
            ['4', '', true, false],
        ];
        $mapel = fn (string $query) => collect($this->actingAs($this->admin, 'user')
            ->get('/mapel?'.$query, $this->ajaxHeaders())->assertOk()->json('data'))->pluck('nama_mapel')->all();

        $this->assertSame(['Bahasa Indonesia'], $mapel($this->dt($kolom, search: 'guru mapel')));
        $this->assertSame(['Bahasa Indonesia', 'Matematika'], $mapel($this->dt($kolom, order: 3, dir: 'asc')));
        $this->assertSame(['Matematika', 'Bahasa Indonesia'], $mapel($this->dt($kolom, order: 3, dir: 'desc')));
    }

    public function test_datatables_kelas_cari_kurikulum_dan_wali_kelas(): void
    {
        $this->tambahKelas('KLS-000002', 'B');
        $kolom = [
            ['DT_RowIndex', 'DT_RowIndex', false, false],
            ['1', 'kelas.nama_kelas', true, true],
            ['2', 'kurikulum.tahun_ajaran', true, true],
            ['guru.nama_guru', 'guru.nama_guru', true, true],
            ['4', '', true, false],
        ];
        $kelas = fn (string $query) => collect($this->actingAs($this->admin, 'user')
            ->get('/kelas?'.$query, $this->ajaxHeaders())->assertOk()->json('data'))->pluck('id_kelas')->all();

        $this->assertSame([self::KELAS, 'KLS-000002'], $kelas($this->dt($kolom, search: '2026/2027')));
        $this->assertSame([self::KELAS], $kelas($this->dt($kolom, search: 'wali')));
        $this->assertSame(['KLS-000002', self::KELAS], $kelas($this->dt($kolom, order: 3, dir: 'asc')));
    }

    // ---------------------------------------------------------------- baris nilai

    public function test_halaman_rapot_admin_membuat_baris_nilai_yang_kurang_tanpa_mengubah_nilai(): void
    {
        DB::table('detnilai')->where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->delete();

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)->assertOk();
        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)->assertOk();

        $baris = Nilai::where('id_siswa', self::SISWA_1)->orderBy('id_mapel')->get();
        $this->assertSame([self::MAPEL_MTK, self::MAPEL_BINDO], [$baris[0]->id_mapel, $baris[1]->id_mapel]);
        $this->assertNull($baris[0]->nilai);
        $this->assertSame(self::KELAS, $baris[0]->id_kelas);
        $this->assertSame(self::KURIKULUM, $baris[0]->id_kuri);
        $this->assertEquals(70, $baris[1]->nilai);
        $this->assertCount(2, $baris);
    }

    public function test_siapkan_baris_nilai_satu_query_kalau_semua_sudah_ada(): void
    {
        $nisn = [self::SISWA_1, self::SISWA_2];
        $mapel = [self::MAPEL_MTK, self::MAPEL_BINDO];

        $this->assertSame(1, $this->hitungQuery(fn () => Nilai::siapkanBaris($nisn, $mapel, self::KURIKULUM, self::KELAS)));

        DB::table('detnilai')->where('id_siswa', self::SISWA_2)->delete();
        $jumlahQuery = $this->hitungQuery(fn () => Nilai::siapkanBaris($nisn, $mapel, self::KURIKULUM, self::KELAS));

        // 1 select + 2 insert untuk dua baris yang hilang.
        $this->assertSame(3, $jumlahQuery);
        $this->assertSame(4, Nilai::count());
        $this->assertEquals(80, Nilai::where('id_siswa', self::SISWA_1)->where('id_mapel', self::MAPEL_MTK)->value('nilai'));
    }

    public function test_halaman_input_nilai_guru_tidak_menambah_query_per_siswa(): void
    {
        $sedikit = $this->hitungQuery(fn () => $this->actingAs($this->guru, 'guru')
            ->get('/rapot/mapel/'.self::MAPEL_BINDO)->assertOk());

        for ($i = 0; $i < 15; $i++) {
            $this->tambahSiswa(sprintf('00666%05d', $i), "Siswa $i", [self::MAPEL_BINDO => 70]);
        }

        $banyak = $this->hitungQuery(fn () => $this->actingAs($this->guru, 'guru')
            ->get('/rapot/mapel/'.self::MAPEL_BINDO)->assertOk());

        $this->assertSame($sedikit, $banyak);
    }

    public function test_migration_memasang_index_siswa_id_kelas(): void
    {
        $this->assertTrue(Schema::hasIndex('siswa', ['id_kelas']));
    }

    // ---------------------------------------------------------------- bantuan

    private function hitungQuery(callable $langkah): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $langkah();
        $jumlah = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $jumlah;
    }

    /** @param array<string, int> $nilai */
    private function tambahSiswa(string $nisn, string $nama, array $nilai, string $idKelas = self::KELAS): void
    {
        $now = now();
        DB::table('siswa')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_siswa' => $nisn, 'nisn' => $nisn, 'nama' => $nama, 'jenis_kelamin' => 'Perempuan', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-01-01', 'nama_ayah' => '-', 'nama_ibu' => '-', 'alamat' => '-', 'telepon' => '-',
            'agama' => 'Islam', 'id_kelas' => $idKelas, 'email' => "$nisn@siakad.test", 'password' => 'x',
            'foto' => 'default.png', 'created_at' => $now, 'updated_at' => $now,
        ]);

        foreach ($nilai as $idMapel => $angka) {
            DB::table('detnilai')->insert([
                'sekolah_id' => $this->sekolahId(), 'id_siswa' => $nisn, 'id_kelas' => $idKelas, 'id_kuri' => self::KURIKULUM, 'id_mapel' => $idMapel,
                'nilai' => $angka, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function tambahKelas(string $idKelas, string $nama): void
    {
        DB::table('kelas')->insert([
            'sekolah_id' => $this->sekolahId(), 'id_kelas' => $idKelas, 'nama_kelas' => $nama, 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_MAPEL, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Kolom tabel di resources/views/siswa/index.blade.php. */
    private function kolomSiswa(): array
    {
        return [
            ['DT_RowIndex', 'DT_RowIndex', false, false],
            ['nama', 'nama', true, true],
            ['jenis_kelamin', 'jenis_kelamin', true, true],
            ['3', 'kelas.tingkat.nama_tingkat', true, true],
            ['4', '', true, false],
        ];
    }

    /**
     * Query string seperti yang dikirim DataTables (serverSide) dari browser.
     *
     * @param  list<array{0: string, 1: string, 2: bool, 3: bool}>  $kolom  [data, name, searchable, orderable]
     */
    private function dt(array $kolom, int $order = 0, string $dir = 'asc', string $search = '', int $start = 0, int $length = 10): string
    {
        $columns = [];
        foreach ($kolom as $i => [$data, $name, $searchable, $orderable]) {
            $columns[$i] = [
                'data' => $data, 'name' => $name,
                'searchable' => $searchable ? 'true' : 'false', 'orderable' => $orderable ? 'true' : 'false',
                'search' => ['value' => '', 'regex' => 'false'],
            ];
        }

        return http_build_query([
            'draw' => 1, 'columns' => $columns, 'order' => [['column' => $order, 'dir' => $dir]],
            'start' => $start, 'length' => $length, 'search' => ['value' => $search, 'regex' => 'false'],
        ]);
    }
}
