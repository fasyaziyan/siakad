<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\JenisTagihan;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Mapel;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\OrangTua;
use App\Models\PembayaranSiswa;
use App\Models\Pengumuman;
use App\Models\PenerbitanRapor;
use App\Models\Presensi;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\Tingkat;
use App\Models\TujuanPembelajaran;
use App\Support\ModulSekolah;
use App\Support\Penilaian;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use App\User;
use App\Support\TampilanSekolah;
use Carbon\CarbonImmutable;
use Faker\Factory as Faker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sekolah demo untuk presentasi ke calon sekolah: SMP Contoh dengan tiga
 * kelas, sembilan guru, tiga puluh siswa (nama acak), nilai, presensi dua
 * minggu, tagihan dan pembayaran SPP, pengumuman dan akun orang tua, semua
 * modul menyala.
 *
 * Akun demo tidak ditampilkan di mana pun; pengelola membagikannya sendiri.
 * Sekolah demo ditandai pengaturan['demo'] = true, dan hanya sekolah dengan
 * tanda itu yang boleh direset.
 */
class SekolahDemo
{
    public const SISWA_PER_KELAS = 10;

    /** Tujuan pembelajaran contoh per kode mata pelajaran. */
    private const TUJUAN = [
        'PABP' => ['Menjelaskan makna beriman kepada kitab-kitab Allah', 'Membaca ayat pilihan dengan tajwid yang benar', 'Menerapkan sikap jujur dan amanah dalam kehidupan sehari-hari'],
        'PP' => ['Menjelaskan nilai-nilai Pancasila dalam kehidupan bermasyarakat', 'Mengidentifikasi hak dan kewajiban warga negara', 'Menunjukkan sikap menghargai keberagaman di sekolah'],
        'BIND' => ['Menemukan gagasan utama dalam teks deskripsi', 'Menulis teks deskripsi dengan struktur yang tepat', 'Menyampaikan pendapat secara lisan dengan santun'],
        'MTK' => ['Melakukan operasi hitung bilangan bulat dan pecahan', 'Menyelesaikan persamaan linear satu variabel', 'Menyajikan dan menafsirkan data dalam diagram'],
        'IPA' => ['Mengklasifikasikan makhluk hidup berdasarkan cirinya', 'Menjelaskan perubahan wujud zat', 'Melakukan pengukuran dengan alat dan satuan yang tepat'],
        'IPS' => ['Menjelaskan kondisi geografis Indonesia', 'Mengidentifikasi interaksi sosial di lingkungan sekitar', 'Menjelaskan kegiatan ekonomi masyarakat'],
        'BING' => ['Memahami teks pendek tentang kegiatan sehari-hari', 'Menulis kalimat sederhana tentang diri sendiri', 'Berkomunikasi lisan untuk perkenalan dan salam'],
        'PJOK' => ['Mempraktikkan teknik dasar permainan bola besar', 'Melakukan latihan kebugaran jasmani secara teratur', 'Menjelaskan pola hidup bersih dan sehat'],
    ];

    private const TUJUAN_UMUM = ['Memahami konsep pokok materi semester ini', 'Menerapkan materi pada soal dan tugas', 'Menyajikan hasil belajar dengan runtut'];

    public function __construct(private readonly HapusDataSekolah $hapus)
    {
    }

    public static function slug(): string
    {
        return strtolower((string) config('siakad.demo.slug', 'demo'));
    }

    /**
     * Buat sekolah demo, atau kosongkan lalu isi ulang kalau sudah ada.
     *
     * @return array{sekolah: Sekolah, akun: list<array{peran: string, login: string, password: string, nama: string}>}
     */
    public function siapkan(string $password): array
    {
        $sekolah = Sekolah::where('slug', self::slug())->first();

        if ($sekolah && ! ($sekolah->pengaturan['demo'] ?? false)) {
            throw new RuntimeException('Sekolah dengan slug '.self::slug().' bukan sekolah demo. Datanya tidak akan dihapus. Pakai SIAKAD_DEMO_SLUG lain.');
        }

        if ($sekolah) {
            $this->hapus->kosongkan($sekolah);
            TampilanSekolah::hapusLogo($sekolah);
            $sekolah->forceFill(['pengaturan' => ['demo' => true], 'aktif' => true, 'langganan_sampai' => null])->save();
        } else {
            $sekolah = new Sekolah([
                'slug' => self::slug(),
                'nama' => 'SMP Contoh Siakad',
                'jenjang' => 'smp',
                'naungan' => 'kemendikdasmen',
                'aktif' => true,
            ]);
            $sekolah->pengaturan = ['demo' => true];
            $sekolah->save();
        }

        $sekolah->fill([
            'nama' => 'SMP Contoh Siakad',
            'jenjang' => 'smp',
            'naungan' => 'kemendikdasmen',
            'yayasan' => null,
            'email' => null,
            'npsn' => '00000000',
            'instansi_induk' => 'PEMERINTAH KABUPATEN CONTOH',
            'alamat' => 'Jl. Pendidikan No. 1, Kota Contoh',
            'telepon' => '(0354) 000000',
            'kepala_sekolah' => 'Dra. Sri Wahyuni, M.Pd',
            'nip_kepala_sekolah' => '196801011993032001',
        ])->save();

        $akun = DB::transaction(fn () => SekolahAktif::pakai($sekolah, fn () => $this->isi($sekolah, $password)));

        return ['sekolah' => $sekolah->fresh(), 'akun' => $akun];
    }

    private function isi(Sekolah $sekolah, string $password): array
    {
        // Generator Faker memanggil seed() tanpa angka (mt_srand acak) saat
        // dihancurkan. Generator dari pengisian sebelumnya di proses yang sama
        // bisa baru dibuang oleh garbage collector di tengah pengisian ini dan
        // mengacak nama yang dihasilkan. Buang dulu sebelum memberi seed.
        gc_collect_cycles();
        $faker = Faker::create('id_ID');
        $faker->seed(2027);
        $hash = Hash::make($password);
        $hariIni = WaktuSekolah::hariIni($sekolah)->toMutable();

        // Semester berjalan: Juli sampai Desember Ganjil, Januari sampai Juni Genap.
        $tahun = $hariIni->month >= 7 ? $hariIni->year : $hariIni->year - 1;
        $kurikulum = new Kurikulum(['tahun_ajaran' => $tahun.'/'.($tahun + 1), 'semester' => $hariIni->month >= 7 ? 'Ganjil' : 'Genap']);
        $kurikulum->id_kuri = (string) Str::ulid();
        $kurikulum->save();

        $persiapan = app(PersiapanSekolah::class);
        $persiapan->buatTingkat($sekolah);
        $persiapan->isiKatalog($sekolah);
        Penilaian::simpan($sekolah, ['kriteria' => 75]);
        ModulSekolah::simpan($sekolah, array_fill_keys(array_keys(ModulSekolah::MODUL), true));

        $admin = new User;
        $admin->name = 'Admin Demo';
        $admin->email = 'admin@'.self::slug().'.siakad';
        $admin->password = $hash;
        $admin->harus_ganti_password = false;
        $admin->save();

        $guru = collect(range(1, 9))->map(function (int $i) use ($faker, $hash) {
            $jk = $i % 2 ? 'Perempuan' : 'Laki-laki';
            $g = new Guru([
                'nip' => '1980'.str_pad((string) $i, 2, '0', STR_PAD_LEFT).'0'.'1200'.'5011'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'nama_guru' => $this->nama($faker, $jk).', S.Pd',
                'jenis_kelamin' => $jk,
                'tempat_lahir' => $faker->city(),
                'tanggal_lahir' => $faker->dateTimeBetween('-55 years', '-28 years')->format('Y-m-d'),
                'alamat' => $faker->streetAddress(),
                'telepon' => '0812'.str_pad((string) (1000000 + $i), 8, '0', STR_PAD_LEFT),
                'agama' => 'Islam',
                'pendidikan' => 'S1',
                'email' => 'guru'.$i.'@'.self::slug().'.siakad',
                'password' => $hash,
            ]);
            $g->harus_ganti_password = false;
            $g->save();

            return $g;
        });

        $katalog = MataPelajaran::aktif()->orderBy('urutan')->take(8)->get();
        $kelas = collect();
        foreach (Tingkat::orderBy('nama_tingkat')->get()->sortBy(fn ($t) => match ($t->nama_tingkat) { 'VII' => 1, 'VIII' => 2, default => 3 })->values() as $i => $tingkat) {
            $k = new Kelas(['nama_kelas' => 'A', 'id_tingkat' => $tingkat->id_tingkat, 'id_kuri' => $kurikulum->id_kuri, 'id_wali' => $guru[$i]->id_guru]);
            $k->id_kelas = (string) Str::ulid();
            $k->save();
            $kelas->push($k);

            foreach ($katalog as $j => $mp) {
                Mapel::create([
                    'nama_mapel' => $mp->nama,
                    'id_mata_pelajaran' => $mp->id,
                    'id_guru' => $guru[($i + $j) % $guru->count()]->id_guru,
                    'id_kelas' => $k->id_kelas,
                ]);
            }
        }

        $nomor = 0;
        $siswaPertama = null;
        foreach ($kelas as $i => $k) {
            for ($n = 1; $n <= self::SISWA_PER_KELAS; $n++) {
                $nomor++;
                $jk = $n % 2 ? 'Laki-laki' : 'Perempuan';
                $nama = $this->nama($faker, $jk);
                                $s = new Siswa([
                    'nisn' => '00'.(7 + $i).str_pad((string) $nomor, 7, '0', STR_PAD_LEFT),
                    'nis' => (string) (2400 + $nomor),
                    'nama' => $nama,
                    'jenis_kelamin' => $jk,
                    'tempat_lahir' => $faker->city(),
                    'tanggal_lahir' => Carbon::create($hariIni->year - 13 - $i, ($nomor % 12) + 1, ($nomor % 27) + 1)->toDateString(),
                    'alamat' => $faker->streetAddress(),
                    'telepon' => '-',
                    'agama' => 'Islam',
                    'nama_ayah' => $this->nama($faker, 'Laki-laki'),
                    'nama_ibu' => $this->nama($faker, 'Perempuan'),
                    'telepon_ortu' => '0813'.str_pad((string) (2000000 + $nomor), 8, '0', STR_PAD_LEFT),
                    'id_kelas' => $k->id_kelas,
                    'password' => $hash,
                    'foto' => 'default.png',
                ]);
                $s->harus_ganti_password = false;
                $s->save();
                $siswaPertama ??= $s;
                RiwayatKelas::catatSekarang($s);
            }
        }

        // Nilai rapor semester berjalan: tiga tujuan pembelajaran per mapel,
        // nilai per tujuan dan sumatif akhir semester; nilai akhir dan
        // deskripsi dihitung seperti saat guru mengisi.
        $penilaian = Penilaian::untuk($sekolah);
        $rincian = app(RincianNilai::class);
        foreach (Mapel::with('mataPelajaran')->get() as $mapel) {
            $siswaKelas = Siswa::where('id_kelas', $mapel->id_kelas)->pluck('id_siswa');
            Nilai::siapkanBaris($siswaKelas, [$mapel->id_mapel], $kurikulum->id_kuri, $mapel->id_kelas);
            foreach (self::TUJUAN[$mapel->mataPelajaran?->kode] ?? self::TUJUAN_UMUM as $i => $deskripsi) {
                TujuanPembelajaran::create(['id_mapel' => $mapel->id_mapel, 'id_kuri' => $kurikulum->id_kuri, 'urutan' => $i + 1, 'deskripsi' => $deskripsi]);
            }
            $tujuan = $rincian->tujuan($mapel, $kurikulum->id_kuri);
            $kriteria = $penilaian->kriteriaMapel($mapel->mataPelajaran?->kriteria);
            foreach ($siswaKelas as $idSiswa) {
                $dasar = $faker->numberBetween(68, 92);
                $nilaiTp = $tujuan->mapWithKeys(fn ($tp) => [$tp->id => min(100, max(55, $dasar + $faker->numberBetween(-8, 8)))])->all();
                $rincian->simpanSiswa($mapel, $kurikulum->id_kuri, (string) $idSiswa, $tujuan, $nilaiTp,
                    min(100, max(55, $dasar + $faker->numberBetween(-6, 6))), null, $penilaian, $kriteria);
            }
        }

        // Catatan wali semester berjalan.
        foreach (Siswa::get() as $s) {
            Rapot::firstOrCreate(['id_siswa' => $s->id_siswa, 'id_kelas' => $s->id_kelas, 'id_kuri' => $kurikulum->id_kuri])
                ->forceFill(['keterangan' => $faker->randomElement([
                    'Pertahankan semangat belajarmu.',
                    'Tingkatkan lagi ketelitian dalam mengerjakan tugas.',
                    'Aktif di kelas, terus kembangkan kemampuanmu.',
                ])])->save();
        }

        // Presensi sepuluh hari sekolah terakhir.
        $tanggal = collect();
        for ($d = $hariIni->copy(); $tanggal->count() < 10; $d->subDay()) {
            if (! $d->isWeekend()) {
                $tanggal->push($d->copy());
            }
        }
        foreach (Siswa::get() as $s) {
            foreach ($tanggal as $t) {
                $acak = $faker->numberBetween(1, 100);
                Presensi::create([
                    'id_siswa' => $s->id_siswa, 'id_kelas' => $s->id_kelas, 'id_kuri' => $kurikulum->id_kuri,
                    'tanggal' => $t->toDateString(),
                    'status' => $acak > 97 ? Presensi::ALPA : ($acak > 94 ? Presensi::SAKIT : ($acak > 91 ? Presensi::IZIN : Presensi::HADIR)),
                    'oleh' => 'Wali kelas',
                ]);
            }
        }
        // Jumlah sakit, izin dan alpa ke rapot, seperti saat wali menyimpan presensi.
        $presensi = app(PresensiHarian::class);
        foreach ($kelas as $k) {
            $presensi->rekapKeRapot($k, Siswa::where('id_kelas', $k->id_kelas)->pluck('id_siswa')->map(fn ($id) => (string) $id)->all());
        }

        Pengumuman::create([
            'judul' => 'Pembagian rapor semester',
            'isi' => "Rapor dibagikan di kelas masing-masing.\nOrang tua atau wali diharapkan hadir.",
            'untuk_guru' => true, 'untuk_siswa' => true, 'untuk_ortu' => true,
            'tampil_mulai' => $hariIni->toDateString(), 'tanggal_kegiatan' => $hariIni->copy()->addDays(14)->toDateString(),
            'penting' => true, 'oleh' => 'Admin Demo',
        ]);
        Pengumuman::create([
            'judul' => 'Rapat guru',
            'isi' => 'Rapat persiapan penilaian akhir semester di ruang guru.',
            'untuk_guru' => true, 'untuk_siswa' => false, 'untuk_ortu' => false,
            'tampil_mulai' => $hariIni->toDateString(), 'tanggal_kegiatan' => $hariIni->copy()->addDays(3)->toDateString(),
            'penting' => false, 'oleh' => 'Admin Demo',
        ]);

        DB::table('jadwal')->insert([
            'sekolah_id' => $sekolah->id,
            'judul' => 'Pengisian nilai (demo)',
            'keterangan' => 'Guru bisa mencoba mengisi nilai.',
            // Jadwal disimpan dalam jam sekolah, seperti dari form jadwal.
            'tanggal_mulai' => WaktuSekolah::sekarang($sekolah)->subDay()->format('Y-m-d H:i:s'),
            'tanggal_selesai' => WaktuSekolah::sekarang($sekolah)->addYear()->format('Y-m-d H:i:s'),
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Rapor VII A sudah diterbitkan, supaya siswa dan orang tua kelas itu
        // bisa membukanya; VIII A dan IX A untuk mencoba langkah terbitkan.
        PenerbitanRapor::create(['id_kelas' => $kelas[0]->id_kelas, 'id_kuri' => $kurikulum->id_kuri, 'tanggal' => $hariIni->toDateString(), 'oleh' => 'Admin Demo']);

        $this->isiKeuangan($siswaPertama, CarbonImmutable::parse($hariIni->toDateString()));

        app(AkunOrangTua::class)->buatDariSiswa();
        OrangTua::query()->update(['password' => $hash, 'harus_ganti_password' => false]);

        $wali = $guru[0];
        $ortu = OrangTua::whereHas('anak', fn ($q) => $q->where('siswa.id_siswa', $siswaPertama->id_siswa))->first();

        return [
            ['peran' => 'Admin', 'login' => $admin->email, 'password' => $password, 'nama' => $admin->name],
            ['peran' => 'Guru dan wali kelas VII A', 'login' => $wali->email, 'password' => $password, 'nama' => $wali->nama_guru],
            ['peran' => 'Siswa (NISN)', 'login' => $siswaPertama->nisn, 'password' => $password, 'nama' => $siswaPertama->nama],
            ['peran' => 'Orang tua (nomor HP)', 'login' => $ortu?->telepon ?? '-', 'password' => $password, 'nama' => $ortu?->nama ?? '-'],
        ];
    }

    /**
     * SPP tiap bulan semester berjalan dan satu tagihan sekali bayar, dengan
     * pembayarannya. Sebagian besar siswa lunas; sisanya memberi contoh
     * tunggakan, cicilan, potongan dan pembayaran yang dibatalkan. Siswa demo
     * belum membayar bulan ini, supaya halaman orang tuanya berisi tagihan.
     */
    private function isiKeuangan(Siswa $siswaDemo, CarbonImmutable $hariIni): void
    {
        $keuangan = app(KeuanganSiswa::class);
        $oleh = 'Admin Demo';
        $awal = $hariIni->setDate($hariIni->year, $hariIni->month >= 7 ? 7 : 1, 1);
        $bulan = [];
        for ($b = $awal; $b->lte($hariIni); $b = $b->addMonth()) {
            $bulan[] = $b;
        }

        $spp = JenisTagihan::create(['nama' => 'SPP', 'periode' => JenisTagihan::BULANAN, 'nominal' => 150000, 'aktif' => true]);
        $kegiatan = JenisTagihan::create(['nama' => 'Uang Kegiatan', 'periode' => JenisTagihan::SEKALI, 'nominal' => 200000, 'aktif' => true]);
        $siswa = Siswa::with('kelas.tingkat')->orderBy('nisn')->get();
        $keuangan->terbitkan($spp, $siswa, 150000, $bulan, jatuhTempoHari: 10, oleh: $oleh);
        $keuangan->terbitkan($kegiatan, $siswa, 200000, jatuhTempo: $awal->addDays(19)->toDateString(), oleh: $oleh);

        // Pembayaran dikumpulkan dulu lalu dicatat urut tanggal, supaya nomor
        // kuitansinya juga urut.
        $rencana = [];
        $jumlahBulan = count($bulan);
        foreach ($siswa as $i => $s) {
            $pola = $s->is($siswaDemo) ? 'bulan_ini' : match ($i % 10) {
                6 => 'potongan',
                7 => 'bulan_ini',
                8 => 'menunggak',
                9 => 'cicil',
                default => 'lunas',
            };
            foreach (TagihanSiswa::where('id_siswa', $s->id_siswa)->orderBy('id')->get() as $t) {
                if ($pola === 'potongan' && $t->bulan) {
                    $keuangan->ubahPotongan($t, 75000, 'Beasiswa prestasi');
                    $t->refresh();
                }
                $ke = $t->bulan ? $t->bulan->month - $awal->month + 1 : 0;
                $dibayar = match (true) {
                    $pola === 'bulan_ini' && $ke >= $jumlahBulan,
                    $pola === 'menunggak' && $ke >= $jumlahBulan - 1 => 0,
                    $pola === 'cicil' && $ke === 0 => 100000,
                    default => $t->sisa(),
                };
                if ($dibayar > 0) {
                    $tanggal = ($t->bulan ? CarbonImmutable::parse($t->bulan->toDateString()) : $awal)->addDays(1 + $i % 9);
                    $rencana[] = [$tanggal->min($hariIni)->toDateString(), $s, $t, $dibayar, array_keys(PembayaranSiswa::CARA)[$i % 3]];
                }
            }
        }
        usort($rencana, fn (array $a, array $b) => $a[0] <=> $b[0]);

        foreach ($rencana as $n => [$tanggal, $s, $t, $dibayar, $cara]) {
            if ($n === count($rencana) - 1) {
                $salah = $keuangan->bayar($s, [$t->id => $dibayar], $tanggal, $cara, null, $oleh);
                $keuangan->batalkanPembayaran($salah, 'Salah pilih cara bayar', $oleh);
                $cara = PembayaranSiswa::TRANSFER;
            }
            $keuangan->bayar($s, [$t->id => $dibayar], $tanggal, $cara, null, $oleh);
        }
    }

    /** Nama tanpa gelar (Faker id_ID kadang menambah gelar seperti S.H.). */
    private function nama(\Faker\Generator $faker, string $jk): string
    {
        $gender = $jk === 'Perempuan' ? 'female' : 'male';

        return $faker->firstName($gender).' '.$faker->lastName($gender);
    }
}
