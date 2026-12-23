<?php

namespace Tests\Feature;

use App\Models\Concerns\MilikSekolah;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Support\ModulSekolah;
use App\Support\Penilaian;
use App\Support\SekolahAktif;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Data antar sekolah tidak bocor. Sekolah A (MTs Al Fajar, data contoh biasa)
 * dibuka di mtsalfajar.siakad.test, sekolah B (SMP Negeri 1 Contoh) di
 * smpn1.siakad.test. Admin, guru dan siswa sekolah A mencoba membuka,
 * mengubah dan menghapus data sekolah B lewat semua route yang ada.
 */
class IsolasiSekolahTest extends TestCase
{
    use SeedsSekolahLain;

    private OrangTua $ortuA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();

        // Modul tambahan nyala di kedua sekolah, supaya halamannya ikut diuji.
        foreach ([$this->sekolah, $this->sekolahB] as $sekolah) {
            ModulSekolah::simpan($sekolah, array_fill_keys(array_keys(ModulSekolah::MODUL), true));
        }

        // Orang tua sekolah A dengan anak Budi.
        $this->ortuA = new OrangTua(['nama' => 'Ortu Sekolah A', 'telepon' => '081200000001', 'password' => bcrypt(self::PASSWORD), 'aktif' => true]);
        $this->ortuA->harus_ganti_password = false;
        $this->ortuA->save();
        $this->ortuA->anak()->sync([self::SISWA_1]);
    }

    /** Parameter route diisi ID data sekolah B. */
    private function idSekolahB(): array
    {
        return [
            'siswa' => self::B_SISWA,
            'guru' => self::B_GURU,
            'kelas' => self::B_KELAS,
            'id_kelas' => self::B_KELAS,
            'mapel' => self::B_MAPEL,
            'mataPelajaran' => $this->bMataPelajaran,
            'kurikulum' => self::B_KURIKULUM,
            'id_kuri' => self::B_KURIKULUM,
            'tingkat' => self::B_TINGKAT,
            'admin' => $this->adminB->id,
            'jadwal' => $this->jadwalB,
            'ekstrakurikuler' => $this->bEkskul,
            'kokurikuler' => $this->bKokurikuler,
            'pengumuman' => $this->bPengumuman,
            'orangTua' => $this->bOrangTua,
            'tagihan' => $this->bTagihan,
            'jenisTagihan' => $this->bJenisTagihan,
            'tagihanSiswa' => $this->bTagihanSiswa,
            'pembayaran' => $this->bPembayaran,
            'tabungan' => $this->bTabungan,
            'notifikasi' => $this->bNotifikasi,
            // Impor: jenis bukan data sekolah; token pratinjau tidak dikenal.
            'jenis' => 'siswa',
            'token' => 'tokenSekolahLain',
        ];
    }

    /** Akun sekolah A yang boleh membuka route ini (lewat middleware role). */
    private function akunUntuk(Route $route): ?array
    {
        $role = collect($route->gatherMiddleware())->first(fn ($m) => is_string($m) && str_starts_with($m, 'role:'));

        return match ($role) {
            'role:user', 'role:user,guru' => [$this->admin, 'user'],
            'role:guru', 'role:guru,siswa' => [$this->wali, 'guru'],
            'role:siswa' => [$this->siswa, 'siswa'],
            'role:ortu' => [$this->ortuA, 'ortu'],
            default => null,
        };
    }

    /** Route web yang butuh login, dengan akun sekolah A yang membukanya. */
    private function routeBerakun(): array
    {
        return collect(RouteFacade::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => in_array('web', $r->gatherMiddleware(), true) && $this->akunUntuk($r) !== null)
            ->values()
            ->all();
    }

    public function test_semua_route_dengan_id_sekolah_lain_ditolak_dan_tidak_mengubah_apa_pun(): void
    {
        $sebelum = $this->dataSekolahB();
        $diuji = 0;

        foreach ($this->routeBerakun() as $route) {
            if ($route->parameterNames() === []) {
                continue;
            }

            [$akun, $guard] = $this->akunUntuk($route);
            $url = self::HOST_A.'/'.ltrim(preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => $this->idSekolahB()[$m[1]], $route->uri()), '/');
            $method = in_array('POST', $route->methods(), true) ? 'post' : 'get';

            foreach ([[], $this->ajaxHeaders()] as $header) {
                $response = $this->actingAs($akun, $guard)->{$method}($url, ['id_siswa' => self::B_SISWA, 'alasan' => 'tes', 'nilai' => [1]], $header);
                $diuji++;

                $status = $response->getStatusCode();
                if (in_array($status, [403, 404], true)) {
                    continue;
                }

                // Route ber-parameter yang tidak 404: daftar mapel per kelas
                // (parameter biasa, bukan model), dan halaman impor yang
                // parameternya bukan data sekolah (template, unggah tanpa file,
                // hasil dengan token yang tidak dikenal). Isinya harus kosong.
                $this->assertContains($route->getName(), ['nilai.showmapel', 'impor.template', 'impor.unggah', 'impor.hasil'], "$method $url membalas $status");
                $this->assertDoesNotMatchRegularExpression('/Sekolah Lain|'.self::B_MAPEL.'/', (string) $response->getContent());
            }
        }

        $this->assertGreaterThan(60, $diuji);
        $this->assertEquals($sebelum, $this->dataSekolahB(), 'Data sekolah B berubah');
    }

    public function test_semua_halaman_dan_daftar_tidak_menampilkan_data_sekolah_lain(): void
    {
        $diuji = 0;

        foreach ($this->routeBerakun() as $route) {
            if ($route->parameterNames() !== [] || ! in_array('GET', $route->methods(), true)) {
                continue;
            }

            [$akun, $guard] = $this->akunUntuk($route);
            foreach ([[], $this->ajaxHeaders()] as $header) {
                $response = $this->actingAs($akun, $guard)->get(self::HOST_A.'/'.ltrim($route->uri(), '/'), $header);
                $diuji++;

                // Siswa perlu perhatian tanpa ?id_kelas= membalas 404.
                $this->assertContains($response->getStatusCode(), $route->getName() === 'perhatian' ? [404] : [200, 302], $route->uri());
                $isi = (string) $response->getContent();
                foreach ([self::B_NAMA_SISWA, self::B_NAMA_GURU, 'Fisika Sekolah Lain', 'Jadwal Sekolah Lain', 'Admin Sekolah Lain', 'SMP Negeri 1 Contoh', 'Pramuka Sekolah Lain', 'Kokurikuler Sekolah Lain', 'Presensi Sekolah Lain', 'Pengumuman Sekolah Lain', 'Ortu Sekolah Lain', 'SPP Sekolah Lain', 'KW-2027-00001', 'TB-2027-00077', self::B_KELAS] as $teks) {
                    $this->assertStringNotContainsString($teks, $isi, $route->uri());
                }
            }
        }

        $this->assertGreaterThan(30, $diuji);
    }

    public function test_daftar_datatables_hanya_menghitung_data_sekolah_sendiri(): void
    {
        // Sekolah B punya satu baris di setiap daftar.
        $jumlah = ['/admin' => 1, '/guru' => 2, '/siswa' => 2, '/kelas' => 1, '/mapel' => 2, '/kurikulum' => 1,
            '/tingkat' => 1, '/nilai/show' => 2, '/nilai/jadwal' => 1];

        foreach ($jumlah as $url => $n) {
            $this->actingAs($this->admin, 'user')->get(self::HOST_A.$url, $this->ajaxHeaders())
                ->assertOk()->assertJsonPath('recordsTotal', $n);
            $this->actingAs($this->adminB, 'user')->get(self::HOST_B.$url, $this->ajaxHeaders())
                ->assertOk()->assertJsonPath('recordsTotal', 1);
        }
    }

    public function test_siswa_perlu_perhatian_kelas_sekolah_lain_404(): void
    {
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/dashboard/perhatian?id_kelas='.self::B_KELAS)->assertNotFound();
        $this->actingAs($this->admin, 'user')->get(self::HOST_A.'/dashboard/perhatian?id_kelas='.self::KELAS)->assertOk();
    }

    public function test_sekolah_lain_bisa_membuka_datanya_sendiri(): void
    {
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/siswa/edit/'.self::B_SISWA)
            ->assertOk()->assertSee(self::B_NAMA_SISWA);
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/dashboard')
            ->assertOk()->assertSee('SMP Negeri 1 Contoh')->assertDontSee('MTs Al Fajar Kandat');

        // Siswa sekolah A tidak terlihat dari sekolah B.
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/siswa/edit/'.self::SISWA_1)->assertNotFound();
    }

    public function test_login_dicari_di_sekolah_yang_dibuka(): void
    {
        // Akun sekolah B tidak bisa login di alamat sekolah A.
        $this->post(self::HOST_A.'/postlogin', ['email' => 'admin-b@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/')->assertSessionHas('error');
        $this->post(self::HOST_A.'/postlogin', ['email' => 'siswa-b@siakad.test', 'password' => self::PASSWORD])
            ->assertSessionHas('error');
        $this->assertGuest('user');
        $this->assertGuest('siswa');

        // Email yang sama di dua sekolah: masing-masing masuk ke akunnya sendiri.
        $this->post(self::HOST_B.'/postlogin', ['email' => 'wali@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard');
        $this->assertSame(self::B_GURU, (string) Auth::guard('guru')->user()->getKey());

        Auth::guard('guru')->logout();
        $this->app['auth']->forgetGuards();

        $this->post(self::HOST_A.'/postlogin', ['email' => 'wali@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard');
        $this->assertSame(self::GURU_WALI, (string) Auth::guard('guru')->user()->getKey());
    }

    public function test_sesi_login_sekolah_lain_dianggap_tamu(): void
    {
        foreach ([[$this->admin, 'user', '/dashboard'], [$this->wali, 'guru', '/dashboard'], [$this->siswa, 'siswa', '/dashboard2']] as [$akun, $guard, $url]) {
            // Sesi berisi ID akun sekolah A: terbuka di alamat sekolah A ...
            $this->app['auth']->forgetGuards();
            $this->withSession([Auth::guard($guard)->getName() => $akun->getKey()])
                ->get(self::HOST_A.$url)
                ->assertOk();
            $this->flushSession();

            // ... tapi di alamat sekolah B akunnya tidak ada, jadi dianggap tamu.
            $this->app['auth']->forgetGuards();
            $this->withSession([Auth::guard($guard)->getName() => $akun->getKey()])
                ->get(self::HOST_B.$url)
                ->assertRedirect(route('login'));
            $this->flushSession();
        }
    }

    public function test_akun_sekolah_lain_ditolak_walau_sudah_masuk(): void
    {
        $this->actingAs($this->admin, 'user')->get(self::HOST_B.'/dashboard')->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->get(self::HOST_B.'/dashboard2')->assertForbidden();
    }

    public function test_form_tidak_bisa_menunjuk_data_sekolah_lain(): void
    {
        $siswa = [
            'nisn' => '0012399999', 'nama' => 'Siswa Baru', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-01-01', 'nama_ayah' => 'A', 'nama_ibu' => 'B', 'alamat' => 'C', 'telepon' => '0812',
            'agama' => 'Islam', 'email' => 'baru@siakad.test', 'id_kelas' => self::B_KELAS,
        ];
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/siswa', $siswa)->assertSessionHasErrors('id_kelas');

        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/kelas', [
            'nama_kelas' => 'X', 'id_tingkat' => self::B_TINGKAT, 'id_wali' => self::B_GURU, 'id_kuri' => self::B_KURIKULUM,
        ])->assertSessionHasErrors(['id_tingkat', 'id_wali', 'id_kuri']);

        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/kelas/update/'.self::KELAS, [
            'id_kelas' => self::KELAS, 'nama_kelas' => 'A', 'id_tingkat' => self::B_TINGKAT, 'id_wali' => self::B_GURU, 'id_kuri' => self::B_KURIKULUM,
        ])->assertSessionHasErrors(['id_tingkat', 'id_wali', 'id_kuri']);

        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/mapel', [
            'id_mata_pelajaran' => $this->bMataPelajaran, 'id_guru' => self::B_GURU, 'id_kelas' => self::B_KELAS,
        ])->assertSessionHasErrors(['id_mata_pelajaran', 'id_guru', 'id_kelas']);

        $this->assertSame(0, DB::table('siswa')->where('nisn', '0012399999')->count());
        $this->assertSame(self::GURU_WALI, DB::table('kelas')->where('id_kelas', self::KELAS)->value('id_wali'));
        $this->assertSame(1, DB::table('mapel')->where('sekolah_id', $this->sekolahB->id)->count());
    }

    public function test_nilai_dan_catatan_tidak_bisa_dikirim_untuk_sekolah_lain(): void
    {
        $sebelum = $this->dataSekolahB();

        // Mapel sekolah B: 404 karena tidak terlihat dari sekolah A.
        $this->actingAs($this->wali, 'guru')->post(self::HOST_A.'/rapot/mapel/create', [
            'id_mapel' => [self::B_MAPEL], 'id_siswa' => [self::B_SISWA], 'nilai' => [99],
        ])->assertNotFound();

        // Siswa sekolah B lewat mapel sekolah A: ditolak, bukan siswa kelas itu.
        $this->actingAs($this->wali, 'guru')->post(self::HOST_A.'/rapot/mapel/create', [
            'id_mapel' => [self::MAPEL_MTK], 'id_siswa' => [self::B_SISWA], 'nilai' => [99],
        ])->assertStatus(422);

        $this->actingAs($this->wali, 'guru')->post(self::HOST_A.'/wali/catatan', [
            'id_siswa' => self::B_SISWA, 'keterangan' => 'Diubah sekolah lain', 'sakit' => 9, 'izin' => 9, 'alpa' => 9,
        ])->assertNotFound();

        $this->assertEquals($sebelum, $this->dataSekolahB());
    }

    public function test_tutup_semester_dan_kenaikan_hanya_di_sekolah_sendiri(): void
    {
        $sebelum = $this->dataSekolahB();
        DB::table('kurikulum')->insert(['sekolah_id' => $this->sekolahId(), 'id_kuri' => 'KRK-000002', 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap', 'created_at' => now(), 'updated_at' => now()]);

        // Menutup input nilai hanya menutup jadwal sekolah sendiri.
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/semester/tutup-input')->assertSessionHas('success');
        // Semester sekolah B tidak bisa dipakai sebagai asal atau tujuan.
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/semester/tutup', [
            'asal' => self::B_KURIKULUM, 'tujuan' => 'KRK-000002', 'konfirmasi' => '1',
        ])->assertSessionHasErrors('asal');
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/semester/tutup', [
            'asal' => self::KURIKULUM, 'tujuan' => self::B_KURIKULUM, 'konfirmasi' => '1',
        ])->assertSessionHasErrors('tujuan');

        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/semester/tutup', [
            'asal' => self::KURIKULUM, 'tujuan' => 'KRK-000002', 'konfirmasi' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('KRK-000002', DB::table('kelas')->where('id_kelas', self::KELAS)->value('id_kuri'));

        // Kenaikan kelas sekolah A tidak bisa memindah siswa ke kelas sekolah B.
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/semester/kenaikan', [
            'kelas' => self::B_KELAS, 'tujuan' => [self::B_SISWA => self::KELAS],
        ])->assertNotFound();
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/semester/kenaikan', [
            'kelas' => self::KELAS, 'tujuan' => [self::SISWA_1 => self::B_KELAS],
        ])->assertSessionHasErrors('tujuan');

        $this->assertEquals($sebelum, $this->dataSekolahB());
    }

    public function test_pengaturan_penilaian_dan_jadwal_per_sekolah(): void
    {
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/pengaturan-penilaian', [
            'kriteria' => 80, 'predikat' => ['A' => 92, 'B' => 82, 'C' => 72],
            // Mata pelajaran sekolah B diabaikan.
            'kriteria_mapel' => [$this->mataPelajaranB() => 10],
        ])->assertRedirect();
        $this->assertSame(80, Penilaian::untuk($this->sekolah->fresh())->kriteria());
        $this->assertSame(60, Penilaian::untuk($this->sekolahB->fresh())->kriteria());
        $this->assertNull(DB::table('mata_pelajaran')->where('id', $this->mataPelajaranB())->value('kriteria'));

        // Jadwal aktif sekolah B tidak membuka input nilai di sekolah A.
        DB::table('jadwal')->where('sekolah_id', $this->sekolahId())->update(['status' => 'Disabled']);
        $this->actingAs($this->wali, 'guru')->get(self::HOST_A.'/rapot/mapel/'.self::MAPEL_MTK)->assertForbidden();
    }

    public function test_sekolah_baru_tanpa_pengaturan_penilaian_memakai_bawaan_lalu_mengaturnya(): void
    {
        $this->sekolahB->forceFill(['pengaturan' => null])->save();

        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/nilai/show')->assertOk();
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/nilai/show/'.self::B_SISWA)->assertOk()->assertSee('Kriteria');
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/pengaturan-penilaian')->assertOk()->assertSee('name="kriteria" value="75"', false);
        $this->actingAs($this->adminB, 'user')->post(self::HOST_B.'/pengaturan-penilaian', [
            'kriteria' => 70, 'predikat' => ['A' => 90, 'B' => 75, 'C' => 70],
        ])->assertRedirect();

        $this->assertSame(70, Penilaian::untuk($this->sekolahB->fresh())->kriteria());
        $this->assertSame(75, Penilaian::untuk($this->sekolah->fresh())->kriteria());
    }

    private function mataPelajaranB(): int
    {
        return $this->bMataPelajaran;
    }

    public function test_data_baru_masuk_ke_sekolah_yang_dibuka(): void
    {
        $this->actingAs($this->adminB, 'user')->post(self::HOST_B.'/siswa', [
            'nisn' => '0099999998', 'nama' => 'Siswa Baru B', 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Contoh',
            'tanggal_lahir' => '2011-01-01', 'nama_ayah' => 'A', 'nama_ibu' => 'B', 'alamat' => 'C', 'telepon' => '0812',
            'agama' => 'Islam', 'email' => 'baru-b@siakad.test', 'id_kelas' => self::B_KELAS,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($this->adminB, 'user')->post(self::HOST_B.'/nilai/jadwal', [
            'judul' => 'Baru', 'tanggal_mulai' => now(), 'tanggal_selesai' => now()->addDay(),
        ])->assertRedirect();

        $this->assertSame($this->sekolahB->id, (int) DB::table('siswa')->where('nisn', '0099999998')->value('sekolah_id'));
        // Riwayat kelas yang dicatat otomatis ikut sekolah B.
        $this->assertSame($this->sekolahB->id, (int) DB::table('riwayat_kelas')->where('id_siswa', DB::table('siswa')->where('nisn', '0099999998')->value('id_siswa'))->value('sekolah_id'));
        $this->assertSame($this->sekolahB->id, (int) DB::table('jadwal')->where('judul', 'Baru')->value('sekolah_id'));
    }

    public function test_email_admin_dan_guru_unik_per_sekolah(): void
    {
        // Email admin sekolah B boleh dipakai di sekolah A.
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/admin', [
            'name' => 'Admin Kedua', 'email' => 'admin-b@siakad.test', 'password' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        // Email yang sudah dipakai di sekolah sendiri ditolak (dulu error 500).
        $this->actingAs($this->admin, 'user')->post(self::HOST_A.'/admin', [
            'name' => 'Admin Ketiga', 'email' => 'admin@siakad.test', 'password' => 'rahasia123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(2, DB::table('users')->where('email', 'admin-b@siakad.test')->count());
    }

    public function test_alamat_menentukan_sekolah(): void
    {
        $this->get(self::HOST_A.'/')->assertOk()->assertSee('MTs Al Fajar Kandat');
        $this->get(self::HOST_B.'/')->assertOk()->assertSee('SMP Negeri 1 Contoh')->assertDontSee('MTs Al Fajar Kandat');

        // Subdomain yang tidak terdaftar tidak jatuh ke sekolah mana pun.
        $this->get('http://tidakada.siakad.test/')->assertNotFound();

        // Dua sekolah tanpa sekolah bawaan: alamat lain 404.
        $this->get('http://localhost/')->assertNotFound();

        config(['siakad.sekolah_bawaan' => 'mtsalfajar']);
        $this->get('http://localhost/')->assertOk()->assertSee('MTs Al Fajar Kandat');

        // Domain sendiri.
        $this->sekolahB->update(['domain' => 'siakad.smpn1contoh.sch.id']);
        $this->get('http://siakad.smpn1contoh.sch.id/')->assertOk()->assertSee('SMP Negeri 1 Contoh');

        // Sekolah yang dinonaktifkan.
        $this->sekolahB->update(['aktif' => false]);
        $this->get(self::HOST_B.'/')->assertForbidden();
    }

    public function test_setiap_tabel_dengan_sekolah_id_punya_model_yang_disaring(): void
    {
        $model = collect(glob(app_path('Models/*.php')))
            ->map(fn ($f) => 'App\\Models\\'.basename($f, '.php'))
            ->push(\App\User::class)
            ->filter(fn ($c) => in_array(MilikSekolah::class, class_uses_recursive($c), true))
            ->map(fn ($c) => (new $c)->getTable())
            ->sort()->values()->all();

        // log_pengelola, log_error dan tagihan sengaja tidak disaring: hanya dibaca di
        // area pengelola (semua sekolah) dan boleh tanpa sekolah.
        $bukanDataSekolah = ['log_pengelola', 'log_error', 'tagihan'];

        $tabel = collect(Schema::getTableListing(schemaQualified: false))
            ->filter(fn ($t) => Schema::hasColumn($t, 'sekolah_id'))
            ->reject(fn ($t) => in_array($t, $bukanDataSekolah, true))
            ->sort()->values()->all();

        $this->assertSame($tabel, $model);
        $this->assertCount(33, $tabel);
    }

    public function test_tanpa_sekolah_aktif_query_membaca_semua_sekolah(): void
    {
        // Perintah artisan (misalnya siakad:kunci-rapot) tidak punya sekolah aktif.
        SekolahAktif::set(null);
        $this->assertSame(3, Siswa::count());
        $this->assertSame(2, Kelas::count());

        SekolahAktif::set($this->sekolahB);
        $this->assertSame([self::B_SISWA], Siswa::pluck('id_siswa')->all());
        $this->assertNull(Guru::find(self::GURU_WALI));
        $this->assertNull(Kurikulum::find(self::KURIKULUM));
    }
}
