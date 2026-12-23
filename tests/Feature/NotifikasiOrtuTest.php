<?php

namespace Tests\Feature;

use App\Mail\KonfirmasiEmailOrtuMail;
use App\Mail\NotifikasiOrtuMail;
use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\PenerbitanRapor;
use App\Models\Pengumuman;
use App\Services\NotifikasiOrtu;
use App\Support\ModulSekolah;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Notifikasi orang tua (modul notifikasi): kotak notifikasi, email, rapor terbit. */
class NotifikasiOrtuTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Data uji sudah menerbitkan rapor kelas ini; mulai dari belum terbit.
        PenerbitanRapor::query()->delete();
    }

    private function nyalakan(array $modul = ['ortu' => true, 'notifikasi' => true]): void
    {
        ModulSekolah::simpan($this->sekolah, $modul);
    }

    private function ortu(string $telepon = '081234567890', array $anak = [self::SISWA_1], array $isi = []): OrangTua
    {
        $akun = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => $telepon, 'password' => Hash::make(self::PASSWORD), 'aktif' => true]);
        $akun->harus_ganti_password = false;
        $akun->forceFill($isi)->save();
        $akun->anak()->sync($anak);

        return $akun;
    }

    private function terbitkan(): void
    {
        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/terbitkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-20'])
            ->assertRedirect();
    }

    public function test_rapor_terbit_membuat_notifikasi_setelah_jeda(): void
    {
        $this->nyalakan();
        $ibu = $this->ortu();
        $ayahSiti = $this->ortu('081234567891', [self::SISWA_2]);

        $this->terbitkan();

        $this->assertSame(1, $ibu->kotakNotifikasi()->count());
        $this->assertSame(1, $ayahSiti->kotakNotifikasi()->count());
        $n = $ibu->kotakNotifikasi()->first();
        $this->assertSame('rapor', $n->jenis);
        $this->assertStringContainsString('Budi', $n->judul);
        $this->assertNull($n->email_status);
        $this->assertTrue($n->tampil_pada->isFuture());

        // Belum tampil selama jeda.
        $this->actingAs($ibu, 'ortu')->get('/ortu/notifikasi')->assertOk()->assertSee('Belum ada notifikasi');

        // Terbitkan ulang (ganti tanggal) tidak membuat notifikasi baru.
        $this->terbitkan();
        $this->assertSame(1, $ibu->kotakNotifikasi()->count());

        $this->travel(20)->minutes();
        auth()->guard('user')->logout();
        $this->actingAs($ibu, 'ortu')->get('/ortu/notifikasi')->assertOk()->assertSee($n->judul)->assertSee('Baru');
        $this->get('/ortu')->assertSee('1 belum dibaca', false);

        $this->get('/ortu/notifikasi/'.$n->id.'/buka')->assertRedirect('/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM);
        $this->assertNotNull($n->fresh()->dibaca_pada);
    }

    public function test_pembatalan_rapor_menarik_notifikasi_yang_belum_tampil(): void
    {
        $this->nyalakan();
        $ibu = $this->ortu();

        $this->terbitkan();
        $this->assertSame(1, $ibu->kotakNotifikasi()->count());

        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/batalkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM]);
        $this->assertSame(0, $ibu->kotakNotifikasi()->count());

        // Yang sudah tampil tidak ditarik.
        $this->terbitkan();
        $this->travel(20)->minutes();
        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/batalkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM]);
        $this->assertSame(1, $ibu->kotakNotifikasi()->count());
    }

    public function test_tidak_ada_notifikasi_tanpa_modul_atau_kalau_dimatikan_orang_tua(): void
    {
        $this->nyalakan(['ortu' => true, 'notifikasi' => false]);
        $ibu = $this->ortu();
        $this->terbitkan();
        $this->assertSame(0, Notifikasi::count());
        $this->actingAs($ibu, 'ortu')->get('/ortu/notifikasi')->assertNotFound();

        // Modul notifikasi tanpa modul ortu: tidak berlaku.
        $this->nyalakan(['ortu' => false, 'notifikasi' => true]);
        $this->assertFalse(app(NotifikasiOrtu::class)->aktif($this->sekolah));

        $this->nyalakan();
        $ibu->forceFill(['notifikasi' => ['jenis' => ['rapor' => false]]])->save();
        $nonaktif = $this->ortu('081234567891', [self::SISWA_1]);
        $nonaktif->update(['aktif' => false]);
        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/batalkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM]);
        $this->terbitkan();
        $this->assertSame(0, Notifikasi::count());
    }

    public function test_orang_tua_hanya_membuka_notifikasinya_sendiri(): void
    {
        $this->nyalakan();
        $ibu = $this->ortu();
        $lain = $this->ortu('081234567891', [self::SISWA_2]);
        $this->terbitkan();
        $this->travel(20)->minutes();

        $punyaLain = $lain->kotakNotifikasi()->first();
        $this->actingAs($ibu, 'ortu')->get('/ortu/notifikasi/'.$punyaLain->id.'/buka')->assertNotFound();
        $this->get('/ortu/notifikasi')->assertDontSee('Siti');

        $this->post('/ortu/notifikasi/baca-semua')->assertRedirect('/ortu/notifikasi');
        $this->assertSame(0, app(NotifikasiOrtu::class)->belumDibaca($ibu));
        $this->assertNull($punyaLain->fresh()->dibaca_pada);
    }

    public function test_email_harus_dikonfirmasi_sebelum_dipakai(): void
    {
        Mail::fake();
        $this->nyalakan();
        $ibu = $this->ortu();

        // Server tanpa email: isian email ditolak.
        $this->actingAs($ibu, 'ortu')->get('/ortu/notifikasi')->assertSee('Sekolah belum menyediakan notifikasi lewat HP atau email');
        $this->post('/ortu/notifikasi/pengaturan', ['jenis' => ['rapor' => 1], 'email' => 'ibu@example.com'])->assertSessionHasErrors('email');

        config(['siakad.notifikasi.email' => true]);
        $this->post('/ortu/notifikasi/pengaturan', ['jenis' => ['rapor' => 1], 'pakai_email' => 1, 'email' => ' Ibu@Example.com '])
            ->assertRedirect('/ortu/notifikasi');
        $ibu->refresh();
        $this->assertSame('ibu@example.com', $ibu->email);
        $this->assertNull($ibu->email_terkonfirmasi_pada);
        $this->assertFalse($ibu->pakaiEmail());

        $tautan = null;
        Mail::assertSent(KonfirmasiEmailOrtuMail::class, function (KonfirmasiEmailOrtuMail $mail) use (&$tautan) {
            $tautan = $mail->tautanKonfirmasi;

            return $mail->hasTo('ibu@example.com');
        });

        // Tautan yang diubah ditolak, tautan asli diterima tanpa login.
        $this->post('/logout');
        $this->get(str_replace(sha1('ibu@example.com'), sha1('lain@example.com'), $tautan))->assertForbidden();
        $this->get($tautan)->assertRedirect('/');
        $this->assertTrue($ibu->fresh()->pakaiEmail());

        // Ganti email: harus dikonfirmasi lagi.
        $this->actingAs($ibu->fresh(), 'ortu')->post('/ortu/notifikasi/pengaturan', ['jenis' => ['rapor' => 1], 'pakai_email' => 1, 'email' => 'baru@example.com']);
        $this->assertFalse($ibu->fresh()->pakaiEmail());
        $this->get($tautan)->assertNotFound();
    }

    public function test_email_dikirim_oleh_perintah_terjadwal(): void
    {
        Mail::fake();
        config(['siakad.notifikasi.email' => true]);
        $this->nyalakan();
        $ibu = $this->ortu(isi: ['email' => 'ibu@example.com', 'email_terkonfirmasi_pada' => now()]);
        $tanpaEmail = $this->ortu('081234567891', [self::SISWA_2]);

        $this->terbitkan();
        $n = $ibu->kotakNotifikasi()->first();
        $this->assertSame(Notifikasi::MENUNGGU, $n->email_status);
        $this->assertNull($tanpaEmail->kotakNotifikasi()->first()->email_status);
        SekolahAktif::set(null);

        // Belum lewat jeda: belum dikirim.
        $this->artisan('siakad:kirim-notifikasi')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(20)->minutes();
        $this->artisan('siakad:kirim-notifikasi')->assertSuccessful();
        Mail::assertSent(NotifikasiOrtuMail::class, function (NotifikasiOrtuMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('ibu@example.com')
                && str_contains($html, 'Budi')
                && str_contains($html, '/ortu/anak/'.self::SISWA_1.'/rapor/'.self::KURIKULUM);
        });
        Mail::assertSentCount(1);
        $this->assertSame(Notifikasi::TERKIRIM, $n->fresh()->email_status);

        // Tidak dikirim dua kali.
        $this->artisan('siakad:kirim-notifikasi')->assertSuccessful();
        Mail::assertSentCount(1);
    }

    public function test_email_yang_dimatikan_atau_server_tanpa_email_tidak_dikirim(): void
    {
        Mail::fake();
        config(['siakad.notifikasi.email' => true]);
        $this->nyalakan();
        $ibu = $this->ortu(isi: ['email' => 'ibu@example.com', 'email_terkonfirmasi_pada' => now()]);
        $this->terbitkan();
        $this->travel(20)->minutes();

        // Orang tua mematikan email sebelum terkirim: dilewati.
        $ibu->forceFill(['notifikasi' => ['email' => false]])->save();
        SekolahAktif::set(null);
        $this->artisan('siakad:kirim-notifikasi')->assertSuccessful();
        Mail::assertNothingSent();
        $this->assertNull($ibu->kotakNotifikasi()->first()->email_status);

        // Server tanpa SIAKAD_NOTIFIKASI_EMAIL: perintah tidak mengirim apa pun.
        $ibu->kotakNotifikasi()->update(['email_status' => Notifikasi::MENUNGGU]);
        $ibu->forceFill(['notifikasi' => null])->save();
        config(['siakad.notifikasi.email' => false]);
        $this->artisan('siakad:kirim-notifikasi')->assertSuccessful();
        Mail::assertNothingSent();
    }

    public function test_email_gagal_dicoba_ulang_lalu_ditandai_gagal(): void
    {
        config(['siakad.notifikasi.email' => true, 'mail.default' => 'gagal', 'mail.mailers.gagal' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);
        $this->nyalakan();
        $ibu = $this->ortu(isi: ['email' => 'ibu@example.com', 'email_terkonfirmasi_pada' => now()]);
        $this->terbitkan();
        $this->travel(20)->minutes();
        SekolahAktif::set(null);

        $layanan = app(NotifikasiOrtu::class);
        $this->assertSame(1, $layanan->kirimEmail(10)['gagal']);
        $this->assertSame(Notifikasi::MENUNGGU, $ibu->kotakNotifikasi()->first()->email_status);
        $layanan->kirimEmail(10);
        $layanan->kirimEmail(10);
        $this->assertSame(Notifikasi::GAGAL, $ibu->kotakNotifikasi()->first()->email_status);
        $this->assertSame(0, $layanan->kirimEmail(10)['gagal']);
    }

    public function test_halaman_modul_dan_menu(): void
    {
        $this->nyalakan();
        $this->actingAs($this->admin, 'user')->get('/pengaturan-modul')->assertOk()
            ->assertSee('Notifikasi orang tua')->assertSee('Email belum diaktifkan di server ini')->assertSee('Notifikasi HP belum diaktifkan');

        auth()->guard('user')->logout();
        $ibu = $this->ortu();
        $this->actingAs($ibu, 'ortu')->get('/ortu')->assertOk()->assertSee('/ortu/notifikasi', false);
    }

    public function test_notifikasi_lama_dihapus(): void
    {
        $this->nyalakan();
        $ibu = $this->ortu();
        $this->terbitkan();
        $this->travel(200)->days();
        SekolahAktif::set(null);
        $this->artisan('model:prune', ['--model' => [Notifikasi::class]])->assertSuccessful();
        $this->assertSame(0, Notifikasi::count());
    }

    private function tulisPengumuman(array $isi = [])
    {
        return $this->actingAs($this->admin, 'user')->post('/pengumuman', $isi + [
            'judul' => 'Libur semester', 'isi' => "Libur mulai Senin.\nMasuk lagi 4 Januari.", 'sasaran' => ['untuk_ortu'],
            'tampil_mulai' => WaktuSekolah::hariIni()->toDateString(),
        ])->assertRedirect('/pengumuman')->assertSessionHasNoErrors();
    }

    private function ubahPengumuman(array $isi = []): void
    {
        $p = Pengumuman::sole();
        $this->actingAs($this->admin, 'user')->post('/pengumuman/update/'.$p->id, $isi + [
            'judul' => $p->judul, 'isi' => $p->isi, 'sasaran' => ['untuk_ortu'], 'tampil_mulai' => $p->tampil_mulai->toDateString(), 'id_kelas' => $p->id_kelas,
        ])->assertRedirect('/pengumuman')->assertSessionHasNoErrors();
    }

    public function test_pengumuman_untuk_orang_tua_memberi_satu_notifikasi_per_akun(): void
    {
        $this->nyalakan(['ortu' => true, 'notifikasi' => true, 'pengumuman' => true]);
        $ibu = $this->ortu('081234567890', [self::SISWA_1, self::SISWA_2]);
        $menolak = $this->ortu('081234567891', [self::SISWA_2]);
        $menolak->forceFill(['notifikasi' => ['jenis' => ['pengumuman' => false]]])->save();

        $this->tulisPengumuman()->assertSessionHas('success', fn ($p) => str_contains($p, '1 akun orang tua akan diberi tahu.'));

        $n = Notifikasi::sole();
        $this->assertSame($ibu->id, $n->id_orang_tua);
        $this->assertSame('Libur semester', $n->judul);
        $this->assertSame('Libur mulai Senin. Masuk lagi 4 Januari.', $n->isi);
        $this->assertTrue($n->tampil_pada->equalTo(now()->addMinutes(15)));

        // Bisa dibuka setelah jeda.
        $this->travel(20)->minutes();
        auth()->guard('user')->logout();
        $this->actingAs($ibu, 'ortu')->get('/ortu/notifikasi/'.$n->id.'/buka')->assertRedirect($n->tautan);
        $this->get($n->tautan)->assertOk()->assertSee('Libur semester');
    }

    public function test_pengumuman_tanpa_sasaran_orang_tua_atau_tanpa_modul_tidak_mengabarkan(): void
    {
        $this->ortu();
        $this->nyalakan(['ortu' => true, 'notifikasi' => true, 'pengumuman' => true]);
        $this->tulisPengumuman(['sasaran' => ['untuk_guru', 'untuk_siswa']]);
        $this->tulisPengumuman(['tampil_mulai' => '2020-01-01', 'tampil_sampai' => '2020-01-05']);
        $this->nyalakan(['ortu' => true, 'notifikasi' => false, 'pengumuman' => true]);
        $this->tulisPengumuman();
        $this->assertSame(0, Notifikasi::count());
    }

    public function test_pengumuman_yang_mulai_nanti_dikabarkan_pagi_hari_itu(): void
    {
        $this->nyalakan(['ortu' => true, 'notifikasi' => true, 'pengumuman' => true]);
        $this->ortu();
        $lusa = WaktuSekolah::hariIni()->addDays(2);
        $this->tulisPengumuman(['tampil_mulai' => $lusa->toDateString()]);

        // 07.00 WIB = 00.00 UTC.
        $this->assertSame($lusa->toDateString().' 00:00:00', Notifikasi::sole()->tampil_pada->toDateTimeString());
    }

    public function test_mengubah_dan_menghapus_pengumuman(): void
    {
        $this->nyalakan(['ortu' => true, 'notifikasi' => true, 'pengumuman' => true]);
        $ibu = $this->ortu();
        $this->tulisPengumuman();

        // Belum tampil: isinya ikut diperbarui.
        $this->ubahPengumuman(['judul' => 'Libur akhir semester']);
        $this->assertSame('Libur akhir semester', Notifikasi::sole()->judul);

        // Sudah tampil: perbaikan salah ketik tidak dikirim lagi.
        $this->travel(20)->minutes();
        $this->ubahPengumuman(['judul' => 'Libur semester ganjil']);
        $this->assertSame('Libur akhir semester', Notifikasi::sole()->judul);

        // Kelas berubah: hanya orang tua yang masih dituju.
        $n = ['sekolah_id' => $this->sekolahId(), 'created_at' => now(), 'updated_at' => now()];
        DB::table('kelas')->insert($n + ['id_kelas' => 'KLS-000009', 'nama_kelas' => 'B', 'id_tingkat' => self::TINGKAT, 'id_kuri' => self::KURIKULUM, 'id_wali' => self::GURU_WALI]);
        DB::table('siswa')->where('id_siswa', self::SISWA_2)->update(['id_kelas' => 'KLS-000009']);
        $ayahSiti = $this->ortu('081234567891', [self::SISWA_2]);
        $this->ubahPengumuman(['id_kelas' => 'KLS-000009']);
        $this->assertSame([$ayahSiti->id], Notifikasi::pluck('id_orang_tua')->all());

        $this->ubahPengumuman(['id_kelas' => null]);
        $this->assertEqualsCanonicalizing([$ibu->id, $ayahSiti->id], Notifikasi::pluck('id_orang_tua')->all());

        $this->travel(20)->minutes();
        $this->actingAs($this->admin, 'user')->post('/pengumuman/delete/'.Pengumuman::sole()->id);
        $this->assertSame(0, Notifikasi::count());
    }

    public function test_memperbaiki_pengumuman_lama_tidak_mengabarkan_orang_tua(): void
    {
        $this->nyalakan(['ortu' => true, 'notifikasi' => false, 'pengumuman' => true]);
        $this->ortu();
        $this->tulisPengumuman();
        $this->nyalakan(['notifikasi' => true]);

        $this->ubahPengumuman(['judul' => 'Judul diperbaiki']);

        $this->assertSame(0, Notifikasi::count());
    }
}
