<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Tebakan kode singkat, kelompok dan urutan mata pelajaran dari namanya.
 * Dipakai saat mapel lama dipindah ke katalog (migration master mapel) dan
 * saat admin menambah mata pelajaran tanpa mengisi kode. Semua hasilnya
 * bisa diubah admin di halaman Mata Pelajaran.
 */
class KatalogMapel
{
    /** Nama yang sudah dinormalkan => [kode, kelompok]. */
    public const DIKENAL = [
        'pendidikan agama dan budi pekerti' => ['PABP', 'agama'],
        'pendidikan agama islam' => ['PAI', 'agama'],
        'pendidikan agama islam dan budi pekerti' => ['PAI', 'agama'],
        'al quran hadis' => ['QH', 'agama'],
        'al quran hadits' => ['QH', 'agama'],
        'alquran hadis' => ['QH', 'agama'],
        'alquran hadits' => ['QH', 'agama'],
        'quran hadis' => ['QH', 'agama'],
        'akidah akhlak' => ['AA', 'agama'],
        'aqidah akhlak' => ['AA', 'agama'],
        'fikih' => ['FIK', 'agama'],
        'fiqih' => ['FIK', 'agama'],
        'fiqh' => ['FIK', 'agama'],
        'sejarah kebudayaan islam' => ['SKI', 'agama'],
        'ski' => ['SKI', 'agama'],
        'bahasa arab' => ['BAR', 'agama'],
        'pendidikan pancasila' => ['PP', 'umum'],
        'pendidikan pancasila dan kewarganegaraan' => ['PKN', 'umum'],
        'ppkn' => ['PKN', 'umum'],
        'pkn' => ['PKN', 'umum'],
        'bahasa indonesia' => ['BIND', 'umum'],
        'matematika' => ['MTK', 'umum'],
        'ilmu pengetahuan alam' => ['IPA', 'umum'],
        'ipa' => ['IPA', 'umum'],
        'ilmu pengetahuan sosial' => ['IPS', 'umum'],
        'ips' => ['IPS', 'umum'],
        'ilmu pengetahuan alam dan sosial' => ['IPAS', 'umum'],
        'ipas' => ['IPAS', 'umum'],
        'bahasa inggris' => ['BING', 'umum'],
        'fisika' => ['FIS', 'umum'],
        'kimia' => ['KIM', 'umum'],
        'biologi' => ['BIO', 'umum'],
        'sejarah' => ['SEJ', 'umum'],
        'sejarah indonesia' => ['SEJ', 'umum'],
        'geografi' => ['GEO', 'umum'],
        'ekonomi' => ['EKO', 'umum'],
        'sosiologi' => ['SOS', 'umum'],
        'pendidikan jasmani olahraga dan kesehatan' => ['PJOK', 'umum'],
        'penjaskes' => ['PJOK', 'umum'],
        'pjok' => ['PJOK', 'umum'],
        'seni budaya' => ['SBD', 'umum'],
        'seni dan budaya' => ['SBD', 'umum'],
        'seni budaya dan prakarya' => ['SBDP', 'umum'],
        'prakarya' => ['PRK', 'umum'],
        'informatika' => ['INF', 'umum'],
        'teknologi informasi dan komunikasi' => ['TIK', 'umum'],
        'tik' => ['TIK', 'umum'],
        'bahasa jawa' => ['BJW', 'mulok'],
        'bahasa daerah' => ['BDR', 'mulok'],
        'koding dan kecerdasan artifisial' => ['KKA', 'pilihan'],
    ];

    /** Urutan bawaan di rapor menurut kode. Kode lain menyusul di belakang. */
    public const URUTAN = [
        'PABP', 'PAI', 'QH', 'AA', 'FIK', 'SKI', 'BAR', 'PP', 'PKN', 'BIND', 'MTK', 'IPA', 'FIS', 'KIM', 'BIO',
        'IPS', 'SEJ', 'GEO', 'EKO', 'SOS', 'IPAS', 'BING', 'PJOK', 'SBD', 'SBDP', 'PRK', 'INF', 'TIK', 'KKA', 'BJW', 'BDR',
    ];

    /**
     * Mata pelajaran bawaan untuk sekolah baru menurut jenjang dan naungan
     * (struktur Kurikulum Merdeka). Hanya usulan awal: admin bisa
     * mengubah, menonaktifkan atau menambah sendiri.
     *
     * @return list<string>
     */
    public static function bawaan(string $jenjang, string $naungan): array
    {
        $agama = $naungan === 'kemenag'
            ? ["Al-Qur'an Hadis", 'Akidah Akhlak', 'Fikih', 'Sejarah Kebudayaan Islam', 'Bahasa Arab']
            : ['Pendidikan Agama dan Budi Pekerti'];
        $mulok = ['Bahasa Daerah'];

        $umum = match ($jenjang) {
            'sd' => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'Ilmu Pengetahuan Alam dan Sosial', 'Bahasa Inggris',
                'Pendidikan Jasmani, Olahraga dan Kesehatan', 'Seni Budaya'],
            'smp' => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'Ilmu Pengetahuan Alam', 'Ilmu Pengetahuan Sosial',
                'Bahasa Inggris', 'Pendidikan Jasmani, Olahraga dan Kesehatan', 'Informatika', 'Seni Budaya', 'Prakarya'],
            'sma' => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'Fisika', 'Kimia', 'Biologi', 'Sejarah', 'Geografi',
                'Ekonomi', 'Sosiologi', 'Bahasa Inggris', 'Pendidikan Jasmani, Olahraga dan Kesehatan', 'Informatika', 'Seni Budaya'],
            default => ['Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika', 'Sejarah', 'Bahasa Inggris',
                'Pendidikan Jasmani, Olahraga dan Kesehatan', 'Informatika', 'Seni Budaya'],
        };

        return array_merge($agama, $umum, $mulok);
    }

    /** Tingkat kelas menurut jenjang. @return list<string> */
    public static function tingkat(string $jenjang): array
    {
        return match ($jenjang) {
            'sd' => ['I', 'II', 'III', 'IV', 'V', 'VI'],
            'smp' => ['VII', 'VIII', 'IX'],
            default => ['X', 'XI', 'XII'],
        };
    }

    /** Bentuk nama untuk dibandingkan: huruf kecil, tanpa tanda baca, spasi tunggal. */
    public static function normal(string $nama): string
    {
        $nama = Str::of($nama)->ascii()->lower()->remove(["'", '`'])->replace(['&'], ' dan ')->replaceMatches('/[^a-z0-9]+/', ' ')->squish();

        return (string) $nama;
    }

    /** @return array{0: string, 1: string} [kode, kelompok] */
    public static function tebak(string $nama): array
    {
        $normal = self::normal($nama);
        if (isset(self::DIKENAL[$normal])) {
            return self::DIKENAL[$normal];
        }

        $kelompok = match (true) {
            str_contains($normal, 'agama') => 'agama',
            str_contains($normal, 'daerah'), str_contains($normal, 'muatan lokal'), str_contains($normal, 'jawa') => 'mulok',
            default => 'umum',
        };

        $kata = array_values(array_filter(explode(' ', $normal), fn ($k) => ! in_array($k, ['dan', 'dengan', 'untuk'], true)));
        $kode = count($kata) >= 2
            ? implode('', array_map(fn ($k) => $k[0], array_slice($kata, 0, 5)))
            : substr($kata[0] ?? 'mp', 0, 4);

        return [strtoupper($kode), $kelompok];
    }

    /** Urutan bawaan untuk kode ini (kelipatan 10, supaya mudah disisipi). */
    public static function urutan(string $kode): int
    {
        $posisi = array_search($kode, self::URUTAN, true);

        return $posisi === false ? 900 : ($posisi + 1) * 10;
    }

    /**
     * Kode yang belum dipakai: $kode, lalu $kode2, $kode3, dst.
     *
     * @param  array<string, mixed>  $terpakai  kode huruf besar => apa saja
     */
    public static function kodeUnik(string $kode, array $terpakai): string
    {
        $kode = substr(strtoupper($kode), 0, 18) ?: 'MP';
        $hasil = $kode;
        for ($i = 2; isset($terpakai[$hasil]); $i++) {
            $hasil = $kode.$i;
        }

        return $hasil;
    }
}
