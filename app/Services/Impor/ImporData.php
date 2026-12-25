<?php

namespace App\Services\Impor;

use App\Http\Requests\StoreGuruRequest;
use App\Http\Requests\StoreSiswaRequest;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Support\PasswordAwal;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LengthException;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Comment\TextRun;
use App\Support\BarisExcel;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

/**
 * Impor guru dan siswa dari file Excel (.xlsx) dengan template siakad.
 *
 * Alurnya: unduh template, isi, unggah, lihat pratinjau dengan kesalahan
 * per baris, lalu simpan. Hanya baris tanpa kesalahan yang disimpan. Aturan
 * isian sama dengan form tambah guru dan siswa, ditambah cek data yang
 * dobel di dalam file. Akun baru mendapat password acak dan wajib
 * menggantinya saat login pertama, sama seperti akun dari form.
 */
class ImporData
{
    public const JENIS = ['siswa' => 'Siswa', 'guru' => 'Guru'];

    public const MAKS_BARIS = 1000;

    /** Kolom setelah ini tidak dibaca. Template paling lebar hanya 16 kolom. */
    private const MAKS_KOLOM_DIBACA = 100;

    /** Pembacaan berhenti di sini, supaya file rusak tidak menghabiskan memori. */
    private const MAKS_BARIS_DIBACA = 5000;

    /**
     * Kolom template per jenis: kunci => [judul di Excel, wajib, contoh/keterangan].
     *
     * @return array<string, array{0: string, 1: bool, 2: string}>
     */
    public static function kolom(string $jenis): array
    {
        return match ($jenis) {
            'siswa' => [
                'nisn' => ['NISN', true, '10 angka, misalnya 0012345678'],
                'nama' => ['Nama', true, 'Nama lengkap'],
                'jenis_kelamin' => ['Jenis Kelamin', true, 'L atau P'],
                'tempat_lahir' => ['Tempat Lahir', true, 'Kediri'],
                'tanggal_lahir' => ['Tanggal Lahir', true, 'Tanggal, misalnya 01-05-2013'],
                'agama' => ['Agama', true, 'Islam'],
                'alamat' => ['Alamat', true, 'Alamat rumah'],
                'telepon' => ['Telepon', true, 'Nomor telepon siswa atau rumah'],
                'nama_ayah' => ['Nama Ayah', true, ''],
                'nama_ibu' => ['Nama Ibu', true, ''],
                'kelas' => ['Kelas', true, 'Tingkat dan nama kelas seperti di siakad, misalnya VII A'],
                'nis' => ['NIS', false, 'Nomor induk sekolah'],
                'nik' => ['NIK', false, '16 angka'],
                'tanggal_masuk' => ['Tanggal Masuk', false, 'Misalnya 14-07-2025'],
                'telepon_ortu' => ['HP Orang Tua', false, 'Nomor HP orang tua atau wali'],
                'email' => ['Email', false, 'Boleh kosong; siswa login dengan NISN'],
            ],
            'guru' => [
                'nama_guru' => ['Nama', true, 'Nama lengkap dengan gelar'],
                'jenis_kelamin' => ['Jenis Kelamin', true, 'L atau P'],
                'tempat_lahir' => ['Tempat Lahir', true, 'Kediri'],
                'tanggal_lahir' => ['Tanggal Lahir', true, 'Tanggal, misalnya 17-08-1985'],
                'agama' => ['Agama', true, 'Islam'],
                'pendidikan' => ['Pendidikan', true, 'Misalnya S1 Pendidikan Matematika'],
                'alamat' => ['Alamat', true, 'Alamat rumah'],
                'telepon' => ['Telepon', true, '10 sampai 15 angka'],
                'email' => ['Email', true, 'Dipakai untuk login'],
                'nip' => ['NIP', false, 'Kosongkan kalau tidak punya'],
                'nuptk' => ['NUPTK', false, '16 angka'],
            ],
            default => throw new InvalidArgumentException("Jenis impor tidak dikenal: $jenis"),
        };
    }

    /** Tulis template Excel ke $path. */
    public function template(string $jenis, string $path): void
    {
        $kolom = self::kolom($jenis);
        // Semua isian berformat teks, supaya Excel tidak membuang nol di
        // depan NISN atau mengubah NIK 16 angka jadi 3,5E+15.
        $teks = new Style(format: '@');
        $judul = new Style(fontBold: true, format: '@', backgroundColor: 'D9EAD3');

        $writer = new Writer();
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet();
        $sheet->setName(self::JENIS[$jenis]);
        $sheet->setColumnWidthForRange(22, 1, count($kolom));

        $writer->addRow(BarisExcel::dari(array_map(fn ($k) => $k[0], array_values($kolom)), $judul));
        $kosong = BarisExcel::dari(array_fill(0, count($kolom), ''), $teks);
        for ($i = 0; $i < 300; $i++) {
            $writer->addRow($kosong);
        }

        $petunjuk = $writer->addNewSheetAndMakeItCurrent();
        $petunjuk->setName('Petunjuk');
        $petunjuk->setColumnWidth(24, 1);
        $petunjuk->setColumnWidth(12, 2);
        $petunjuk->setColumnWidth(70, 3);
        $writer->addRow(BarisExcel::dari(['Kolom', 'Wajib', 'Isi'], new Style(fontBold: true)));
        foreach ($kolom as [$nama, $wajib, $contoh]) {
            $writer->addRow(BarisExcel::dari([$nama, $wajib ? 'Ya' : 'Tidak', $contoh]));
        }
        $writer->addRow(BarisExcel::dari([]));
        foreach ([
            'Isi data mulai baris 2 di sheet '.self::JENIS[$jenis].'. Jangan ubah judul kolom di baris 1.',
            'Satu baris untuk satu '.strtolower(self::JENIS[$jenis]).'. Baris yang kosong dilewati.',
            'Paling banyak '.self::MAKS_BARIS.' baris dalam satu file.',
            'Sebelum disimpan, siakad menampilkan pratinjau dan kesalahan per baris. Hanya baris tanpa kesalahan yang disimpan.',
            'Password akun dibuat acak dan bisa diunduh setelah impor. Akun wajib mengganti password saat login pertama.',
        ] as $baris) {
            $writer->addRow(BarisExcel::dari([$baris]));
        }
        $writer->close();
    }

    /**
     * Baca file dan periksa setiap baris.
     *
     * @return array{baris: list<array{no: int, data: array<string, ?string>, galat: list<string>}>, galat: ?string}
     */
    public function baca(string $jenis, string $path): array
    {
        $kolom = self::kolom($jenis);

        try {
            $mentah = $this->bacaBaris($path);
        } catch (LengthException) {
            return ['baris' => [], 'galat' => 'File berisi lebih dari '.self::MAKS_BARIS_DIBACA.' baris. Paling banyak '.self::MAKS_BARIS.' baris sekali impor; bagi jadi beberapa file.'];
        } catch (Throwable) {
            return ['baris' => [], 'galat' => 'File tidak bisa dibaca. Pastikan formatnya Excel (.xlsx), misalnya dari template siakad.'];
        }

        $judul = array_shift($mentah) ?? [];
        $posisi = [];
        foreach ($judul as $i => $teks) {
            $kunci = $this->kunciJudul($kolom, (string) $teks);
            if ($kunci !== null && ! isset($posisi[$kunci])) {
                $posisi[$kunci] = $i;
            }
        }
        $hilang = collect($kolom)->filter(fn ($k, $kunci) => $k[1] && ! isset($posisi[$kunci]))->map(fn ($k) => $k[0]);
        if ($hilang->isNotEmpty()) {
            return ['baris' => [], 'galat' => 'Kolom '.$hilang->implode(', ').' tidak ditemukan di baris pertama. Pakai template '.strtolower(self::JENIS[$jenis]).' dari siakad.'];
        }

        $baris = [];
        foreach ($mentah as $index => $sel) {
            $data = [];
            foreach ($kolom as $kunci => $_) {
                $data[$kunci] = isset($posisi[$kunci]) ? $this->teks($sel[$posisi[$kunci]] ?? null, $kunci) : null;
            }
            if (collect($data)->filter(fn ($v) => $v !== null)->isEmpty()) {
                continue;
            }
            $baris[] = ['no' => $index + 2, 'data' => $data, 'galat' => []];
        }

        if ($baris === []) {
            return ['baris' => [], 'galat' => 'Tidak ada data di file ini. Isi mulai baris 2.'];
        }
        if (count($baris) > self::MAKS_BARIS) {
            return ['baris' => [], 'galat' => 'File berisi '.count($baris).' baris. Paling banyak '.self::MAKS_BARIS.' baris sekali impor; bagi jadi beberapa file.'];
        }

        return ['baris' => $jenis === 'siswa' ? $this->periksaSiswa($baris) : $this->periksaGuru($baris), 'galat' => null];
    }

    /**
     * Simpan baris tanpa kesalahan. Mengembalikan akun yang dibuat dengan
     * password awalnya.
     *
     * @param  list<array{no: int, data: array<string, ?string>, galat: list<string>}>  $baris
     * @return list<array{nama: string, login: string, password: string, kelas?: string}>
     */
    public function simpan(string $jenis, array $baris): array
    {
        // Periksa ulang: data bisa berubah sejak pratinjau dibuat.
        $baris = $jenis === 'siswa' ? $this->periksaSiswa($baris) : $this->periksaGuru($baris);
        $akun = [];

        DB::transaction(function () use ($jenis, $baris, &$akun) {
            foreach ($baris as $b) {
                if ($b['galat'] !== []) {
                    continue;
                }
                $password = PasswordAwal::buat();
                $akun[] = $jenis === 'siswa' ? $this->buatSiswa($b['data'], $password) : $this->buatGuru($b['data'], $password);
            }
        });

        return $akun;
    }

    /** Tulis daftar akun dan password awal ke file Excel. */
    public function tulisPassword(string $jenis, array $akun, string $path): void
    {
        $writer = new Writer();
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setColumnWidthForRange(28, 1, 4);
        $judul = $jenis === 'siswa' ? ['Nama', 'Kelas', 'Login (NISN)', 'Password awal'] : ['Nama', 'Login (email)', 'Password awal'];
        $writer->addRow(BarisExcel::dari($judul, new Style(fontBold: true)));
        $teks = new Style(format: '@');
        foreach ($akun as $a) {
            $isi = $jenis === 'siswa' ? [$a['nama'], $a['kelas'] ?? '', $a['login'], $a['password']] : [$a['nama'], $a['login'], $a['password']];
            $writer->addRow(BarisExcel::dari($isi, $teks));
        }
        $writer->close();
    }

    /** @return list<list<mixed>> */
    private function bacaBaris(string $path): array
    {
        $reader = new Reader();
        $reader->open($path);
        $hasil = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    if (count($hasil) >= self::MAKS_BARIS_DIBACA) {
                        throw new LengthException('Terlalu banyak baris.');
                    }
                    $hasil[] = array_map(fn (Cell $c) => $c->getValue(), array_slice($row->cells, 0, self::MAKS_KOLOM_DIBACA));
                }
                break; // hanya sheet pertama
            }
        } finally {
            $reader->close();
        }

        return $hasil;
    }

    private function kunciJudul(array $kolom, string $judul): ?string
    {
        $normal = fn (string $t) => preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($t)));
        $cari = $normal($judul);
        if ($cari === '') {
            return null;
        }
        foreach ($kolom as $kunci => [$nama]) {
            if ($normal($nama) === $cari || $normal($kunci) === $cari) {
                return $kunci;
            }
        }
        // Nama lain yang sering dipakai di Excel sekolah.
        return match ($cari) {
            'namasiswa', 'namalengkap' => array_key_exists('nama', $kolom) ? 'nama' : 'nama_guru',
            'namaguru' => array_key_exists('nama_guru', $kolom) ? 'nama_guru' : null,
            'jk', 'lp', 'gender' => 'jenis_kelamin',
            'tgllahir', 'tanggallahir' => 'tanggal_lahir',
            'hp', 'nohp', 'telp', 'notelp', 'notelepon' => 'telepon',
            'hportu', 'nohportu', 'teleponortu', 'hporangtuawali', 'hpwali' => array_key_exists('telepon_ortu', $kolom) ? 'telepon_ortu' : null,
            'rombel', 'rombonganbelajar' => array_key_exists('kelas', $kolom) ? 'kelas' : null,
            default => null,
        };
    }

    /** Isi sel jadi teks yang sudah dirapikan, atau null kalau kosong. */
    private function teks(mixed $nilai, string $kunci): ?string
    {
        if ($nilai instanceof DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }
        if (is_array($nilai)) {
            $nilai = implode('', array_map(fn ($t) => $t instanceof TextRun ? $t->text : (string) $t, $nilai));
        }
        if (is_float($nilai) && floor($nilai) === $nilai && abs($nilai) < 1e15) {
            $nilai = (int) $nilai;
        }
        if (is_int($nilai) && strlen((string) abs($nilai)) > 15) {
            // Excel hanya menyimpan 15 angka penting: angka sepanjang NIK atau
            // NIP yang diketik sebagai angka sudah dibulatkan.
            $nilai = (float) $nilai;
        }
        if (is_float($nilai)) {
            // Angka panjang (NIK) yang sudah dibulatkan Excel: biarkan
            // validasi menolaknya dengan pesan yang jelas.
            return 'ANGKA:'.$nilai;
        }
        $nilai = trim(preg_replace('/\s+/u', ' ', (string) $nilai));
        if ($nilai === '') {
            return null;
        }
        if ($kunci === 'nisn' && ctype_digit($nilai) && strlen($nilai) < 10) {
            // Excel membuang nol di depan NISN yang diketik sebagai angka.
            $nilai = str_pad($nilai, 10, '0', STR_PAD_LEFT);
        }

        return $nilai;
    }

    private function jenisKelamin(?string $nilai): ?string
    {
        return match (Str::lower(preg_replace('/[^a-z]/i', '', (string) $nilai))) {
            'l', 'lk', 'lakilaki', 'pria', 'laki' => 'Laki Laki',
            'p', 'pr', 'perempuan', 'wanita' => 'Perempuan',
            default => $nilai,
        };
    }

    private function tanggal(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'd.m.Y', 'j-n-Y', 'j/n/Y'] as $format) {
            try {
                $tanggal = Carbon::createFromFormat('!'.$format, $nilai);
                if ($tanggal !== false && $tanggal->format($format) === $nilai) {
                    return $tanggal->format('Y-m-d');
                }
            } catch (Throwable) {
                // coba format berikutnya
            }
        }
        if (ctype_digit($nilai) && (int) $nilai > 1000 && (int) $nilai < 80000) {
            // Nomor seri tanggal Excel (sel tanggal yang terbaca sebagai angka).
            return Carbon::create(1899, 12, 30)->addDays((int) $nilai)->format('Y-m-d');
        }

        return $nilai;
    }

    private function periksaSiswa(array $baris): array
    {
        $kelas = Kelas::aktif()->with('tingkat')->get()
            ->mapWithKeys(fn ($k) => [$this->kunciKelas(($k->tingkat?->nama_tingkat ?? '').' '.$k->nama_kelas) => $k]);

        $aturan = (new StoreSiswaRequest)->rules();
        unset($aturan['id_kelas'], $aturan['foto']);
        $pesan = (new StoreSiswaRequest)->messages();
        $dipakai = ['nisn' => [], 'nis' => []];

        foreach ($baris as &$b) {
            $data = $b['data'];
            $data['jenis_kelamin'] = $this->jenisKelamin($data['jenis_kelamin']);
            $data['tanggal_lahir'] = $this->tanggal($data['tanggal_lahir']);
            $data['tanggal_masuk'] = $this->tanggal($data['tanggal_masuk']);
            $galat = $this->validasi($data, array_merge($aturan, [
                'jenis_kelamin' => 'required|in:Laki Laki,Perempuan',
                'tanggal_lahir' => 'required|date',
            ]), array_merge($pesan, [
                'jenis_kelamin.in' => 'Jenis kelamin harus L atau P!',
                'tanggal_lahir.date' => 'Tanggal lahir tidak bisa dibaca. Tulis seperti 01-05-2013.',
                'nik.digits' => str_starts_with((string) $data['nik'], 'ANGKA:')
                    ? 'NIK terbaca sebagai angka dan sudah dibulatkan Excel. Ubah format kolom NIK jadi Teks lalu ketik ulang.'
                    : 'NIK harus 16 angka!',
            ]));

            $k = $kelas->get($this->kunciKelas((string) $data['kelas']));
            if ($data['kelas'] !== null && $k === null) {
                $galat[] = "Kelas {$data['kelas']} tidak ditemukan atau sudah nonaktif. Tulis tingkat dan nama kelas seperti di siakad, misalnya VII A.";
            } elseif ($data['kelas'] === null) {
                $galat[] = 'Kelas harus diisi!';
            }
            $data['id_kelas'] = $k?->id_kelas;
            $data['kelas'] = $k ? trim(($k->tingkat?->nama_tingkat ?? '').' '.$k->nama_kelas) : $data['kelas'];

            foreach (['nisn' => 'NISN', 'nis' => 'NIS'] as $kolom => $nama) {
                $nilai = $data[$kolom];
                if ($nilai !== null && isset($dipakai[$kolom][$nilai])) {
                    $galat[] = "$nama sama dengan baris {$dipakai[$kolom][$nilai]}.";
                } elseif ($nilai !== null) {
                    $dipakai[$kolom][$nilai] = $b['no'];
                }
            }

            $b['data'] = $data;
            $b['galat'] = array_values(array_unique($galat));
        }

        return $baris;
    }

    private function periksaGuru(array $baris): array
    {
        $aturan = (new StoreGuruRequest)->rules();
        unset($aturan['foto']);
        // Tanpa cek DNS per baris: lambat dan butuh jaringan.
        $aturan['email'] = array_map(fn ($a) => is_string($a) && str_starts_with($a, 'email') ? 'email:rfc' : $a, $aturan['email']);
        $pesan = (new StoreGuruRequest)->messages();
        $dipakai = ['email' => [], 'nip' => [], 'nuptk' => []];

        foreach ($baris as &$b) {
            $data = $b['data'];
            $data['jenis_kelamin'] = $this->jenisKelamin($data['jenis_kelamin']);
            $data['tanggal_lahir'] = $this->tanggal($data['tanggal_lahir']);
            $data['email'] = $data['email'] !== null ? Str::lower($data['email']) : null;
            $galat = $this->validasi($data, array_merge($aturan, [
                'jenis_kelamin' => 'required|in:Laki Laki,Perempuan',
                'tanggal_lahir' => 'required|date',
            ]), array_merge($pesan, [
                'tanggal_lahir.date' => 'Tanggal lahir tidak bisa dibaca. Tulis seperti 17-08-1985.',
                'jenis_kelamin.in' => 'Jenis kelamin harus L atau P!',
                'nip.numeric' => str_starts_with((string) $data['nip'], 'ANGKA:')
                    ? 'NIP terbaca sebagai angka dan sudah dibulatkan Excel. Ubah format kolom NIP jadi Teks lalu ketik ulang.'
                    : 'NIP harus berupa angka!',
            ]));

            foreach (['email' => 'Email', 'nip' => 'NIP', 'nuptk' => 'NUPTK'] as $kolom => $nama) {
                $nilai = $data[$kolom];
                if ($nilai !== null && isset($dipakai[$kolom][$nilai])) {
                    $galat[] = "$nama sama dengan baris {$dipakai[$kolom][$nilai]}.";
                } elseif ($nilai !== null) {
                    $dipakai[$kolom][$nilai] = $b['no'];
                }
            }

            $b['data'] = $data;
            $b['galat'] = array_values(array_unique($galat));
        }

        return $baris;
    }

    /** @return list<string> */
    private function validasi(array $data, array $aturan, array $pesan): array
    {
        $aturan = array_intersect_key($aturan, $data);

        return Validator::make($data, $aturan, $pesan)->errors()->all();
    }

    private function kunciKelas(string $nama): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower($nama));
    }

    private function buatSiswa(array $d, string $password): array
    {
        $siswa = new Siswa;
        $siswa->fill(collect($d)->only(['nisn', 'nis', 'nik', 'tanggal_masuk', 'telepon_ortu', 'nama', 'jenis_kelamin', 'tempat_lahir',
            'tanggal_lahir', 'alamat', 'telepon', 'agama', 'nama_ayah', 'nama_ibu', 'id_kelas', 'email'])->all());
        $siswa->password = Hash::make($password);
        $siswa->harus_ganti_password = true;
        $siswa->foto = 'default.png';
        $siswa->save();

        return ['nama' => $siswa->nama, 'kelas' => $d['kelas'], 'login' => $siswa->nisn, 'password' => $password];
    }

    private function buatGuru(array $d, string $password): array
    {
        $guru = new Guru;
        $guru->fill(collect($d)->only(['nip', 'nuptk', 'nama_guru', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat',
            'telepon', 'agama', 'pendidikan', 'email'])->all());
        $guru->password = Hash::make($password);
        $guru->harus_ganti_password = true;
        $guru->save();

        return ['nama' => $guru->nama_guru, 'login' => $guru->email, 'password' => $password];
    }
}
