<?php

namespace Tests\Feature;

use App\Models\LogPengelola;
use App\Models\Pengelola;
use App\Models\Sekolah;
use App\Services\PemakaianSekolah;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SeedsSekolahLain;
use App\Support\Totp;
use Tests\TestCase;

/**
 * Halaman pengelola siakad (super admin) di /pengelola: login sendiri,
 * daftar sekolah dengan angka pemakaian, tambah, ubah, hentikan dan aktifkan
 * sekolah, password admin baru, dan masuk sebagai admin sekolah dengan
 * tautan sekali pakai. Semua tindakan tercatat di log_pengelola.
 */
class PengelolaTest extends TestCase
{
    use SeedsSekolahLain;

    private const PENGELOLA = 'http://admin.siakad.test';

    private Pengelola $pengelola;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();
        config(['siakad.host_pengelola' => 'admin.siakad.test']);

        $this->pengelola = $this->pengelolaBaru();
    }

    private function sebagaiPengelola(): static
    {
        return $this->actingAs($this->pengelola, 'pengelola');
    }

    /** Token dari alamat tujuan redirect masuk sebagai admin. */
    private function mintaTautanMasuk(?User $admin = null, string $alasan = 'Admin minta bantuan atur semester'): string
    {
        $admin ??= $this->adminB;
        $response = $this->sebagaiPengelola()->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/masuk', [
            'user_id' => $admin->id,
            'alasan' => $alasan,
        ]);

        $response->assertRedirect();
        $tujuan = $response->headers->get('Location');
        $this->assertStringStartsWith(self::HOST_B.'/masuk-pengelola/', $tujuan);

        return $tujuan;
    }

    private function keluarSemua(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
    }

    // Login dan akses

    public function test_tamu_diarahkan_ke_login_pengelola(): void
    {
        $this->get(self::PENGELOLA.'/pengelola')->assertRedirect(route('pengelola.login'));
        $this->get(self::PENGELOLA.'/pengelola/login')->assertOk()->assertSee('Pengelola Siakad');
    }

    public function test_login_pengelola_dan_log(): void
    {
        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('pengelola');

        // Password benar belum cukup: diminta kode authenticator dulu.
        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'rahasia-pengelola'])
            ->assertRedirect(route('pengelola.login.kode'));
        $this->assertGuest('pengelola');
        $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => Totp::kode(self::RAHASIA_DUA_LANGKAH, Totp::langkah())])
            ->assertRedirect(route('pengelola.index'));
        $this->assertAuthenticatedAs($this->pengelola, 'pengelola');
        $this->assertSame(1, LogPengelola::where('aksi', LogPengelola::LOGIN)->where('pengelola_id', $this->pengelola->id)->count());

        $this->get(self::PENGELOLA.'/pengelola')->assertOk()->assertSee('MTs Al Fajar Kandat')->assertSee('SMP Negeri 1 Contoh');

        $this->post(self::PENGELOLA.'/pengelola/logout')->assertRedirect(route('pengelola.login'));
        $this->assertGuest('pengelola');
    }

    public function test_login_pengelola_dibatasi_setelah_lima_kali_salah(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'salah'.$i]);
        }

        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'rahasia-pengelola'])
            ->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Terlalu banyak percobaan.', session('errors')->first('email'));
        $this->assertGuest('pengelola');
    }

    public function test_akun_sekolah_tidak_bisa_membuka_halaman_pengelola(): void
    {
        $this->actingAs($this->admin, 'user')->get(self::PENGELOLA.'/pengelola')->assertRedirect(route('pengelola.login'));
        $this->actingAs($this->wali, 'guru')->get(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id)->assertRedirect(route('pengelola.login'));

        // Akun admin sekolah tidak bisa login di halaman pengelola.
        $this->keluarSemua();
        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'admin@siakad.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
    }

    public function test_pengelola_tidak_otomatis_masuk_ke_sekolah(): void
    {
        $this->sebagaiPengelola()->get(self::HOST_A.'/dashboard')->assertRedirect(route('login'));
    }

    public function test_halaman_pengelola_hanya_di_alamat_pengelola(): void
    {
        $this->sebagaiPengelola()->get(self::HOST_A.'/pengelola')->assertNotFound();
        $this->get(self::HOST_B.'/pengelola/login')->assertNotFound();

        // Alamat pengelola tidak membuka sekolah mana pun.
        $this->get(self::PENGELOLA.'/')->assertRedirect('/pengelola');
        $this->get(self::PENGELOLA.'/dashboard')->assertRedirect('/pengelola');
    }

    public function test_tanpa_host_pengelola_terbuka_di_alamat_mana_pun_walau_sekolah_tidak_dikenali(): void
    {
        config(['siakad.host_pengelola' => null]);

        // Dua sekolah tanpa sekolah bawaan: localhost bukan sekolah mana pun.
        $this->get('http://localhost/')->assertNotFound();
        $this->get('http://localhost/pengelola/login')->assertOk();
        $this->sebagaiPengelola()->get('http://localhost/pengelola')->assertOk()->assertSee('SMP Negeri 1 Contoh');
    }

    // Daftar sekolah dan pemakaian

    public function test_angka_pemakaian_per_sekolah(): void
    {
        DB::table('siswa')->where('sekolah_id', $this->sekolahId())->where('id_siswa', self::SISWA_2)->update(['status' => 'lulus']);

        $pemakaian = app(PemakaianSekolah::class)->semua();

        foreach ([$this->sekolahId(), $this->sekolahB->id] as $id) {
            $this->assertSame(DB::table('users')->where('sekolah_id', $id)->count(), $pemakaian[$id]['admin']);
            $this->assertSame(DB::table('guru')->where('sekolah_id', $id)->count(), $pemakaian[$id]['guru']);
            $this->assertSame(DB::table('kelas')->where('sekolah_id', $id)->count(), $pemakaian[$id]['kelas']);
            $this->assertSame(DB::table('detnilai')->where('sekolah_id', $id)->whereNotNull('nilai')->count(), $pemakaian[$id]['nilai']);
            $this->assertSame(DB::table('siswa')->where('sekolah_id', $id)->where('status', 'aktif')->count(), $pemakaian[$id]['siswa']);
        }
        $this->assertSame(1, $pemakaian[$this->sekolahId()]['siswa']);
        $this->assertSame(1, $pemakaian[$this->sekolahB->id]['siswa']);
        $this->assertNotNull($pemakaian[$this->sekolahB->id]['nilai_terakhir']);

        // Sekolah baru tanpa data tetap muncul dengan angka nol.
        $kosong = Sekolah::create(['slug' => 'kosong', 'nama' => 'Sekolah Kosong', 'jenjang' => 'sd', 'naungan' => 'kemendikdasmen']);
        $this->assertSame(0, app(PemakaianSekolah::class)->untuk($kosong->id)['guru']);
        $this->assertNull(app(PemakaianSekolah::class)->untuk($kosong->id)['nilai_terakhir']);
    }

    public function test_halaman_sekolah_menampilkan_pemakaian_admin_dan_log(): void
    {
        $this->sebagaiPengelola()->get(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id)
            ->assertOk()
            ->assertSee('SMP Negeri 1 Contoh')
            ->assertSee('smpn1.siakad.test')
            ->assertSee($this->adminB->email)
            ->assertDontSee('admin@siakad.test');
    }

    // Tambah dan ubah sekolah

    public function test_tambah_sekolah_dengan_admin_pertama(): void
    {
        $response = $this->sebagaiPengelola()->post(self::PENGELOLA.'/pengelola/sekolah', [
            'nama' => 'SD Negeri 2 Contoh',
            'slug' => 'sdn2',
            'jenjang' => 'sd',
            'naungan' => 'kemendikdasmen',
            'admin_nama' => 'Operator SD',
            'admin_email' => 'operator@sdn2.test',
        ]);

        $sekolah = Sekolah::where('slug', 'sdn2')->firstOrFail();
        $response->assertRedirect(route('pengelola.sekolah.show', $sekolah));
        $this->assertTrue($sekolah->aktif);

        $akun = session('password_admin');
        $this->assertSame('operator@sdn2.test', $akun['email']);
        $this->assertSame(1, LogPengelola::where('aksi', LogPengelola::BUAT_SEKOLAH)->where('sekolah_id', $sekolah->id)->count());

        // Password ditampilkan sekali di halaman sekolah.
        $this->get(self::PENGELOLA.'/pengelola/sekolah/'.$sekolah->id)->assertSee($akun['password']);
        $this->get(self::PENGELOLA.'/pengelola/sekolah/'.$sekolah->id)->assertDontSee($akun['password']);

        // Admin baru bisa login di alamat sekolahnya, tidak di sekolah lain.
        $this->keluarSemua();
        $this->post('http://sdn2.siakad.test/postlogin', ['email' => 'operator@sdn2.test', 'password' => $akun['password']])->assertRedirect('/dashboard');
        $this->keluarSemua();
        $this->post(self::HOST_A.'/postlogin', ['email' => 'operator@sdn2.test', 'password' => $akun['password']])->assertRedirect('/');
        $this->assertGuest('user');
    }

    public function test_slug_sekolah_dicek(): void
    {
        $data = ['nama' => 'Sekolah', 'jenjang' => 'smp', 'naungan' => 'kemenag', 'admin_nama' => 'A', 'admin_email' => 'a@a.test'];

        foreach (['smpn1' => 'Slug ini sudah dipakai sekolah lain.', 'admin' => 'Slug ini disimpan untuk keperluan lain. Pilih slug lain.', 'Bukan Slug' => null, '-awal' => null] as $slug => $pesan) {
            $response = $this->sebagaiPengelola()->post(self::PENGELOLA.'/pengelola/sekolah', $data + ['slug' => $slug]);
            $pesan === null ? $response->assertSessionHasErrors('slug') : $response->assertSessionHasErrors(['slug' => $pesan]);
        }

        $this->assertSame(2, Sekolah::count());
    }

    public function test_ubah_sekolah_dan_alamatnya(): void
    {
        $this->sebagaiPengelola()->put(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id, [
            'nama' => 'SMP Negeri 1 Contoh Baru',
            'slug' => 'SMPN1baru',
            'domain' => 'Siakad.SMPN1Contoh.sch.id',
            'jenjang' => 'smp',
            'naungan' => 'kemendikdasmen',
        ])->assertRedirect(route('pengelola.sekolah.show', $this->sekolahB));

        $this->sekolahB->refresh();
        $this->assertSame('smpn1baru', $this->sekolahB->slug);
        $this->assertSame('siakad.smpn1contoh.sch.id', $this->sekolahB->domain);
        $log = LogPengelola::where('aksi', LogPengelola::UBAH_SEKOLAH)->firstOrFail();
        foreach (['nama', 'slug', 'domain'] as $kolom) {
            $this->assertStringContainsString($kolom, $log->keterangan);
        }
        $this->assertStringNotContainsString('jenjang', $log->keterangan);

        $this->get('http://siakad.smpn1contoh.sch.id/')->assertOk()->assertSee('SMP Negeri 1 Contoh Baru');
        $this->get('http://smpn1baru.siakad.test/')->assertOk();
        $this->get(self::HOST_B.'/')->assertNotFound();
    }

    public function test_domain_dicek(): void
    {
        $this->sekolahB->update(['domain' => 'siakad.smpn1contoh.sch.id']);
        $data = ['nama' => 'MTs', 'slug' => 'mtsalfajar', 'jenjang' => 'smp', 'naungan' => 'kemenag'];

        foreach (['siakad.smpn1contoh.sch.id', 'https://contoh.sch.id', 'contoh.sch.id/rapot', 'siakad.test', 'admin.siakad.test'] as $domain) {
            $this->sebagaiPengelola()->put(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahId(), $data + ['domain' => $domain])
                ->assertSessionHasErrors('domain');
        }

        $this->assertNull(Sekolah::find($this->sekolahId())->domain);
    }

    // Hentikan dan aktifkan

    public function test_hentikan_dan_aktifkan_sekolah(): void
    {
        $this->sebagaiPengelola()->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/status', ['aktif' => 0, 'alasan' => 'Langganan habis'])
            ->assertRedirect(route('pengelola.sekolah.show', $this->sekolahB));

        $this->assertFalse($this->sekolahB->refresh()->aktif);
        $this->assertSame('Langganan habis', LogPengelola::where('aksi', LogPengelola::HENTIKAN)->value('alasan'));
        $this->get(self::HOST_B.'/')->assertForbidden();
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/dashboard')->assertForbidden();
        $this->get(self::HOST_A.'/')->assertOk();

        $this->sebagaiPengelola()->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/status', ['aktif' => 1]);
        $this->assertTrue($this->sekolahB->refresh()->aktif);
        $this->assertSame(1, LogPengelola::where('aksi', LogPengelola::AKTIFKAN)->count());
        $this->get(self::HOST_B.'/')->assertOk();
    }

    // Password admin

    public function test_password_admin_baru(): void
    {
        $this->sebagaiPengelola()->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/admin/'.$this->adminB->id.'/password')
            ->assertRedirect(route('pengelola.sekolah.show', $this->sekolahB));

        $password = session('password_admin')['password'];
        $this->assertSame(1, LogPengelola::where('aksi', LogPengelola::PASSWORD_ADMIN)->where('user_id', $this->adminB->id)->count());

        $this->keluarSemua();
        $this->post(self::HOST_B.'/postlogin', ['email' => $this->adminB->email, 'password' => self::PASSWORD])->assertRedirect('/');
        $this->post(self::HOST_B.'/postlogin', ['email' => $this->adminB->email, 'password' => $password])->assertRedirect('/dashboard');
    }

    public function test_password_admin_sekolah_lain_ditolak(): void
    {
        $sebelum = DB::table('users')->where('id', $this->admin->id)->value('password');

        $this->sebagaiPengelola()->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/admin/'.$this->admin->id.'/password')
            ->assertNotFound();

        $this->assertSame($sebelum, DB::table('users')->where('id', $this->admin->id)->value('password'));
    }

    // Masuk sebagai admin sekolah

    public function test_masuk_sebagai_admin_sekolah_dan_selesai(): void
    {
        $tautan = $this->mintaTautanMasuk();
        $log = LogPengelola::where('aksi', LogPengelola::MASUK_ADMIN)->firstOrFail();
        $this->assertSame('Admin minta bantuan atur semester', $log->alasan);
        $this->assertSame($this->adminB->id, (int) $log->user_id);
        $this->assertNull($log->mulai_at);

        // Token tidak disimpan apa adanya.
        $token = substr($tautan, strrpos($tautan, '/') + 1);
        $this->assertSame(hash('sha256', $token), DB::table('log_pengelola')->where('id', $log->id)->value('token_hash'));

        $this->keluarSemua();
        $this->get($tautan)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->adminB, 'user');
        $this->assertNotNull($log->refresh()->mulai_at);
        $this->assertNull(DB::table('log_pengelola')->where('id', $log->id)->value('token_hash'));

        $this->get(self::HOST_B.'/dashboard')->assertOk()
            ->assertSee('Pengelola siakad sedang membantu sekolah ini')
            ->assertSee('SMP Negeri 1 Contoh');

        $this->post(self::HOST_B.'/masuk-pengelola/selesai')->assertRedirect(self::PENGELOLA.'/pengelola');
        $this->assertGuest('user');
        $this->assertNotNull($log->refresh()->selesai_at);
    }

    public function test_tautan_masuk_hanya_sekali(): void
    {
        $tautan = $this->mintaTautanMasuk();

        $this->keluarSemua();
        $this->get($tautan)->assertRedirect('/dashboard');

        $this->keluarSemua();
        $this->get($tautan)->assertForbidden();
        $this->assertGuest('user');
    }

    public function test_tautan_masuk_kedaluwarsa(): void
    {
        $tautan = $this->mintaTautanMasuk();

        $this->travel(LogPengelola::MENIT_TOKEN + 1)->minutes();
        $this->keluarSemua();
        $this->get($tautan)->assertForbidden();
        $this->assertGuest('user');
    }

    public function test_tautan_masuk_tidak_berlaku_di_sekolah_lain(): void
    {
        $tautan = $this->mintaTautanMasuk();

        $this->keluarSemua();
        $this->get(str_replace(self::HOST_B, self::HOST_A, $tautan))->assertForbidden();
        $this->assertGuest('user');

        // Tautan aslinya masih bisa dipakai di sekolah B.
        $this->get($tautan)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->adminB, 'user');
    }

    public function test_masuk_butuh_alasan_dan_admin_sekolah_itu(): void
    {
        $url = self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/masuk';

        $this->sebagaiPengelola()->post($url, ['user_id' => $this->adminB->id, 'alasan' => ''])->assertSessionHasErrors('alasan');
        $this->sebagaiPengelola()->post($url, ['user_id' => $this->admin->id, 'alasan' => 'Bantu atur nilai'])
            ->assertSessionHasErrors(['user_id' => 'Akun admin itu bukan milik sekolah ini.']);

        $this->sekolahB->update(['aktif' => false]);
        $this->sebagaiPengelola()->post($url, ['user_id' => $this->adminB->id, 'alasan' => 'Bantu atur nilai'])->assertSessionHasErrors('alasan');

        $this->assertSame(0, LogPengelola::where('aksi', LogPengelola::MASUK_ADMIN)->count());
    }

    public function test_logout_biasa_juga_mencatat_selesai(): void
    {
        $tautan = $this->mintaTautanMasuk();
        $this->keluarSemua();
        $this->get($tautan);

        $this->post(self::HOST_B.'/logout')->assertRedirect();
        $this->assertNotNull(LogPengelola::where('aksi', LogPengelola::MASUK_ADMIN)->value('selesai_at'));
    }

    public function test_admin_biasa_tidak_melihat_spanduk_dan_tidak_bisa_memalsukan_selesai(): void
    {
        $this->actingAs($this->adminB, 'user')->get(self::HOST_B.'/dashboard')->assertOk()->assertDontSee('Pengelola siakad sedang membantu');

        $this->post(self::HOST_B.'/masuk-pengelola/selesai');
        $this->assertSame(0, LogPengelola::whereNotNull('selesai_at')->count());
    }

    public function test_halaman_log_berisi_semua_tindakan(): void
    {
        $this->mintaTautanMasuk(alasan: 'Tiket bantuan nomor 12');

        $this->sebagaiPengelola()->get(self::PENGELOLA.'/pengelola/log')->assertOk()
            ->assertSee('Masuk sebagai admin sekolah')
            ->assertSee('Tiket bantuan nomor 12')
            ->assertSee('SMP Negeri 1 Contoh')
            ->assertSee('Tautan tidak dipakai');
    }

    // Alamat sekolah

    public function test_url_sekolah(): void
    {
        // Skema dan port mengikuti alamat yang sedang dibuka.
        $this->app->instance('request', \Illuminate\Http\Request::create(self::PENGELOLA.'/pengelola'));
        $this->assertSame('http://smpn1.siakad.test/masuk', $this->sekolahB->url('masuk'));

        $this->sekolahB->domain = 'siakad.smpn1contoh.sch.id';
        $this->assertSame('http://siakad.smpn1contoh.sch.id/', $this->sekolahB->url());

        config(['siakad.domain' => null]);
        $this->sekolahB->domain = null;
        $this->assertNull($this->sekolahB->host());
        $this->assertSame(url('/dashboard'), $this->sekolahB->url('/dashboard'));

        config(['siakad.domain' => self::DOMAIN]);
        $this->app->instance('request', \Illuminate\Http\Request::create('https://admin.siakad.test:8443/pengelola'));
        $this->assertSame('https://smpn1.siakad.test:8443/', $this->sekolahB->url());
    }

    // Perintah artisan

    public function test_perintah_pengelola_baru(): void
    {
        $this->artisan('siakad:pengelola', ['--nama' => 'Pengelola Dua', '--email' => 'dua@siakad.test'])
            ->expectsOutputToContain('Akun pengelola dibuat.')
            ->assertSuccessful();

        $akun = Pengelola::where('email', 'dua@siakad.test')->firstOrFail();
        $this->assertSame('Pengelola Dua', $akun->nama);

        $this->artisan('siakad:pengelola', ['--nama' => 'Lagi', '--email' => 'dua@siakad.test'])->assertFailed();
        $this->artisan('siakad:pengelola', ['--email' => 'tidak-ada@siakad.test', '--password-baru' => true])->assertFailed();

        $hashLama = $akun->password;
        $this->artisan('siakad:pengelola', ['--email' => 'dua@siakad.test', '--password-baru' => true])
            ->expectsOutputToContain('Password baru dibuat.')
            ->assertSuccessful();
        $this->assertNotSame($hashLama, $akun->refresh()->password);
    }
}
