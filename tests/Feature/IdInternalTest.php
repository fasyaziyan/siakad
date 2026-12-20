<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * NISN dan NIP bukan kunci lagi: siswa dan guru punya ID internal
 * (id_siswa, id_guru), dan NISN/NIP hanya data yang unik per sekolah.
 */
class IdInternalTest extends TestCase
{
    use SeedsSekolahLain;

    private const MIGRATION = '2026_12_25_000000_id_internal_siswa_guru.php';

    private function formSiswa(array $isi = []): array
    {
        return $isi + [
            'nisn' => '0012399001', 'nama' => 'Rina Kartika', 'jenis_kelamin' => 'Perempuan', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-01-01', 'nama_ayah' => 'A', 'nama_ibu' => 'B', 'alamat' => 'C', 'telepon' => '0812',
            'agama' => 'Islam', 'email' => 'rina@siakad.test', 'id_kelas' => self::KELAS,
        ];
    }

    public function test_siswa_baru_mendapat_id_internal_terpisah_dari_nisn(): void
    {
        $this->actingAs($this->admin, 'user')->post('/siswa', $this->formSiswa())
            ->assertSessionHasNoErrors()->assertRedirect(route('siswa.index'));

        $siswa = Siswa::where('nisn', '0012399001')->firstOrFail();
        $this->assertSame(26, strlen($siswa->id_siswa));
        $this->assertNotSame('0012399001', $siswa->id_siswa);
        $this->assertNotNull(RiwayatKelas::where('id_siswa', $siswa->id_siswa)->first());

        // URL memakai ID internal, bukan NISN.
        $this->actingAs($this->admin, 'user')->get('/siswa/edit/'.$siswa->id_siswa)->assertOk()->assertSee('0012399001');
        $this->actingAs($this->admin, 'user')->get('/siswa/edit/0012399001')->assertNotFound();
    }

    public function test_guru_baru_mendapat_id_internal_terpisah_dari_nip(): void
    {
        $guru = Guru::factory()->create(['nip' => '199001012015011001']);

        $this->assertSame(26, strlen($guru->id_guru));
        $this->assertNotNull(Guru::find($guru->id_guru));
        $this->assertSame($this->sekolahId(), (int) $guru->sekolah_id);
    }

    public function test_nisn_unik_per_sekolah(): void
    {
        // NISN yang sudah dipakai di sekolah sendiri ditolak.
        $this->actingAs($this->admin, 'user')->post('/siswa', $this->formSiswa(['nisn' => self::NISN_1]))
            ->assertSessionHasErrors(['nisn' => 'NISN sudah terdaftar di sekolah ini!']);

        // Sekolah lain boleh: siswa pindah antar sekolah klien.
        $this->seedSekolahLain();
        $this->actingAs($this->adminB, 'user')->post(self::HOST_B.'/siswa', $this->formSiswa([
            'nisn' => self::NISN_2, 'email' => 'siti-pindah@siakad.test', 'id_kelas' => self::B_KELAS,
        ]))->assertSessionHasNoErrors();

        $this->assertSame(2, DB::table('siswa')->where('nisn', self::NISN_2)->count());
        // NISN dan NIP di data contoh sekolah B memang sama dengan sekolah A.
        $this->assertSame(2, DB::table('siswa')->where('nisn', self::NISN_1)->count());
        $this->assertSame(2, DB::table('guru')->where('nip', self::NIP_WALI)->count());
    }

    public function test_nisn_bisa_dikoreksi_tanpa_memutus_nilai_dan_rapot(): void
    {
        $isi = $this->actingAs($this->admin, 'user')->get('/siswa/edit/'.self::SISWA_1)->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*name="nisn"/', $isi);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="nisn"[^>]*disabled/', $isi);

        $this->actingAs($this->admin, 'user')->post('/siswa/update/'.self::SISWA_1, $this->formSiswa([
            'nisn' => '0012345000', 'nama' => 'Budi Santoso', 'email' => 'budi@siakad.test',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('siswa.index'));

        $this->assertSame('0012345000', Siswa::findOrFail(self::SISWA_1)->nisn);
        $this->assertSame(2, DB::table('detnilai')->where('id_siswa', self::SISWA_1)->whereNotNull('nilai')->count());

        $this->actingAs($this->admin, 'user')->get('/nilai/show/'.self::SISWA_1)
            ->assertOk()->assertSee('0012345000')->assertSee('Matematika');
    }

    public function test_nisn_tetap_wajib_dan_unik_saat_diubah(): void
    {
        $this->actingAs($this->admin, 'user')->post('/siswa/update/'.self::SISWA_1, $this->formSiswa([
            'nisn' => self::NISN_2, 'email' => 'budi@siakad.test',
        ]))->assertSessionHasErrors('nisn');

        $this->actingAs($this->admin, 'user')->post('/siswa/update/'.self::SISWA_1, $this->formSiswa([
            'nisn' => '', 'email' => 'budi@siakad.test',
        ]))->assertSessionHasErrors('nisn');

        $this->assertSame(self::NISN_1, Siswa::findOrFail(self::SISWA_1)->nisn);
    }

    public function test_nip_bisa_dikoreksi_tanpa_memutus_kelas_dan_mapel(): void
    {
        $this->wali->nip = '198701012010011999';
        $this->wali->save();

        $this->assertSame(self::GURU_WALI, Kelas::findOrFail(self::KELAS)->id_wali);
        $this->actingAs($this->wali->fresh(), 'guru')->get('/wali')->assertOk();
        $this->actingAs($this->wali->fresh(), 'guru')->get('/rapot/mapel/'.self::MAPEL_MTK)->assertOk();
        $this->actingAs($this->admin, 'user')->get('/guru/edit/'.self::GURU_WALI)->assertOk()->assertSee('198701012010011999');
    }

    public function test_form_kelas_dan_mapel_memilih_guru_dengan_id_internal(): void
    {
        $this->actingAs($this->admin, 'user')->get('/kelas/edit/'.self::KELAS)
            ->assertOk()->assertSee('name="id_wali"', false)->assertSee('value="'.self::GURU_WALI.'"', false);
        $this->actingAs($this->admin, 'user')->get('/mapel/edit/'.self::MAPEL_MTK)
            ->assertOk()->assertSee('name="id_guru"', false)->assertSee('value="'.self::GURU_MAPEL.'"', false);

        $this->actingAs($this->admin, 'user')->post('/mapel', [
            'id_mata_pelajaran' => $this->mataPelajaranBaru('IPA', 'IPA'), 'id_guru' => self::GURU_MAPEL, 'id_kelas' => self::KELAS,
        ])->assertSessionHasNoErrors();
    }

    public function test_rollback_ditolak_kalau_id_internal_berbeda_dari_nisn(): void
    {
        $migration = require database_path('migrations/'.self::MIGRATION);

        try {
            $migration->down();
            $this->fail('Rollback seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Rollback dibatalkan: 4 siswa atau guru', $e->getMessage());
        }

        $this->assertTrue(Schema::hasColumn('siswa', 'id_siswa'));
        $this->assertTrue(Schema::hasColumn('kelas', 'id_wali'));
    }

    public function test_migration_menyalin_nisn_dan_nip_dari_kunci_lama(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            // Di MySQL dan MariaDB dibuktikan langkah CI "Migrasi data lama".
            $this->markTestSkipped('Hanya di SQLite.');
        }

        // Seperti data lama: kunci = NISN/NIP.
        DB::table('siswa')->update(['nisn' => DB::raw('id_siswa')]);
        DB::table('guru')->update(['nip' => DB::raw('id_guru')]);
        DB::statement('PRAGMA defer_foreign_keys = ON');

        $migration = require database_path('migrations/'.self::MIGRATION);
        $migration->down();

        $this->assertTrue(Schema::hasColumn('siswa', 'nisn'));
        $this->assertFalse(Schema::hasColumn('siswa', 'id_siswa'));
        $this->assertTrue(Schema::hasColumn('kelas', 'nip'));
        $this->assertTrue(Schema::hasColumn('riwayat_kelas', 'nip_wali'));
        $this->assertSame(self::SISWA_1, DB::table('detnilai')->where('id_mapel', self::MAPEL_MTK)->orderBy('nisn')->value('nisn'));

        DB::table('siswa')->where('nisn', self::SISWA_1)->update(['nama' => 'Budi Lama']);
        $migration->up();

        $budi = DB::table('siswa')->where('id_siswa', self::SISWA_1)->first();
        $this->assertSame('Budi Lama', $budi->nama);
        $this->assertSame(self::SISWA_1, $budi->nisn);
        $this->assertSame(self::GURU_WALI, DB::table('guru')->where('id_guru', self::GURU_WALI)->value('nip'));
        $this->assertSame(self::GURU_WALI, DB::table('kelas')->where('id_kelas', self::KELAS)->value('id_wali'));
        $this->assertSame(4, DB::table('detnilai')->count());
        $this->assertTrue(Schema::hasIndex('siswa', ['sekolah_id', 'nisn'], 'unique'));
        $this->assertTrue(Schema::hasIndex('guru', ['sekolah_id', 'nip'], 'unique'));
    }
}
