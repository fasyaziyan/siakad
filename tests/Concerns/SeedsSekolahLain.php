<?php

namespace Tests\Concerns;

use App\Models\Sekolah;
use App\Support\Penilaian;
use App\Support\SekolahAktif;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Sekolah kedua (SMP Negeri 1 Contoh, subdomain smpn1) dengan data lengkap
 * sendiri: admin, wali kelas, kelas, mapel, siswa, nilai, rapot, kriteria penilaian, jadwal
 * aktif dan riwayat. Dipakai untuk membuktikan data antar sekolah tidak bocor.
 *
 * Sekolah pertama dibuka di mtsalfajar.siakad.test, sekolah ini di
 * smpn1.siakad.test. Email wali kelasnya sama dengan wali kelas sekolah
 * pertama (wali@siakad.test): email unik per sekolah.
 */
trait SeedsSekolahLain
{
    protected const DOMAIN = 'siakad.test';
    protected const HOST_A = 'http://mtsalfajar.siakad.test';
    protected const HOST_B = 'http://smpn1.siakad.test';

    protected const B_KURIKULUM = 'KRK-000101';
    protected const B_TINGKAT = 'TKT-000101';
    protected const B_KELAS = 'KLS-000101';
    protected const B_MAPEL = 'MPL-000101';
    protected const B_GURU = '01JGURU00000000000LAIN0001';
    protected const B_SISWA = '01JSISWA0000000000LAIN0001';
    // NISN dan NIP sekolah B sama dengan siswa dan wali kelas sekolah A:
    // keduanya unik per sekolah, bukan di seluruh aplikasi.
    protected const B_NISN = '0012345678';
    protected const B_NIP = '198701012010011001';
    protected const B_NAMA_SISWA = 'Siswa Sekolah Lain';
    protected const B_NAMA_GURU = 'Guru Sekolah Lain';

    protected Sekolah $sekolahB;
    protected User $adminB;
    protected int $jadwalB;
    protected int $bMataPelajaran;

    protected int $bEkskul;

    protected int $bKokurikuler;

    protected int $bPengumuman;

    protected int $bOrangTua;

    protected int $bTagihan;

    protected int $bJenisTagihan;

    protected int $bTagihanSiswa;

    protected int $bPembayaran;

    protected int $bTabungan;

    protected int $bNotifikasi;

    protected function seedSekolahLain(): void
    {
        config(['siakad.domain' => self::DOMAIN]);

        $this->sekolahB = Sekolah::create([
            'slug' => 'smpn1',
            'nama' => 'SMP Negeri 1 Contoh',
            'jenjang' => 'smp',
            'naungan' => 'kemendikdasmen',
            'instansi_induk' => 'PEMERINTAH KABUPATEN CONTOH',
            'alamat' => 'Jl. Pendidikan No. 1',
            'kepala_sekolah' => 'Kepala Sekolah Lain, M.Pd',
            'nip_kepala_sekolah' => '196501011990011001',
            'aktif' => true,
        ]);

        $now = now();
        $b = ['sekolah_id' => $this->sekolahB->id, 'created_at' => $now, 'updated_at' => $now];
        $password = Hash::make(self::PASSWORD);

        SekolahAktif::pakai($this->sekolahB, function () use ($password) {
            $this->adminB = User::forceCreate([
                'id' => 2, 'name' => 'Admin Sekolah Lain', 'email' => 'admin-b@siakad.test', 'password' => $password,
            ]);
        });

        DB::table('kurikulum')->insert($b + ['id_kuri' => self::B_KURIKULUM, 'tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil']);
        DB::table('tingkat')->insert($b + ['id_tingkat' => self::B_TINGKAT, 'nama_tingkat' => 'IX']);
        DB::table('guru')->insert($b + [
            'id_guru' => self::B_GURU, 'nip' => self::B_NIP, 'nama_guru' => self::B_NAMA_GURU, 'jenis_kelamin' => 'Perempuan', 'tempat_lahir' => 'Contoh',
            'tanggal_lahir' => '1970-01-01', 'alamat' => 'Contoh', 'telepon' => '081200000000', 'agama' => 'Islam',
            'pendidikan' => 'S1', 'email' => 'wali@siakad.test', 'password' => $password,
        ]);
        DB::table('kelas')->insert($b + [
            'id_kelas' => self::B_KELAS, 'nama_kelas' => 'Lain', 'id_tingkat' => self::B_TINGKAT,
            'id_kuri' => self::B_KURIKULUM, 'id_wali' => self::B_GURU,
        ]);
        $this->bMataPelajaran = DB::table('mata_pelajaran')->insertGetId($b + [
            'kode' => 'FIS', 'nama' => 'Fisika Sekolah Lain', 'kelompok' => 'umum', 'urutan' => 10, 'aktif' => true,
        ]);
        DB::table('mapel')->insert($b + [
            'id_mapel' => self::B_MAPEL, 'id_mata_pelajaran' => $this->bMataPelajaran, 'nama_mapel' => 'Fisika Sekolah Lain', 'id_guru' => self::B_GURU, 'id_kelas' => self::B_KELAS,
        ]);
        DB::table('siswa')->insert($b + [
            'id_siswa' => self::B_SISWA, 'nisn' => self::B_NISN, 'nama' => self::B_NAMA_SISWA, 'jenis_kelamin' => 'Laki-laki', 'tempat_lahir' => 'Contoh',
            'tanggal_lahir' => '2011-01-01', 'nama_ayah' => 'Ayah Lain', 'nama_ibu' => 'Ibu Lain', 'alamat' => 'Contoh',
            'telepon' => '081200000001', 'agama' => 'Islam', 'id_kelas' => self::B_KELAS, 'email' => 'siswa-b@siakad.test',
            'password' => $password, 'foto' => 'default.png',
        ]);
        DB::table('detnilai')->insert($b + [
            'id_siswa' => self::B_SISWA, 'id_kelas' => self::B_KELAS, 'id_kuri' => self::B_KURIKULUM, 'id_mapel' => self::B_MAPEL, 'nilai' => 66,
        ]);
        DB::table('rapot')->insert($b + [
            'id_siswa' => self::B_SISWA, 'id_kelas' => self::B_KELAS, 'id_kuri' => self::B_KURIKULUM, 'keterangan' => 'Catatan sekolah lain',
        ]);
        DB::table('riwayat_kelas')->insert($b + [
            'id_siswa' => self::B_SISWA, 'id_kuri' => self::B_KURIKULUM, 'id_kelas' => self::B_KELAS, 'status' => 'aktif', 'sumber' => 'input',
        ]);
        Penilaian::simpan($this->sekolahB, ['kriteria' => 60]);
        $this->bEkskul = DB::table('ekstrakurikuler')->insertGetId($b + ['nama' => 'Pramuka Sekolah Lain', 'id_pembina' => self::B_GURU, 'wajib' => true, 'aktif' => true]);
        DB::table('anggota_ekskul')->insert($b + [
            'id_ekskul' => $this->bEkskul, 'id_siswa' => self::B_SISWA, 'id_kuri' => self::B_KURIKULUM, 'predikat' => 'B', 'keterangan' => 'Ekskul sekolah lain',
        ]);
        $this->bKokurikuler = DB::table('kokurikuler')->insertGetId($b + [
            'id_kuri' => self::B_KURIKULUM, 'nama' => 'Kokurikuler Sekolah Lain', 'id_koordinator' => self::B_GURU, 'dimensi' => json_encode(['kolaborasi']),
        ]);
        DB::table('kokurikuler_kelas')->insert(['id_kokurikuler' => $this->bKokurikuler, 'id_kelas' => self::B_KELAS]);
        DB::table('nilai_kokurikuler')->insert($b + [
            'id_kokurikuler' => $this->bKokurikuler, 'id_siswa' => self::B_SISWA, 'id_kuri' => self::B_KURIKULUM, 'capaian' => json_encode(['kolaborasi' => 'BSH']),
        ]);
        DB::table('penerbitan_rapor')->insert($b + ['id_kelas' => self::B_KELAS, 'id_kuri' => self::B_KURIKULUM, 'tanggal' => '2026-12-01', 'oleh' => 'Admin Sekolah Lain']);
        $this->bPengumuman = DB::table('pengumuman')->insertGetId($b + ['judul' => 'Pengumuman Sekolah Lain', 'isi' => 'Isi Pengumuman Sekolah Lain', 'tampil_mulai' => '2026-01-01', 'tanggal_kegiatan' => '2099-01-01']);
        $this->bOrangTua = DB::table('orang_tua')->insertGetId($b + ['nama' => 'Ortu Sekolah Lain', 'telepon' => '081299999999', 'password' => $password, 'harus_ganti_password' => false, 'aktif' => true]);
        DB::table('orang_tua_siswa')->insert(['id_orang_tua' => $this->bOrangTua, 'id_siswa' => self::B_SISWA, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('presensi')->insert($b + ['id_siswa' => self::B_SISWA, 'id_kelas' => self::B_KELAS, 'id_kuri' => self::B_KURIKULUM, 'tanggal' => '2026-12-01', 'status' => 'S', 'keterangan' => 'Presensi Sekolah Lain', 'oleh' => 'Admin Sekolah Lain']);
        DB::table('log_akses')->insert([
            'sekolah_id' => $this->sekolahB->id, 'peran' => 'user', 'pelaku_id' => '2', 'pelaku_nama' => 'Admin Sekolah Lain',
            'aksi' => 'lihat_siswa', 'subjek_tipe' => 'siswa', 'subjek_id' => self::B_SISWA, 'ip' => '127.0.0.1', 'created_at' => $now,
        ]);
        $this->bJenisTagihan = DB::table('jenis_tagihan')->insertGetId($b + ['nama' => 'SPP Sekolah Lain', 'periode' => 'bulanan', 'nominal' => 99000, 'aktif' => true]);
        $this->bTagihanSiswa = DB::table('tagihan_siswa')->insertGetId($b + [
            'id_siswa' => self::B_SISWA, 'jenis_tagihan_id' => $this->bJenisTagihan, 'id_kelas' => self::B_KELAS,
            'nama' => 'SPP Sekolah Lain Januari 2027', 'bulan' => '2027-01-01', 'nominal' => 99000, 'dibayar' => 50000, 'jatuh_tempo' => '2027-01-10',
        ]);
        $this->bPembayaran = DB::table('pembayaran_siswa')->insertGetId($b + [
            'nomor' => 'KW-2027-00001', 'id_siswa' => self::B_SISWA, 'tanggal' => '2027-01-05', 'cara' => 'tunai', 'total' => 50000, 'oleh' => 'Admin Sekolah Lain',
        ]);
        $this->bTabungan = DB::table('tabungan_siswa')->insertGetId($b + [
            'nomor' => 'TB-2027-00077', 'id_siswa' => self::B_SISWA, 'tanggal' => '2027-01-05', 'jenis' => 'setor', 'jumlah' => 12000, 'oleh' => 'Admin Sekolah Lain',
        ]);
        $this->bNotifikasi = DB::table('notifikasi')->insertGetId($b + [
            'id_orang_tua' => $this->bOrangTua, 'id_siswa' => self::B_SISWA, 'jenis' => 'rapor', 'kunci' => 'rapor:sekolah-lain',
            'judul' => 'Rapor Sekolah Lain sudah terbit', 'isi' => 'Notifikasi Sekolah Lain', 'tautan' => '/ortu', 'tampil_pada' => $now->copy()->subHour(),
        ]);
        DB::table('push_ortu')->insert($b + [
            'id_orang_tua' => $this->bOrangTua, 'endpoint' => 'https://push.example.com/sekolah-lain', 'endpoint_hash' => hash('sha256', 'https://push.example.com/sekolah-lain'),
            'p256dh' => 'kunci-sekolah-lain', 'auth' => 'auth-sekolah-lain',
        ]);
        DB::table('pembayaran_rincian')->insert($b + ['pembayaran_id' => $this->bPembayaran, 'tagihan_siswa_id' => $this->bTagihanSiswa, 'jumlah' => 50000]);
        $this->bTagihan = DB::table('tagihan')->insertGetId([
            'nomor' => 'INV-2026-9999', 'sekolah_id' => $this->sekolahB->id, 'nama_sekolah' => 'SMP Negeri 1 Contoh',
            'keterangan' => 'Tagihan Sekolah Lain', 'nominal' => 999000, 'status' => 'belum', 'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->jadwalB = DB::table('jadwal')->insertGetId($b + [
            'judul' => 'Jadwal Sekolah Lain', 'tanggal_mulai' => $now->copy()->subDay(), 'tanggal_selesai' => $now->copy()->addWeek(), 'status' => 'Active',
        ]);
    }

    /**
     * Semua baris milik sekolah B di semua tabel, untuk membuktikan request
     * dari sekolah A tidak mengubah apa pun di sekolah B.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function dataSekolahB(): array
    {
        $tabel = ['users', 'guru', 'siswa', 'kurikulum', 'tingkat', 'kelas', 'mapel', 'rapot', 'detnilai', 'jadwal', 'riwayat_kelas', 'log_kunci_rapot', 'ekstrakurikuler', 'anggota_ekskul', 'kokurikuler', 'nilai_kokurikuler', 'penerbitan_rapor', 'presensi', 'pengumuman', 'orang_tua', 'log_akses', 'tagihan'];

        return collect($tabel)->mapWithKeys(fn ($t) => [
            $t => DB::table($t)->where('sekolah_id', $this->sekolahB->id)->get()->map(fn ($r) => (array) $r)->sortBy(fn ($r) => json_encode($r))->values()->all(),
        ])->all();
    }
}
