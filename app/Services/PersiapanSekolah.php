<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Mapel;
use App\Models\MataPelajaran;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\Tingkat;
use App\Support\KatalogMapel;
use Illuminate\Support\Facades\DB;

/**
 * Langkah menyiapkan sekolah baru, berurutan, dengan status selesai atau
 * belum yang dihitung dari data sekolah itu. Dua langkah bisa diisi
 * otomatis: tingkat kelas dan katalog mata pelajaran bawaan.
 */
class PersiapanSekolah
{
    /**
     * @return list<array{kunci: string, judul: string, selesai: bool, keterangan: string, tautan: ?array{0: string, 1: string}, otomatis: ?string}>
     */
    public function langkah(Sekolah $sekolah): array
    {
        $tingkat = Tingkat::count();
        $kurikulum = Kurikulum::count();
        $katalog = MataPelajaran::aktif()->count();
        $guru = Guru::aktif()->count();
        $kelas = Kelas::aktif()->count();
        $siswa = Siswa::aktif()->count();
        $kelasTanpaMapel = Kelas::aktif()->whereDoesntHave('mapel', fn ($q) => $q->where('aktif', true))->with('tingkat')->get();
        $identitasLengkap = filled($sekolah->alamat) && filled($sekolah->kepala_sekolah);
        $namaTingkat = implode(', ', KatalogMapel::tingkat($sekolah->jenjang));

        return [
            [
                'kunci' => 'identitas',
                'judul' => 'Identitas sekolah',
                'selesai' => $identitasLengkap,
                'keterangan' => $identitasLengkap
                    ? $sekolah->nama.', '.$sekolah->namaJenjang().', '.$sekolah->namaNaungan().'.'
                    : 'Isi alamat, kepala sekolah dan kop rapor. Cek juga jenjang dan naungannya, karena tingkat dan mata pelajaran bawaan mengikutinya.',
                'tautan' => [route('sekolah.edit'), $identitasLengkap ? 'Ubah identitas' : 'Isi identitas'],
                'otomatis' => null,
            ],
            [
                'kunci' => 'tingkat',
                'judul' => 'Tingkat kelas',
                'selesai' => $tingkat > 0,
                'keterangan' => $tingkat > 0
                    ? "$tingkat tingkat."
                    : "Buat tingkat $namaTingkat sesuai jenjang {$sekolah->namaJenjang()}.",
                'tautan' => [route('tingkat.index'), 'Lihat tingkat'],
                'otomatis' => $tingkat > 0 ? null : 'Buat tingkat '.$namaTingkat,
            ],
            [
                'kunci' => 'kurikulum',
                'judul' => 'Tahun ajaran dan semester',
                'selesai' => $kurikulum > 0,
                'keterangan' => $kurikulum > 0 ? "$kurikulum semester tercatat." : 'Buat tahun ajaran dan semester yang sedang berjalan.',
                'tautan' => [$kurikulum > 0 ? route('kurikulum.index') : route('kurikulum.create'), $kurikulum > 0 ? 'Lihat' : 'Tambah tahun ajaran'],
                'otomatis' => null,
            ],
            [
                'kunci' => 'mapel',
                'judul' => 'Mata pelajaran',
                'selesai' => $katalog > 0,
                'keterangan' => $katalog > 0
                    ? "$katalog mata pelajaran di katalog."
                    : 'Isi katalog dengan mata pelajaran Kurikulum Merdeka untuk '.$sekolah->namaJenjang().($sekolah->madrasah() ? ' di madrasah' : '').', lalu sesuaikan.',
                'tautan' => [route('mata-pelajaran.index'), 'Lihat katalog'],
                'otomatis' => $katalog > 0 ? null : 'Isi mata pelajaran bawaan',
            ],
            [
                'kunci' => 'guru',
                'judul' => 'Guru',
                'selesai' => $guru > 0,
                'keterangan' => $guru > 0 ? "$guru guru aktif." : 'Tambahkan guru satu per satu atau impor dari Excel. Wali kelas dipilih dari daftar guru.',
                'tautan' => [route('impor.index'), 'Impor dari Excel'],
                'otomatis' => null,
            ],
            [
                'kunci' => 'kelas',
                'judul' => 'Kelas dan wali kelas',
                'selesai' => $kelas > 0,
                'keterangan' => $kelas > 0 ? "$kelas kelas aktif." : 'Buat kelas di tiap tingkat dan pilih wali kelasnya. Butuh tingkat, semester dan guru.',
                'tautan' => [$kelas > 0 ? route('kelas.index') : route('kelas.create'), $kelas > 0 ? 'Lihat kelas' : 'Tambah kelas'],
                'otomatis' => null,
            ],
            [
                'kunci' => 'siswa',
                'judul' => 'Siswa',
                'selesai' => $siswa > 0,
                'keterangan' => $siswa > 0 ? "$siswa siswa aktif." : 'Impor siswa dari Excel. Kolom Kelas diisi seperti nama kelas di siakad, misalnya VII A.',
                'tautan' => [route('impor.index'), 'Impor dari Excel'],
                'otomatis' => null,
            ],
            [
                'kunci' => 'penugasan',
                'judul' => 'Mapel dan guru tiap kelas',
                'selesai' => $kelas > 0 && $kelasTanpaMapel->isEmpty(),
                'keterangan' => match (true) {
                    $kelas === 0 => 'Setelah kelas dibuat, centang mapel tiap kelas dan pilih gurunya.',
                    $kelasTanpaMapel->isEmpty() => Mapel::aktif()->count().' mapel diajarkan di '.$kelas.' kelas.',
                    default => $kelasTanpaMapel->count().' kelas belum punya mapel: '
                        .$kelasTanpaMapel->take(5)->map(fn ($k) => trim(($k->tingkat?->nama_tingkat ?? '').' '.$k->nama_kelas))->implode(', ')
                        .($kelasTanpaMapel->count() > 5 ? ', ...' : '').'.',
                },
                'tautan' => $kelasTanpaMapel->isNotEmpty()
                    ? [route('mapel.kelas', $kelasTanpaMapel->first()), 'Atur kelas '.trim(($kelasTanpaMapel->first()->tingkat?->nama_tingkat ?? '').' '.$kelasTanpaMapel->first()->nama_kelas)]
                    : [route('mapel.index'), 'Penugasan mengajar'],
                'otomatis' => null,
            ],
        ];
    }

    /** @return array{selesai: int, total: int} */
    public function kemajuan(Sekolah $sekolah): array
    {
        $langkah = $this->langkah($sekolah);

        return ['selesai' => collect($langkah)->where('selesai', true)->count(), 'total' => count($langkah)];
    }

    /** Buat tingkat sesuai jenjang yang belum ada. Mengembalikan jumlah yang dibuat. */
    public function buatTingkat(Sekolah $sekolah): int
    {
        $ada = Tingkat::pluck('nama_tingkat')->map(fn ($n) => mb_strtoupper(trim($n)))->all();
        $dibuat = 0;
        foreach (KatalogMapel::tingkat($sekolah->jenjang) as $nama) {
            if (! in_array($nama, $ada, true)) {
                Tingkat::create(['nama_tingkat' => $nama]);
                $dibuat++;
            }
        }

        return $dibuat;
    }

    /** Tambah mata pelajaran bawaan yang belum ada di katalog. Mengembalikan jumlah yang ditambah. */
    public function isiKatalog(Sekolah $sekolah): int
    {
        return DB::transaction(function () use ($sekolah) {
            $katalog = MataPelajaran::get(['kode', 'nama']);
            $nama = $katalog->mapWithKeys(fn ($m) => [KatalogMapel::normal($m->nama) => true])->all();
            $kode = $katalog->mapWithKeys(fn ($m) => [strtoupper($m->kode) => true])->all();
            $dibuat = 0;

            foreach (KatalogMapel::bawaan($sekolah->jenjang, $sekolah->naungan) as $baru) {
                [$k, $kelompok] = KatalogMapel::tebak($baru);
                if (isset($nama[KatalogMapel::normal($baru)])) {
                    continue;
                }
                $k = KatalogMapel::kodeUnik($k, $kode);
                MataPelajaran::create(['kode' => $k, 'nama' => $baru, 'kelompok' => $kelompok, 'urutan' => KatalogMapel::urutan($k), 'aktif' => true]);
                $nama[KatalogMapel::normal($baru)] = true;
                $kode[$k] = true;
                $dibuat++;
            }

            return $dibuat;
        });
    }
}
