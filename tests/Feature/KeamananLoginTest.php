<?php

namespace Tests\Feature;

use App\Models\LogPengelola;
use App\Models\Pengelola;
use App\Support\Totp;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Batas percobaan login per alamat IP, verifikasi dua langkah pengelola,
 * dan /pengelola yang ditolak di alamat sekolah.
 */
class KeamananLoginTest extends TestCase
{
    use SeedsSekolahLain;

    private const PENGELOLA = 'http://admin.siakad.test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSekolahLain();
        config(['siakad.host_pengelola' => 'admin.siakad.test']);
    }

    private function kode(string $rahasia = self::RAHASIA_DUA_LANGKAH, int $geser = 0): string
    {
        return Totp::kode($rahasia, Totp::langkah() + $geser);
    }

    // ------------------------------------------------------------ Totp

    public function test_kode_totp_sesuai_rfc_6238(): void
    {
        $rahasia = Totp::base32('12345678901234567890');

        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $rahasia);
        $this->assertSame('12345678901234567890', Totp::dariBase32(strtolower(Totp::tampil($rahasia))));
        $this->assertSame('287082', Totp::kode($rahasia, Totp::langkah(59)));
        $this->assertSame('081804', Totp::kode($rahasia, Totp::langkah(1111111109)));
        $this->assertSame('005924', Totp::kode($rahasia, Totp::langkah(1234567890)));
        $this->assertSame('279037', Totp::kode($rahasia, Totp::langkah(2000000000)));

        // Satu langkah meleset masih diterima, dua tidak; kode yang sudah dipakai ditolak.
        $langkah = Totp::langkah(1234567890);
        $this->assertSame($langkah, Totp::cek($rahasia, '005 924', null, 1234567890));
        $this->assertSame($langkah - 1, Totp::cek($rahasia, Totp::kode($rahasia, $langkah - 1), null, 1234567890));
        $this->assertNull(Totp::cek($rahasia, Totp::kode($rahasia, $langkah - 2), null, 1234567890));
        $this->assertNull(Totp::cek($rahasia, '005924', $langkah, 1234567890));
        $this->assertNull(Totp::cek($rahasia, 'abcdef', null, 1234567890));

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', Totp::rahasiaBaru());
        $this->assertStringStartsWith('otpauth://totp/Siakad%3Apengelola%40siakad.test?secret=', Totp::uri($rahasia, 'pengelola@siakad.test'));
    }

    // ------------------------------------------------------------ Dua langkah

    public function test_login_pengelola_meminta_kode_dan_kode_tidak_bisa_dipakai_dua_kali(): void
    {
        $pengelola = $this->pengelolaBaru();

        // Halaman kode tanpa password lebih dulu kembali ke login.
        $this->get(self::PENGELOLA.'/pengelola/login/kode')->assertRedirect(route('pengelola.login'));

        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'rahasia-pengelola'])
            ->assertRedirect(route('pengelola.login.kode'));
        $this->get(self::PENGELOLA.'/pengelola/login/kode')->assertOk()->assertSee('Kode verifikasi');
        $this->get(self::PENGELOLA.'/pengelola')->assertRedirect(route('pengelola.login'));

        $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => '000000'])
            ->assertSessionHasErrors(['kode' => 'Kode salah atau sudah dipakai. Ketik kode yang sedang tampil di aplikasi.']);
        $this->assertGuest('pengelola');

        $kode = $this->kode();
        $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => $kode])->assertRedirect(route('pengelola.index'));
        $this->assertAuthenticatedAs($pengelola, 'pengelola');
        $this->assertSame(1, LogPengelola::where('aksi', LogPengelola::LOGIN)->count());

        // Kode yang sama tidak bisa dipakai lagi.
        $this->post(self::PENGELOLA.'/pengelola/logout');
        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'rahasia-pengelola']);
        $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => $kode])->assertSessionHasErrors('kode');
        $this->assertGuest('pengelola');
        $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => $this->kode(geser: 1)])->assertRedirect(route('pengelola.index'));
        $this->assertAuthenticatedAs($pengelola, 'pengelola');
    }

    public function test_kode_dibatasi_lima_kali_dan_berlaku_lima_menit(): void
    {
        $this->pengelolaBaru();
        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'rahasia-pengelola']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => '00000'.$i]);
        }
        $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => $this->kode()])->assertSessionHasErrors('kode');
        $this->assertStringStartsWith('Terlalu banyak percobaan.', session('errors')->first('kode'));
        $this->assertGuest('pengelola');

        $this->travel(6)->minutes();
        $this->post(self::PENGELOLA.'/pengelola/login/kode', ['kode' => $this->kode()])
            ->assertRedirect(route('pengelola.login'));
        $this->assertGuest('pengelola');
    }

    public function test_pengelola_tanpa_dua_langkah_wajib_mengaktifkannya_dulu(): void
    {
        $pengelola = Pengelola::create(['nama' => 'Baru', 'email' => 'baru@siakad.test', 'password' => Hash::make('rahasia-pengelola')]);

        // Login dengan password saja, lalu hanya Keamanan Akun yang terbuka.
        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'baru@siakad.test', 'password' => 'rahasia-pengelola'])
            ->assertRedirect(route('pengelola.index'));
        $this->assertAuthenticatedAs($pengelola, 'pengelola');
        foreach (['/pengelola', '/pengelola/log', '/pengelola/sekolah/'.$this->sekolahB->id] as $url) {
            $this->get(self::PENGELOLA.$url)->assertRedirect(route('pengelola.keamanan'));
        }
        $this->post(self::PENGELOLA.'/pengelola/sekolah/'.$this->sekolahB->id.'/ekspor')->assertRedirect(route('pengelola.keamanan'));

        $halaman = $this->get(self::PENGELOLA.'/pengelola/keamanan')->assertOk()->assertSee('Aktifkan verifikasi dua langkah');
        $rahasia = session(\App\Http\Controllers\Pengelola\DuaLangkahController::SESI_BARU);
        $halaman->assertSee(Totp::tampil($rahasia));
        // Kunci yang sama selama belum diaktifkan, walau halaman dibuka lagi.
        $this->get(self::PENGELOLA.'/pengelola/keamanan')->assertSee(Totp::tampil($rahasia));

        $this->post(self::PENGELOLA.'/pengelola/keamanan/dua-langkah', ['kode' => '123456'])->assertSessionHasErrors('kode');
        $this->assertFalse($pengelola->fresh()->pakaiDuaLangkah());

        $this->post(self::PENGELOLA.'/pengelola/keamanan/dua-langkah', ['kode' => $this->kode($rahasia)])
            ->assertRedirect(route('pengelola.index'));
        $pengelola->refresh();
        $this->assertTrue($pengelola->pakaiDuaLangkah());
        $this->assertSame($rahasia, $pengelola->dua_langkah_rahasia);
        $this->assertNotSame($rahasia, \Illuminate\Support\Facades\DB::table('pengelola')->where('id', $pengelola->id)->value('dua_langkah_rahasia'), 'kunci disimpan terenkripsi');
        $this->assertSame(1, LogPengelola::where('aksi', LogPengelola::DUA_LANGKAH)->count());
        $this->get(self::PENGELOLA.'/pengelola')->assertOk();
        $this->get(self::PENGELOLA.'/pengelola/keamanan')->assertOk()->assertSee('Aktif sejak')->assertDontSee($rahasia);

        // Login berikutnya meminta kode.
        $this->post(self::PENGELOLA.'/pengelola/logout');
        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'baru@siakad.test', 'password' => 'rahasia-pengelola'])
            ->assertRedirect(route('pengelola.login.kode'));
    }

    public function test_dua_langkah_direset_dari_server(): void
    {
        $pengelola = $this->pengelolaBaru();

        $this->artisan('siakad:pengelola', ['--email' => 'pengelola@siakad.test', '--reset-dua-langkah' => true])->assertSuccessful();
        $this->assertFalse($pengelola->fresh()->pakaiDuaLangkah());
        $this->artisan('siakad:pengelola', ['--email' => 'tidak-ada@siakad.test', '--reset-dua-langkah' => true])->assertFailed();

        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'rahasia-pengelola']);
        $this->get(self::PENGELOLA.'/pengelola')->assertRedirect(route('pengelola.keamanan'));
    }

    // ------------------------------------------------------------ Alamat pengelola

    public function test_tanpa_host_pengelola_halaman_pengelola_ditolak_di_alamat_sekolah(): void
    {
        config(['siakad.host_pengelola' => null]);
        $this->sekolahB->forceFill(['domain' => 'smpn1contoh.sch.id'])->save();

        $this->get(self::HOST_A.'/pengelola/login')->assertNotFound();
        $this->get('http://belum-terdaftar.siakad.test/pengelola/login')->assertNotFound();
        $this->get('http://smpn1contoh.sch.id/pengelola/login')->assertNotFound();

        // Alamat lain (misalnya IP server) masih bisa.
        $this->get('http://localhost/pengelola/login')->assertOk();

        // Tanpa SIAKAD_DOMAIN (server satu sekolah) tetap seperti dulu.
        config(['siakad.domain' => null]);
        $this->get('http://smpn1contoh.sch.id/pengelola/login')->assertOk();

        config(['siakad.domain' => self::DOMAIN]);
        $this->actingAs($this->pengelolaBaru(), 'pengelola')->get(self::HOST_B.'/pengelola')->assertNotFound();
        $this->get('http://localhost/pengelola')->assertOk();
    }

    // ------------------------------------------------------------ Batas per IP

    public function test_login_sekolah_dibatasi_per_ip_walau_akunnya_berbeda(): void
    {
        config(['siakad.login.batas_ip' => 10]);

        for ($i = 0; $i < 10; $i++) {
            $this->post(self::HOST_A.'/postlogin', ['login' => sprintf('00999%05d', $i), 'password' => 'tebakan'])
                ->assertSessionHas('error', 'Email, NISN atau NIP, atau password salah.');
        }

        // Akun lain dengan password benar pun tertahan dari IP yang sama.
        $this->post(self::HOST_A.'/postlogin', ['email' => 'admin@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/');
        $this->assertStringStartsWith('Terlalu banyak percobaan.', session('error'));
        $this->assertGuest('user');

        // IP lain tidak ikut tertahan.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post(self::HOST_A.'/postlogin', ['email' => 'admin@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard');

        // Batasnya lepas setelah 10 menit.
        auth('user')->logout();
        $this->travel(11)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post(self::HOST_A.'/postlogin', ['email' => 'admin@siakad.test', 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard');
    }

    public function test_batas_per_ip_tidak_lebih_kecil_dari_sepuluh(): void
    {
        config(['siakad.login.batas_ip' => 1]);
        $this->assertSame(10, \App\Http\Controllers\LoginController::maksPerIp());
        config(['siakad.login.batas_ip' => 80]);
        $this->assertSame(80, \App\Http\Controllers\LoginController::maksPerIp());
    }

    public function test_login_pengelola_dibatasi_per_ip(): void
    {
        $this->pengelolaBaru();

        for ($i = 0; $i < 20; $i++) {
            $this->post(self::PENGELOLA.'/pengelola/login', ['email' => "orang{$i}@siakad.test", 'password' => 'tebakan']);
        }

        $this->post(self::PENGELOLA.'/pengelola/login', ['email' => 'pengelola@siakad.test', 'password' => 'rahasia-pengelola'])
            ->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Terlalu banyak percobaan.', session('errors')->first('email'));
    }
}
