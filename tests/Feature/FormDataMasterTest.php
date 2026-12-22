<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Tingkat;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Form tambah, ubah dan hapus data master yang belum dites di tempat lain.
 *
 * Form ubah dikirim seperti browser: halamannya dibuka, lalu yang dikirim
 * hanya isian yang ada di form dan tidak disabled. Isian yang dikarang di tes
 * bisa menutupi error, misalnya id_kelas yang di form sebenarnya disabled.
 */
class FormDataMasterTest extends TestCase
{
    private const TINGKAT_BARU = 'TKT-000002';
    private const KELAS_BARU = 'KLS-000002';
    private const KURIKULUM_BARU = 'KRK-000002';

    protected function setUp(): void
    {
        parent::setUp();

        // Tes tidak boleh bergantung pada DNS.
        config(['siakad.cek_dns_email' => false]);

        // Nilai yang ada di pilihan form.
        DB::table('guru')->update(['jenis_kelamin' => 'Perempuan', 'telepon' => '081234567890']);
        DB::table('siswa')->update(['jenis_kelamin' => 'Perempuan']);

        $waktu = ['sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now()];
        DB::table('tingkat')->insert(['id_tingkat' => self::TINGKAT_BARU, 'nama_tingkat' => 'VIII'] + $waktu);
        DB::table('kurikulum')->insert(['id_kuri' => self::KURIKULUM_BARU, 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap'] + $waktu);
    }

    private function admin(): static
    {
        return $this->actingAs($this->admin, 'user');
    }

    private function buatKelasBaru(string $id = self::KELAS_BARU, string $nama = 'B'): void
    {
        DB::table('kelas')->insert([
            'id_kelas' => $id, 'nama_kelas' => $nama, 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_MAPEL, 'sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * Isian yang akan dikirim browser dari form di halaman $halaman yang
     * menuju $tujuan.
     *
     * @return array<string, string>
     */
    private function isianForm(string $halaman, string $tujuan): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$this->admin()->get($halaman)->assertOk()->getContent());
        $xpath = new \DOMXPath($dom);

        $form = null;
        foreach ($xpath->query('//form') as $f) {
            if (parse_url($f->getAttribute('action'), PHP_URL_PATH) === $tujuan) {
                $form = $f;
            }
        }
        $this->assertNotNull($form, "form ke $tujuan tidak ada di $halaman");

        $isian = [];
        foreach ($xpath->query('.//input[@name and not(@disabled) and not(@type="file")]', $form) as $input) {
            $isian[$input->getAttribute('name')] = $input->getAttribute('value');
        }
        foreach ($xpath->query('.//textarea[@name and not(@disabled)]', $form) as $textarea) {
            $isian[$textarea->getAttribute('name')] = $textarea->textContent;
        }
        foreach ($xpath->query('.//select[@name and not(@disabled)]', $form) as $select) {
            $terpilih = $xpath->query('.//option[@selected and not(@disabled)]', $select)->item(0);
            if ($terpilih) {
                $isian[$select->getAttribute('name')] = $terpilih->getAttribute('value');
            }
        }

        return $isian;
    }

    // --- Ubah: form dikirim seperti browser ---

    public static function formUbah(): array
    {
        return [
            'guru' => ['guru', 'id_guru', self::GURU_MAPEL, ['nama_guru' => 'Guru Diubah', 'alamat' => 'Alamat baru', 'pendidikan' => 'S2']],
            'siswa' => ['siswa', 'id_siswa', self::SISWA_1, ['nama' => 'Budi Diubah', 'alamat' => 'Alamat baru', 'nama_ayah' => 'Ayah baru']],
            'kelas' => ['kelas', 'id_kelas', self::KELAS, ['nama_kelas' => 'C', 'id_wali' => self::GURU_MAPEL, 'id_tingkat' => self::TINGKAT_BARU]],
            'tingkat' => ['tingkat', 'id_tingkat', self::TINGKAT, ['nama_tingkat' => 'IX']],
            'mapel' => ['mapel', 'id_mapel', self::MAPEL_MTK, ['id_guru' => self::GURU_MAPEL]],
            'admin' => ['admin', 'id', '1', ['name' => 'Admin Diubah', 'email' => 'diubah@siakad.test'], 'users'],
        ];
    }

    #[DataProvider('formUbah')]
    public function test_form_ubah_menyimpan_perubahan_dan_tidak_mengubah_id(string $menu, string $kunci, string $id, array $ubah, ?string $tabel = null): void
    {
        $tabel ??= $menu;
        $sebelum = (array) DB::table($tabel)->where($kunci, $id)->first();
        $jumlah = DB::table($tabel)->count();

        $isian = $this->isianForm("/$menu/edit/$id", "/$menu/update/$id");
        foreach (array_keys($ubah) as $kolom) {
            $this->assertArrayHasKey($kolom, $isian, "form ubah $menu tidak mengirim $kolom");
        }

        $this->admin()->post("/$menu/update/$id", array_merge($isian, $ubah))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/$menu")
            ->assertSessionHas('edit');

        $sesudah = (array) DB::table($tabel)->where($kunci, $id)->first();
        unset($sebelum['updated_at'], $sesudah['updated_at']);
        // Hanya kolom yang diubah yang berbeda; ID dan kolom lain tetap.
        $this->assertEquals(array_merge($sebelum, $ubah), $sesudah);
        $this->assertSame($jumlah, DB::table($tabel)->count());
    }

    // --- Guru ---

    private function formGuru(array $isi = []): array
    {
        return $isi + [
            'nip' => '199001012015011001', 'nama_guru' => 'Dewi Lestari', 'jenis_kelamin' => 'Perempuan', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '1990-01-01', 'alamat' => 'Kandat', 'telepon' => '081234567890', 'agama' => 'Islam',
            'pendidikan' => 'S1', 'email' => 'dewi@siakad.test',
        ];
    }

    public function test_tambah_guru_menyimpan_semua_isian_dan_password_awalnya(): void
    {
        $this->admin()->post('/guru', $this->formGuru())
            ->assertSessionHasNoErrors()->assertRedirect('/guru')->assertSessionHas('simpan');

        $this->assertDatabaseHas('guru', $this->formGuru() + ['sekolah_id' => $this->sekolahId()]);
        $guru = Guru::where('nip', '199001012015011001')->firstOrFail();
        $this->assertSame('dewi@siakad.test', session('password_awal')['email']);
        $this->assertTrue(Hash::check(session('password_awal')['password'], $guru->password));
        $this->assertTrue($guru->harus_ganti_password);
    }

    public function test_guru_dengan_isian_salah_atau_sudah_dipakai_ditolak(): void
    {
        $salah = [
            ['nip', self::NIP_WALI, 'NIP sudah terdaftar di sekolah ini!'],
            ['nip', 'bukan angka', 'NIP harus berupa angka!'],
            ['email', 'wali@siakad.test', 'Email ini sudah dipakai guru lain di sekolah ini.'],
            ['email', 'bukan-email', 'Email harus valid!'],
            ['telepon', '0812', 'Telepon minimal 10 karakter!'],
            ['telepon', 'nomor telepon', 'Telepon harus berupa angka!'],
        ];

        foreach ($salah as [$kolom, $isi, $pesan]) {
            foreach (['/guru', '/guru/update/'.self::GURU_MAPEL] as $url) {
                $this->admin()->post($url, $this->formGuru([$kolom => $isi]))->assertSessionHasErrors([$kolom => $pesan]);
            }
        }

        $this->assertSame(2, Guru::count());
        $this->assertSame([self::NIP_GURU, 'guru@siakad.test'], [$this->guru->fresh()->nip, $this->guru->fresh()->email]);
    }

    // --- Kelas ---

    private function formKelas(array $isi = []): array
    {
        return $isi + ['nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT, 'id_wali' => self::GURU_MAPEL, 'id_kuri' => self::KURIKULUM];
    }

    public function test_tambah_kelas(): void
    {
        $this->admin()->post('/kelas', $this->formKelas())
            ->assertSessionHasNoErrors()->assertRedirect('/kelas')->assertSessionHas('simpan');

        $this->assertDatabaseHas('kelas', $this->formKelas() + ['id_kelas' => self::KELAS_BARU, 'sekolah_id' => $this->sekolahId()]);
        $this->assertSame(2, Kelas::count());
    }

    public function test_satu_tingkat_boleh_lebih_dari_dua_kelas(): void
    {
        foreach (['B', 'C', 'D'] as $nama) {
            $this->admin()->post('/kelas', $this->formKelas(['nama_kelas' => $nama]))->assertSessionHasNoErrors();
        }

        $this->assertSame(4, Kelas::where('id_tingkat', self::TINGKAT)->count());
    }

    public function test_nama_kelas_aktif_yang_sama_di_satu_tingkat_ditolak(): void
    {
        $this->buatKelasBaru();

        $this->admin()->post('/kelas', $this->formKelas())
            ->assertSessionHasErrors(['nama_kelas' => 'Kelas dengan nama ini sudah ada di tingkat itu.']);
        $this->assertSame(2, Kelas::count());

        // Tingkat lain, atau kelas lama yang sudah nonaktif, tidak menghalangi.
        $this->admin()->post('/kelas', $this->formKelas(['id_tingkat' => self::TINGKAT_BARU]))->assertSessionHasNoErrors();
        DB::table('kelas')->where('id_kelas', self::KELAS_BARU)->update(['aktif' => false]);
        $this->admin()->post('/kelas', $this->formKelas())->assertSessionHasNoErrors();
        $this->assertSame(4, Kelas::count());
    }

    public function test_hapus_kelas_yang_tidak_dipakai(): void
    {
        $this->buatKelasBaru();

        $this->admin()->from('/kelas')->post('/kelas/delete/'.self::KELAS_BARU)->assertRedirect('/kelas');

        $this->assertNull(Kelas::find(self::KELAS_BARU));
        $this->assertNotNull(Kelas::find(self::KELAS));
    }

    // --- Tingkat ---

    public function test_tambah_tingkat(): void
    {
        $this->admin()->post('/tingkat', ['nama_tingkat' => 'IX'])
            ->assertSessionHasNoErrors()->assertRedirect('/tingkat')->assertSessionHas('simpan');

        $this->assertSame(1, Tingkat::where('nama_tingkat', 'IX')->count());
        $this->assertSame(3, Tingkat::count());
    }

    public function test_nama_tingkat_di_luar_jenjang_atau_sudah_ada_ditolak(): void
    {
        foreach (['/tingkat', '/tingkat/update/'.self::TINGKAT] as $url) {
            foreach (['Tujuh', 'X'] as $nama) {
                $this->admin()->post($url, ['nama_tingkat' => $nama])
                    ->assertSessionHasErrors(['nama_tingkat' => 'Tingkat harus salah satu dari VII, VIII, IX.']);
            }
            $this->admin()->post($url, ['nama_tingkat' => 'VIII'])
                ->assertSessionHasErrors(['nama_tingkat' => 'Tingkat ini sudah ada.']);
        }

        $this->assertSame(['VII', 'VIII'], Tingkat::orderBy('id_tingkat')->pluck('nama_tingkat')->all());
    }

    public static function tingkatPerJenjang(): array
    {
        return [
            'sd' => ['sd', ['I', 'II', 'III', 'IV', 'V', 'VI']],
            'sma' => ['sma', ['X', 'XI', 'XII']],
            'smk' => ['smk', ['X', 'XI', 'XII']],
        ];
    }

    #[DataProvider('tingkatPerJenjang')]
    public function test_pilihan_tingkat_mengikuti_jenjang_sekolah(string $jenjang, array $tingkat): void
    {
        DB::table('sekolah')->where('id', $this->sekolahId())->update(['jenjang' => $jenjang]);

        foreach ($tingkat as $nama) {
            $this->admin()->get('/tingkat/create')->assertOk()->assertSee('<option value="'.$nama.'"', false)
                ->assertDontSee('<option value="IX"', false);
            $this->admin()->post('/tingkat', ['nama_tingkat' => $nama])->assertSessionHasNoErrors();
        }

        // Semua tingkat jenjang ini sudah ada: tidak ada lagi yang bisa ditambah.
        $this->admin()->get('/tingkat')->assertOk()->assertDontSee('Tambah Tingkat');

        // Tingkat lama di luar jenjang tetap bisa disimpan dengan namanya sendiri.
        $this->admin()->get('/tingkat/edit/'.self::TINGKAT)->assertOk()->assertSee('<option value="VII"', false);
        $this->admin()->post('/tingkat/update/'.self::TINGKAT, ['nama_tingkat' => 'VII'])->assertSessionHasNoErrors();
    }

    public function test_tombol_tambah_tingkat_tampil_selama_masih_ada_yang_kurang(): void
    {
        $this->admin()->get('/tingkat')->assertOk()->assertSee('Tambah Tingkat');
    }

    public function test_hapus_tingkat_yang_tidak_dipakai(): void
    {
        $this->admin()->from('/tingkat')->post('/tingkat/delete/'.self::TINGKAT_BARU)->assertRedirect('/tingkat');

        $this->assertNull(Tingkat::find(self::TINGKAT_BARU));
        $this->assertNotNull(Tingkat::find(self::TINGKAT));
    }

    // --- Kurikulum ---

    public function test_tambah_kurikulum(): void
    {
        $this->admin()->post('/kurikulum', ['tahun_ajaran1' => '2027', 'tahun_ajaran2' => '2028', 'semester' => 'Ganjil'])
            ->assertSessionHasNoErrors()->assertRedirect('/kurikulum')->assertSessionHas('simpan');

        $this->assertDatabaseHas('kurikulum', [
            'id_kuri' => 'KRK-000003', 'tahun_ajaran' => '2027/2028', 'semester' => 'Ganjil', 'sekolah_id' => $this->sekolahId(),
        ]);
    }

    public function test_tahun_ajaran_bukan_angka_ditolak(): void
    {
        foreach (['/kurikulum', '/kurikulum/update/'.self::KURIKULUM_BARU] as $url) {
            $this->admin()->post($url, ['tahun_ajaran1' => 'dua ribu', 'tahun_ajaran2' => '2028', 'semester' => 'Ganjil'])
                ->assertSessionHasErrors(['tahun_ajaran1' => 'Tahun ajaran harus berupa angka']);
        }

        $this->assertSame(2, Kurikulum::count());
        $this->assertSame('2026/2027', Kurikulum::findOrFail(self::KURIKULUM_BARU)->tahun_ajaran);
    }

    // --- Admin ---

    public function test_hapus_admin_lain(): void
    {
        $lain = User::create(['name' => 'Admin Dua', 'email' => 'admin2@siakad.test', 'password' => Hash::make(self::PASSWORD)]);

        $this->admin()->from('/admin')->post('/admin/delete/'.$lain->id)->assertRedirect('/admin');

        $this->assertNull(User::find($lain->id));
        $this->assertNotNull(User::find($this->admin->id));
    }

    // --- Jadwal input nilai ---

    public function test_hapus_jadwal_input_nilai(): void
    {
        $id = DB::table('jadwal')->value('id');

        $this->admin()->post('/nilai/jadwal/delete/'.$id)->assertOk();

        $this->assertDatabaseMissing('jadwal', ['id' => $id]);
    }
}
