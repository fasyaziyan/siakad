<?php

namespace Tests\Concerns;

use App\Models\Guru;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\Penilaian;
use App\Support\SekolahAktif;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh kecil yang dipakai semua feature test: satu sekolah (sekolah
 * aktif selama tes, dan sekolah yang dibuka request ke localhost), satu admin, dua guru
 * (salah satunya wali kelas), satu kelas dengan dua mapel, dua siswa,
 * nilai, rapot, kriteria penilaian 75 dan satu jadwal aktif.
 *
 * Semua akun memakai password "password".
 */
trait SeedsSiakadData
{
    protected const PASSWORD = 'password';

    protected const KURIKULUM = 'KRK-000001';
    protected const TINGKAT = 'TKT-000001';
    protected const KELAS = 'KLS-000001';
    protected const MAPEL_MTK = 'MPL-000001';
    protected const MAPEL_BINDO = 'MPL-000002';
    // Id katalog mata pelajaran (tabel mata_pelajaran).
    protected int $mpMtk;
    protected int $mpBindo;
    // ID internal siswa dan guru (kunci di URL dan tabel lain), sengaja
    // berbeda dari NISN dan NIP-nya supaya kode yang tertukar ketahuan.
    protected const GURU_WALI = '01JGURU0000000000000WALI01';
    protected const GURU_MAPEL = '01JGURU000000000000MAPEL01';
    protected const SISWA_1 = '01JSISWA000000000000BUDI01';
    protected const SISWA_2 = '01JSISWA000000000000SITI01';
    protected const NIP_WALI = '198701012010011001';
    protected const NIP_GURU = '198902022012012002';
    protected const NISN_1 = '0012345678';
    protected const NISN_2 = '0012345679';

    protected Sekolah $sekolah;
    protected User $admin;
    protected Guru $wali;
    protected Guru $guru;
    protected Siswa $siswa;

    protected function seedSiakadData(): void
    {
        $now = now();
        $password = Hash::make(self::PASSWORD);

        $this->sekolah = Sekolah::create([
            'slug' => 'mtsalfajar',
            'nama' => 'MTs Al Fajar Kandat',
            'jenjang' => 'smp',
            'naungan' => 'kemenag',
            'instansi_induk' => 'KEMENTRIAN AGAMA',
            'yayasan' => 'YAYASAN PENDIDIKAN ISLAM AL FAJAR',
            'alamat' => 'Raya No. 252 B Kandat Kediri',
            'telepon' => '(0354) 411318',
            'kepala_sekolah' => 'INDAH INDIASTUTIK, S.Si',
            'aktif' => true,
        ]);
        // Model yang dibuat di tes otomatis milik sekolah ini; insert lewat
        // DB::table mengisi sekolah_id sendiri ($this->sekolahId()).
        SekolahAktif::set($this->sekolah);

        // id tetap 1 (dipakai URL /admin/edit/1), juga di MySQL yang tidak mengulang auto-increment.
        $this->admin = User::forceCreate([
            'id' => 1,
            'name' => 'Admin Sekolah',
            'email' => 'admin@siakad.test',
            'password' => $password,
        ]);

        DB::table('kurikulum')->insert([
            'id_kuri' => self::KURIKULUM,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tingkat')->insert([
            'id_tingkat' => self::TINGKAT,
            'nama_tingkat' => 'VII',
            'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->wali = $this->createGuru([
            'id_guru' => self::GURU_WALI,
            'nip' => self::NIP_WALI,
            'nama_guru' => 'Wali Kelas',
            'email' => 'wali@siakad.test',
            'password' => $password,
        ]);

        $this->guru = $this->createGuru([
            'id_guru' => self::GURU_MAPEL,
            'nip' => self::NIP_GURU,
            'nama_guru' => 'Guru Mapel',
            'email' => 'guru@siakad.test',
            'password' => $password,
        ]);

        DB::table('kelas')->insert([
            'id_kelas' => self::KELAS,
            'nama_kelas' => 'A',
            'id_tingkat' => self::TINGKAT,
            'id_kuri' => self::KURIKULUM,
            'id_wali' => self::GURU_WALI,
            'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $katalog = ['sekolah_id' => $this->sekolah->id, 'kelompok' => 'umum', 'aktif' => true, 'created_at' => $now, 'updated_at' => $now];
        $this->mpMtk = DB::table('mata_pelajaran')->insertGetId($katalog + ['kode' => 'MTK', 'nama' => 'Matematika', 'urutan' => 100]);
        $this->mpBindo = DB::table('mata_pelajaran')->insertGetId($katalog + ['kode' => 'BIND', 'nama' => 'Bahasa Indonesia', 'urutan' => 90]);

        DB::table('mapel')->insert([
            [
                'id_mapel' => self::MAPEL_MTK,
                'id_mata_pelajaran' => $this->mpMtk,
                'nama_mapel' => 'Matematika',
                'id_guru' => self::GURU_WALI,
                'id_kelas' => self::KELAS,
                'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id_mapel' => self::MAPEL_BINDO,
                'id_mata_pelajaran' => $this->mpBindo,
                'nama_mapel' => 'Bahasa Indonesia',
                'id_guru' => self::GURU_MAPEL,
                'id_kelas' => self::KELAS,
                'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->siswa = $this->createSiswa(self::SISWA_1, self::NISN_1, 'Budi Santoso', 'budi@siakad.test', $password);
        $this->createSiswa(self::SISWA_2, self::NISN_2, 'Siti Aminah', 'siti@siakad.test', $password);

        // Kriteria bawaan sekolah 75 (dulu satu KKM untuk semua mapel).
        Penilaian::simpan($this->sekolah, ['kriteria' => 75]);

        // Rapor kelas contoh sudah diterbitkan, jadi siswa bisa membukanya.
        DB::table('penerbitan_rapor')->insert([
            'sekolah_id' => $this->sekolah->id, 'id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM,
            'tanggal' => '2026-12-19', 'oleh' => 'Admin', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $nilai = [
            self::SISWA_1 => [self::MAPEL_MTK => 80, self::MAPEL_BINDO => 70],
            self::SISWA_2 => [self::MAPEL_MTK => 90, self::MAPEL_BINDO => 85],
        ];
        foreach ($nilai as $nisn => $perMapel) {
            foreach ($perMapel as $idMapel => $angka) {
                DB::table('detnilai')->insert([
                    'id_siswa' => $nisn,
                    'id_kelas' => self::KELAS,
                    'id_kuri' => self::KURIKULUM,
                    'id_mapel' => $idMapel,
                    'nilai' => $angka,
                    'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('rapot')->insert([
                'id_siswa' => $nisn,
                'id_kuri' => self::KURIKULUM,
                'id_kelas' => self::KELAS,
                'keterangan' => 'Pertahankan prestasimu.',
                'sakit' => 1,
                'izin' => 0,
                'alpa' => 0,
                'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('jadwal')->insert([
            'judul' => 'Pengisian Nilai Semester Ganjil',
            'keterangan' => 'Guru mengisi nilai',
            'tanggal_mulai' => $now->copy()->subDay(),
            'tanggal_selesai' => $now->copy()->addWeek(),
            'status' => 'Active',
            'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** Tutup jadwal input nilai, syarat sebelum tutup semester. */
    protected function tutupInputNilai(): void
    {
        DB::table('jadwal')->where('sekolah_id', $this->sekolah->id)->update(['status' => 'Disabled']);
    }

    /** Tambah mata pelajaran ke katalog sekolah pertama; mengembalikan id-nya. */
    protected function mataPelajaranBaru(string $nama, string $kode, int $urutan = 500): int
    {
        return DB::table('mata_pelajaran')->insertGetId([
            'sekolah_id' => $this->sekolah->id, 'kode' => $kode, 'nama' => $nama, 'kelompok' => 'umum',
            'urutan' => $urutan, 'aktif' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function createGuru(array $attributes): Guru
    {
        Guru::factory()->create($attributes);

        return Guru::findOrFail($attributes['id_guru']);
    }

    private function createSiswa(string $id, string $nisn, string $nama, string $email, string $password): Siswa
    {
        $now = now();

        DB::table('siswa')->insert([
            'id_siswa' => $id,
            'nisn' => $nisn,
            'nama' => $nama,
            'jenis_kelamin' => 'Laki-laki',
            'tempat_lahir' => 'Kediri',
            'tanggal_lahir' => '2013-05-01',
            'nama_ayah' => 'Ayah '.$nama,
            'nama_ibu' => 'Ibu '.$nama,
            'alamat' => 'Jl. Merdeka No. 1',
            'telepon' => '081234567890',
            'agama' => 'Islam',
            'id_kelas' => self::KELAS,
            'email' => $email,
            'password' => $password,
            'foto' => 'default.png',
            'sekolah_id' => $this->sekolah->id,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Siswa::findOrFail($id);
    }

    /** sekolah_id untuk insert lewat DB::table di tes. */
    protected function sekolahId(): int
    {
        return $this->sekolah->id;
    }

    /** Header yang dikirim DataTables (jQuery ajax) supaya $request->ajax() bernilai true. */
    protected function ajaxHeaders(): array
    {
        return ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
    }
}
