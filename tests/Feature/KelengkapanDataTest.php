<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Data siswa dan guru yang lebih lengkap: NIS, NIK (terenkripsi), tanggal
 * masuk, HP orang tua, NUPTK, NIP guru boleh kosong, dan saringan data yang
 * belum lengkap di daftar siswa dan guru.
 */
class KelengkapanDataTest extends TestCase
{
    private function formSiswa(array $isi = []): array
    {
        return $isi + [
            'nisn' => '0012399001', 'nama' => 'Rina Kartika', 'jenis_kelamin' => 'Perempuan', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-01-01', 'nama_ayah' => 'A', 'nama_ibu' => 'B', 'alamat' => 'C', 'telepon' => '0812',
            'agama' => 'Islam', 'id_kelas' => self::KELAS,
        ];
    }

    private function formGuru(array $isi = []): array
    {
        return $isi + [
            'nama_guru' => 'Guru Honorer', 'jenis_kelamin' => 'Perempuan', 'tempat_lahir' => 'Kediri', 'tanggal_lahir' => '1990-01-01',
            'alamat' => 'Kandat', 'telepon' => '081234567890', 'agama' => 'Islam', 'pendidikan' => 'S1', 'email' => 'honorer@gmail.com',
        ];
    }

    public function test_siswa_baru_dengan_data_lengkap_dan_nik_terenkripsi(): void
    {
        $this->actingAs($this->admin, 'user')->post('/siswa', $this->formSiswa([
            'nis' => '2026001', 'nik' => '3506123456789012', 'tanggal_masuk' => '2026-07-14', 'telepon_ortu' => '0812 3456 7890',
        ]))->assertSessionHasNoErrors();

        $siswa = Siswa::where('nisn', '0012399001')->firstOrFail();
        $this->assertSame(['2026001', '3506123456789012', '2026-07-14', '0812 3456 7890'],
            [$siswa->nis, $siswa->nik, $siswa->tanggal_masuk->format('Y-m-d'), $siswa->telepon_ortu]);

        $tersimpan = DB::table('siswa')->where('id_siswa', $siswa->id_siswa)->value('nik');
        $this->assertNotSame('3506123456789012', $tersimpan);
        $this->assertStringNotContainsString('3506123456789012', $tersimpan);
        $this->assertArrayNotHasKey('nik', $siswa->toArray());
    }

    public function test_validasi_nisn_nis_nik_dan_hp_orang_tua(): void
    {
        $this->actingAs($this->admin, 'user')->post('/siswa', $this->formSiswa([
            'nisn' => '12345', 'nik' => '35061234', 'telepon_ortu' => 'bapak', 'tanggal_masuk' => 'kemarin',
        ]))->assertSessionHasErrors([
            'nisn' => 'NISN harus 10 angka!',
            'nik' => 'NIK harus 16 angka!',
            'telepon_ortu' => 'Nomor HP orang tua harus berupa angka, 8 sampai 20 karakter.',
            'tanggal_masuk' => 'Tanggal masuk tidak valid!',
        ]);

        DB::table('siswa')->where('id_siswa', self::SISWA_2)->update(['nis' => '2026001']);
        $this->actingAs($this->admin, 'user')->post('/siswa', $this->formSiswa(['nis' => '2026001']))
            ->assertSessionHasErrors(['nis' => 'NIS sudah dipakai siswa lain di sekolah ini!']);
        $this->assertSame(0, Siswa::where('nisn', '0012399001')->count());
    }

    public function test_ubah_siswa_mengisi_data_baru_dan_foto_lama_tetap(): void
    {
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['foto' => 'budi.jpg']);

        $this->actingAs($this->admin, 'user')->post('/siswa/update/'.self::SISWA_1, $this->formSiswa([
            'nisn' => self::NISN_1, 'nama' => 'Budi Santoso', 'nis' => '777', 'telepon_ortu' => '081299998888',
        ]))->assertSessionHasNoErrors();

        $siswa = Siswa::findOrFail(self::SISWA_1);
        $this->assertSame(['777', '081299998888', 'budi.jpg'], [$siswa->nis, $siswa->telepon_ortu, $siswa->foto]);
        $this->assertNull($siswa->nik);

        $this->actingAs($this->admin, 'user')->get('/siswa/edit/'.self::SISWA_1)->assertOk()
            ->assertSee('name="nis"', false)->assertSee('value="777"', false)->assertSee('name="telepon_ortu"', false);
    }

    public function test_guru_tanpa_nip_bisa_ditambah_dan_login_dengan_email(): void
    {
        // Tes tidak boleh bergantung pada DNS.
        config(['siakad.cek_dns_email' => false]);

        $this->actingAs($this->admin, 'user')->post('/guru', $this->formGuru(['nuptk' => '1234567890123456']))
            ->assertSessionHasNoErrors();
        $password = session('password_awal')['password'];

        $guru = Guru::where('email', 'honorer@gmail.com')->firstOrFail();
        $this->assertNull($guru->nip);
        $this->assertSame('1234567890123456', $guru->nuptk);

        // Guru kedua tanpa NIP juga boleh; NUPTK yang sama ditolak.
        $this->actingAs($this->admin, 'user')->post('/guru', $this->formGuru(['email' => 'honorer2@gmail.com', 'nuptk' => '1234567890123456']))
            ->assertSessionHasErrors(['nuptk' => 'NUPTK sudah terdaftar di sekolah ini!']);
        $this->actingAs($this->admin, 'user')->post('/guru', $this->formGuru(['email' => 'honorer2@gmail.com', 'nuptk' => '123']))
            ->assertSessionHasErrors(['nuptk' => 'NUPTK harus 16 angka!']);
        $this->actingAs($this->admin, 'user')->post('/guru', $this->formGuru(['email' => 'honorer2@gmail.com']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Guru::whereNull('nip')->count());

        $this->post('/logout');
        $this->post('/postlogin', ['login' => 'honorer@gmail.com', 'password' => $password]);
        $this->assertAuthenticatedAs($guru, 'guru');
    }

    public function test_profil_menampilkan_data_baru(): void
    {
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['nis' => '2026777', 'telepon_ortu' => '081299998888']);
        $this->actingAs(Siswa::findOrFail(self::SISWA_1), 'siswa')->get('/siswa/profil')->assertOk()
            ->assertSee('2026777')->assertSee('081299998888');

        DB::table('guru')->where('id_guru', self::GURU_MAPEL)->update(['nip' => null, 'nuptk' => '1234567890123456']);
        $this->actingAs(Guru::findOrFail(self::GURU_MAPEL), 'guru')->get('/profileguru')->assertOk()
            ->assertSee('NUPTK 1234567890123456');
    }

    public function test_daftar_siswa_dan_guru_bisa_disaring_yang_datanya_kurang(): void
    {
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['nis' => '1', 'telepon_ortu' => '08123456789', 'tanggal_masuk' => '2025-07-14']);
        Siswa::findOrFail(self::SISWA_1)->update(['nik' => '3506123456789012']);
        DB::table('siswa')->where('id_siswa', self::SISWA_2)->update(['nisn' => '12345']);

        $this->actingAs($this->admin, 'user')->get('/siswa')->assertOk()
            ->assertSee('NISN bukan 10 angka (1)')->assertSee('NIK kosong (1)')->assertSee('NIS kosong (1)');

        foreach (['nisn', 'nis', 'nik', 'telepon_ortu', 'tanggal_masuk'] as $kunci) {
            $nama = collect($this->actingAs($this->admin, 'user')->get('/siswa?kurang='.$kunci, $this->ajaxHeaders())->assertOk()->json('data'))
                ->pluck('nama')->all();
            $this->assertSame(['Siti Aminah'], $nama, $kunci);
        }
        $this->assertSame(2, $this->actingAs($this->admin, 'user')->get('/siswa?kurang=lain', $this->ajaxHeaders())->json('recordsFiltered'));

        DB::table('guru')->where('id_guru', self::GURU_MAPEL)->update(['nip' => null]);
        $this->actingAs($this->admin, 'user')->get('/guru')->assertOk()->assertSee('NIP kosong (1)')->assertSee('NUPTK kosong (2)');
        $guru = collect($this->actingAs($this->admin, 'user')->get('/guru?kurang=nip', $this->ajaxHeaders())->json('data'))->pluck('nama_guru')->all();
        $this->assertSame(['Guru Mapel'], $guru);
    }

    public function test_tidak_ada_kotak_saringan_kalau_data_sudah_lengkap(): void
    {
        foreach (Guru::pluck('id_guru') as $i => $id) {
            DB::table('guru')->where('id_guru', $id)->update(['nuptk' => str_pad((string) $i, 16, '1')]);
        }

        $this->actingAs($this->admin, 'user')->get('/guru')->assertOk()->assertDontSee('id="filter_kurang"', false);
    }
}
