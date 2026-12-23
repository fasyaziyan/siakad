<?php

namespace Tests\Feature;

use App\Models\RiwayatKelas;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Services\RapotService;
use App\Support\Penilaian;
use App\Support\SekolahAktif;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SeedsSekolahLain;
use Tests\TestCase;

/**
 * Identitas sekolah (menggantikan nama MTs yang dulu ditulis di kode),
 * perintah siakad:sekolah-baru dan siakad:sekolah, dan migration yang
 * memindahkan data lama ke sekolah pertama.
 */
class SekolahTest extends TestCase
{
    use SeedsSekolahLain;

    private const MIGRATION = '2026_12_24_000000_create_sekolah_dan_sekolah_id.php';
    private const MIGRATION_ID_INTERNAL = '2026_12_25_000000_id_internal_siswa_guru.php';
    private const MIGRATION_PENGELOLA = '2026_12_26_000000_create_pengelola.php';
    // Membuat index unik dengan sekolah_id, jadi di-rollback lebih dulu.
    private const MIGRATION_KELENGKAPAN = '2026_12_29_000000_kelengkapan_data_siswa_guru.php';
    private const MIGRATION_KRITERIA = '2026_12_30_000000_kriteria_penilaian.php';
    private const MIGRATION_RINCIAN = '2026_12_31_000000_rincian_penilaian.php';

    public function test_satu_sekolah_dibuka_dari_alamat_mana_pun(): void
    {
        // Seperti server sekarang: satu sekolah, tanpa SIAKAD_DOMAIN.
        $this->get('/')->assertOk()->assertSee('MTs Al Fajar Kandat');
        $this->get('http://192.168.1.10/')->assertOk()->assertSee('MTs Al Fajar Kandat');
    }

    public function test_sekolah_bawaan_yang_tidak_ada_404(): void
    {
        config(['siakad.sekolah_bawaan' => 'tidakada']);

        $this->get('/')->assertNotFound();
    }

    public function test_lambang_kemenag_hanya_untuk_madrasah(): void
    {
        $this->sekolah->update(['naungan' => 'kemenag']);
        $this->get('/')->assertSee('images/Logo.png');

        $this->sekolah->update(['naungan' => 'kemendikdasmen']);
        $this->get('/')->assertDontSee('images/Logo.png')->assertSee('images/ikon-192.png');
    }

    public function test_nama_sekolah_di_menu_dan_footer_dari_pengaturan(): void
    {
        $this->sekolah->update(['nama' => 'MTs Contoh Baru']);

        $this->actingAs($this->admin, 'user')->get('/dashboard')
            ->assertOk()->assertSee('MTs Contoh Baru')->assertDontSee('MTs Al Fajar Kandat');
        $this->get('/')->assertSee('MTs Contoh Baru');
    }

    public function test_admin_mengubah_identitas_sekolah(): void
    {
        $this->actingAs($this->admin, 'user')->get('/pengaturan-sekolah')
            ->assertOk()->assertSee('INDAH INDIASTUTIK, S.Si')->assertSee('Kepala Madrasah');

        $this->actingAs($this->admin, 'user')->post('/pengaturan-sekolah', [
            'nama' => 'MTs Al Fajar Kandat',
            'npsn' => '20512345',
            'jenjang' => 'smp',
            'naungan' => 'kemenag',
            'instansi_induk' => 'KEMENTERIAN AGAMA',
            'yayasan' => 'YAYASAN PENDIDIKAN ISLAM AL FAJAR',
            'alamat' => 'Jl. Raya No. 252 B Kandat Kediri',
            'telepon' => '(0354) 411318',
            'kepala_sekolah' => 'Kepala Baru, S.Pd',
            'nip_kepala_sekolah' => '197501012005012001',
        ])->assertRedirect('/pengaturan-sekolah')->assertSessionHasNoErrors();

        $this->sekolah->refresh();
        $this->assertSame('Kepala Baru, S.Pd', $this->sekolah->kepala_sekolah);
        $this->assertSame('20512345', $this->sekolah->npsn);
        // Alamat yang membuka sekolah tidak bisa diubah dari form ini.
        $this->assertSame('mtsalfajar', $this->sekolah->slug);
    }

    public function test_identitas_sekolah_divalidasi(): void
    {
        $this->actingAs($this->admin, 'user')->post('/pengaturan-sekolah', [
            'nama' => '', 'npsn' => '123', 'jenjang' => 'kampus', 'naungan' => 'lain', 'email' => 'bukan-email',
        ])->assertSessionHasErrors(['nama', 'npsn', 'jenjang', 'naungan', 'email']);
    }

    public function test_hanya_admin_yang_membuka_identitas_sekolah(): void
    {
        $this->get('/pengaturan-sekolah')->assertRedirect(route('login'));
        $this->actingAs($this->wali, 'guru')->get('/pengaturan-sekolah')->assertForbidden();
        $this->actingAs($this->siswa, 'siswa')->post('/pengaturan-sekolah', ['nama' => 'X'])->assertForbidden();
        $this->assertSame('MTs Al Fajar Kandat', $this->sekolah->fresh()->nama);
    }

    public function test_kop_dan_kepala_sekolah_di_rapor_dari_pengaturan(): void
    {
        $html = $this->htmlRapor();
        $this->assertStringContainsString('KEMENTRIAN AGAMA', $html);
        $this->assertStringContainsString('YAYASAN PENDIDIKAN ISLAM AL FAJAR', $html);
        $this->assertStringContainsString('MTS AL FAJAR KANDAT', $html);
        $this->assertStringContainsString('Raya No. 252 B Kandat Kediri Telp. (0354) 411318', $html);
        $this->assertStringContainsString('Kepala Madrasah', $html);
        $this->assertStringContainsString('INDAH INDIASTUTIK, S.Si', $html);
        $this->assertStringNotContainsString('NIP.', $html);

        $this->sekolah->update([
            'nama' => 'SMP Contoh', 'naungan' => 'kemendikdasmen', 'instansi_induk' => null, 'yayasan' => null,
            'kepala_sekolah' => 'Kepala Baru, S.Pd', 'nip_kepala_sekolah' => '197501012005012001',
        ]);
        $html = $this->htmlRapor();
        $this->assertStringContainsString('SMP CONTOH', $html);
        $this->assertStringNotContainsString('KEMENTRIAN AGAMA', $html);
        $this->assertStringContainsString('Kepala Sekolah', $html);
        $this->assertStringContainsString('Kepala Baru, S.Pd', $html);
        $this->assertStringContainsString('NIP. 197501012005012001', $html);
    }

    public function test_absen_kelas_memakai_nama_sekolah(): void
    {
        $this->sekolah->update(['nama' => 'MTs Contoh Baru']);
        $html = view('admin_new.absen', [
            'siswa' => Siswa::all(), 'kelas' => \App\Models\Kelas::with('tingkat')->find(self::KELAS), 'bulan' => 'Desember',
        ])->render();

        $this->assertStringContainsString('MTS CONTOH BARU', $html);
    }

    public function test_perintah_sekolah_baru_membuat_sekolah_dan_admin(): void
    {
        config(['siakad.domain' => self::DOMAIN]);

        $this->artisan('siakad:sekolah-baru', [
            '--nama' => 'SD Negeri 2 Contoh', '--slug' => 'sdn2', '--jenjang' => 'sd', '--naungan' => 'kemendikdasmen',
            '--admin-nama' => 'Admin SD', '--admin-email' => 'admin@sdn2.test',
        ])
            ->expectsOutputToContain('Sekolah SD Negeri 2 Contoh dibuat.')
            ->expectsOutputToContain('sdn2.siakad.test')
            ->expectsOutputToContain('SIAKAD_SEKOLAH_BAWAAN')
            ->assertSuccessful();

        $sekolah = Sekolah::where('slug', 'sdn2')->firstOrFail();
        $this->assertSame('SD Negeri 2 Contoh', $sekolah->nama);
        $this->assertTrue($sekolah->aktif);
        $this->assertSame(1, DB::table('users')->where('sekolah_id', $sekolah->id)->count());
        // Password admin acak, tidak disimpan polos.
        $this->assertNotSame('', DB::table('users')->where('sekolah_id', $sekolah->id)->value('password'));

        $this->get('http://sdn2.siakad.test/')->assertOk()->assertSee('SD Negeri 2 Contoh');
    }

    public function test_perintah_sekolah_baru_menolak_slug_yang_salah_atau_sudah_dipakai(): void
    {
        foreach (['mtsalfajar' => 'sudah dipakai', 'Huruf Besar' => 'huruf kecil'] as $slug => $pesan) {
            $this->artisan('siakad:sekolah-baru', [
                '--nama' => 'Sekolah', '--slug' => $slug, '--jenjang' => 'sd', '--naungan' => 'kemendikdasmen',
                '--admin-nama' => 'Admin', '--admin-email' => 'admin@sekolah.test',
            ])->expectsOutputToContain($pesan)->assertFailed();
        }

        $this->assertSame(1, Sekolah::count());
    }

    public function test_perintah_daftar_sekolah(): void
    {
        $this->seedSekolahLain();

        $this->artisan('siakad:sekolah')
            ->expectsTable(['ID', 'Nama', 'Alamat', 'Aktif', 'Guru', 'Siswa aktif'], [
                [$this->sekolah->id, 'MTs Al Fajar Kandat', 'mtsalfajar.siakad.test', 'ya', 2, 2],
                [$this->sekolahB->id, 'SMP Negeri 1 Contoh', 'smpn1.siakad.test', 'ya', 1, 1],
            ])
            ->assertSuccessful();
    }

    public function test_kunci_rapot_dari_artisan_memakai_kriteria_sekolah_masing_masing(): void
    {
        $this->seedSekolahLain();
        DB::table('kurikulum')->insert(['sekolah_id' => $this->sekolahB->id, 'id_kuri' => 'KRK-000102', 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('kelas')->where('id_kelas', self::B_KELAS)->update(['id_kuri' => 'KRK-000102']);
        DB::table('kurikulum')->insert(['sekolah_id' => $this->sekolahId(), 'id_kuri' => 'KRK-000002', 'tahun_ajaran' => '2026/2027', 'semester' => 'Genap', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([self::SISWA_1, self::SISWA_2] as $nisn) {
            RiwayatKelas::catatSekarang(Siswa::findOrFail($nisn));
        }
        DB::table('kelas')->where('id_kelas', self::KELAS)->update(['id_kuri' => 'KRK-000002']);

        // Perintah artisan jalan tanpa sekolah aktif.
        SekolahAktif::set(null);
        $this->artisan('siakad:kunci-rapot', ['--jalankan' => true])->assertSuccessful();

        $this->assertSame(60, (int) DB::table('rapot')->where('id_siswa', self::B_SISWA)->where('id_kuri', self::B_KURIKULUM)->value('kkm'));
        $this->assertSame([75, 75], DB::table('rapot')->where('id_kuri', self::KURIKULUM)->orderBy('id_siswa')->pluck('kkm')->map(fn ($k) => (int) $k)->all());
        // Log kunci ikut sekolah siswanya.
        $this->assertSame($this->sekolahB->id, (int) DB::table('log_kunci_rapot')->where('id_siswa', self::B_SISWA)->value('sekolah_id'));
    }

    public function test_migration_memindahkan_data_lama_ke_sekolah_pertama(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            // MySQL dan MariaDB tidak bisa membatalkan perubahan skema di dalam
            // transaksi tes. Di CI, langkah "Migrasi data lama" membuktikan hal
            // yang sama di database sungguhan (.github/scripts/cek-migrasi-sekolah.php).
            $this->markTestSkipped('Hanya di SQLite.');
        }

        $migration = require database_path('migrations/'.self::MIGRATION);
        $this->izinkanUbahTabelDiTransaksi();

        // Kembali ke skema lama: tanpa tabel sekolah dan kolom sekolah_id
        // (migration pengelola dan ID internal sesudahnya di-rollback dulu).
        $pengelola = require database_path('migrations/'.self::MIGRATION_PENGELOLA);
        $idInternal = require database_path('migrations/'.self::MIGRATION_ID_INTERNAL);
        $this->kunciSamaDenganNisnNip();
        $rincian = require database_path('migrations/'.self::MIGRATION_RINCIAN);
        $rincian->down();
        $kriteria = require database_path('migrations/'.self::MIGRATION_KRITERIA);
        $kriteria->down();
        (require database_path('migrations/'.self::MIGRATION_KELENGKAPAN))->down();
        $pengelola->down();
        $idInternal->down();
        $migration->down();
        $this->assertFalse(Schema::hasTable('sekolah'));
        $this->assertFalse(Schema::hasColumn('siswa', 'sekolah_id'));
        $this->assertTrue(Schema::hasIndex('users', 'users_email_unique'));
        $jumlah = $this->jumlahBaris();

        $migration->up();
        $idInternal->up();
        $pengelola->up();
        $kriteria->up();
        $rincian->up();

        // Satu sekolah dengan identitas yang dulu ditulis di kode.
        $this->assertSame(1, DB::table('sekolah')->count());
        $sekolah = DB::table('sekolah')->first();
        foreach ($migration::SEKOLAH_PERTAMA as $kolom => $nilai) {
            $this->assertSame($nilai, $sekolah->{$kolom});
        }

        // KKM lama jadi kriteria bawaan sekolah itu.
        $this->assertFalse(Schema::hasTable('kkm'));
        $this->assertSame(75, Penilaian::untukId($sekolah->id)->kriteria());

        // Tidak ada baris yang hilang, dan semuanya milik sekolah itu.
        unset($jumlah['kkm']);
        $this->assertSame($jumlah, $this->jumlahBaris());
        foreach (array_diff($migration::TABEL, ['kkm']) as $tabel) {
            $this->assertSame(0, DB::table($tabel)->where('sekolah_id', '!=', $sekolah->id)->orWhereNull('sekolah_id')->count(), $tabel);
        }
        $this->assertTrue(Schema::hasIndex('guru', ['sekolah_id', 'email'], 'unique'));
        $this->assertFalse(Schema::hasIndex('guru', 'guru_email_unique'));

        // Aplikasi tetap jalan seperti biasa dengan sekolah hasil migration.
        $this->post('/postlogin', ['email' => 'admin@siakad.test', 'password' => self::PASSWORD])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('MTs Al Fajar Kandat');
    }

    public function test_migration_di_database_kosong_tidak_membuat_sekolah(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Hanya di SQLite.');
        }

        $migration = require database_path('migrations/'.self::MIGRATION);
        $this->izinkanUbahTabelDiTransaksi();
        $pengelola = require database_path('migrations/'.self::MIGRATION_PENGELOLA);
        $idInternal = require database_path('migrations/'.self::MIGRATION_ID_INTERNAL);
        $this->kunciSamaDenganNisnNip();
        $rincian = require database_path('migrations/'.self::MIGRATION_RINCIAN);
        $rincian->down();
        $kriteria = require database_path('migrations/'.self::MIGRATION_KRITERIA);
        $kriteria->down();
        (require database_path('migrations/'.self::MIGRATION_KELENGKAPAN))->down();
        $pengelola->down();
        $idInternal->down();
        $migration->down();
        foreach (array_reverse($migration::TABEL) as $tabel) {
            DB::table($tabel)->delete();
        }

        $migration->up();
        $idInternal->up();
        $pengelola->up();
        $kriteria->up();
        $rincian->up();

        $this->assertSame(0, DB::table('sekolah')->count());
        $this->assertTrue(Schema::hasColumn('siswa', 'sekolah_id'));
    }

    /**
     * Seperti data sebelum migration ID internal: kunci siswa dan guru sama
     * dengan NISN dan NIP-nya (di data contoh sengaja berbeda).
     */
    private function kunciSamaDenganNisnNip(): void
    {
        DB::table('siswa')->update(['nisn' => DB::raw('id_siswa')]);
        DB::table('guru')->update(['nip' => DB::raw('id_guru')]);
    }

    /**
     * SQLite membuat ulang tabel saat kolom diubah. Di dalam transaksi tes,
     * foreign key tidak bisa dimatikan, jadi pengecekannya ditunda sampai
     * akhir transaksi (yang dibatalkan setelah tes).
     */
    private function izinkanUbahTabelDiTransaksi(): void
    {
        DB::statement('PRAGMA defer_foreign_keys = ON');
    }

    /** @return array<string, int> */
    private function jumlahBaris(): array
    {
        $migration = require database_path('migrations/'.self::MIGRATION);

        return collect($migration::TABEL)->filter(fn ($t) => Schema::hasTable($t))->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    private function htmlRapor(): string
    {
        $siswa = Siswa::findOrFail(self::SISWA_1);
        $rapot = app(RapotService::class)->semester($siswa, self::KURIKULUM);

        return view('rapot.cetak', $rapot->toView() + ['siswa' => $siswa, 'no' => 1])->render();
    }
}
