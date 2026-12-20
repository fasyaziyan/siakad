<?php

namespace Tests\Concerns;

use App\Models\Guru;
use App\Models\Siswa;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh kecil yang dipakai semua feature test: satu admin, dua guru
 * (salah satunya wali kelas), satu kelas dengan dua mapel, dua siswa,
 * nilai, rapot, KKM dan satu jadwal aktif.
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
    protected const NIP_WALI = '198701012010011001';
    protected const NIP_GURU = '198902022012012002';
    protected const NISN_1 = '0012345678';
    protected const NISN_2 = '0012345679';

    protected User $admin;
    protected Guru $wali;
    protected Guru $guru;
    protected Siswa $siswa;

    protected function seedSiakadData(): void
    {
        $now = now();
        $password = Hash::make(self::PASSWORD);

        // id tetap 1 (dipakai URL /admin/edit/1), juga di MySQL yang tidak mengulang auto-increment.
        $this->admin = User::forceCreate([
            'id' => 1,
            'name' => 'Admin Sekolah',
            'email' => 'admin@siakad.test',
            'password' => $password,
            'level' => 'admin',
        ]);

        DB::table('kurikulum')->insert([
            'id_kuri' => self::KURIKULUM,
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tingkat')->insert([
            'id_tingkat' => self::TINGKAT,
            'nama_tingkat' => 'VII',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Guru tidak menyetel $incrementing = false, jadi setelah insert Eloquent
        // mengganti nip di objek dengan ID auto-increment. Ambil ulang dari database.
        $this->wali = $this->createGuru([
            'nip' => self::NIP_WALI,
            'nama_guru' => 'Wali Kelas',
            'email' => 'wali@siakad.test',
            'password' => $password,
        ]);

        $this->guru = $this->createGuru([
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
            'nip' => self::NIP_WALI,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('mapel')->insert([
            [
                'id_mapel' => self::MAPEL_MTK,
                'nama_mapel' => 'Matematika',
                'nip' => self::NIP_WALI,
                'id_kelas' => self::KELAS,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id_mapel' => self::MAPEL_BINDO,
                'nama_mapel' => 'Bahasa Indonesia',
                'nip' => self::NIP_GURU,
                'id_kelas' => self::KELAS,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->siswa = $this->createSiswa(self::NISN_1, 'Budi Santoso', 'budi@siakad.test', $password);
        $this->createSiswa(self::NISN_2, 'Siti Aminah', 'siti@siakad.test', $password);

        DB::table('kkm')->insert([
            'id' => 1,
            'set_kkm' => 75,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $nilai = [
            self::NISN_1 => [self::MAPEL_MTK => 80, self::MAPEL_BINDO => 70],
            self::NISN_2 => [self::MAPEL_MTK => 90, self::MAPEL_BINDO => 85],
        ];
        foreach ($nilai as $nisn => $perMapel) {
            foreach ($perMapel as $idMapel => $angka) {
                DB::table('detnilai')->insert([
                    'nisn' => $nisn,
                    'id_kelas' => self::KELAS,
                    'id_kuri' => self::KURIKULUM,
                    'id_mapel' => $idMapel,
                    'nilai' => $angka,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('rapot')->insert([
                'nisn' => $nisn,
                'id_kuri' => self::KURIKULUM,
                'id_kelas' => self::KELAS,
                'keterangan' => 'Pertahankan prestasimu.',
                'sakit' => 1,
                'izin' => 0,
                'alpa' => 0,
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
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function createGuru(array $attributes): Guru
    {
        Guru::factory()->create($attributes);

        return Guru::findOrFail($attributes['nip']);
    }

    private function createSiswa(string $nisn, string $nama, string $email, string $password): Siswa
    {
        $now = now();

        DB::table('siswa')->insert([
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
            'level' => 'siswa',
            'foto' => 'default.png',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Siswa::findOrFail($nisn);
    }

    /** Header yang dikirim DataTables (jQuery ajax) supaya $request->ajax() bernilai true. */
    protected function ajaxHeaders(): array
    {
        return ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
    }
}
