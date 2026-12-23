<?php

namespace App\Support;

/**
 * Isi halaman Pengaturan (admin): halaman yang jarang dibuka, dikelompokkan,
 * dengan satu kalimat penjelasan. Menu samping hanya menampilkan satu menu
 * Pengaturan, yang aktif di semua halaman ini.
 */
class MenuPengaturan
{
    /**
     * Kelompok => daftar [label, penjelasan, route, ikon, pola route].
     *
     * @return array<string, list<array{0: string, 1: string, 2: string, 3: string, 4: string}>>
     */
    public static function kelompok(): array
    {
        $kelompok = [
            'Sekolah' => [
                ['Persiapan Sekolah', 'Langkah awal untuk sekolah baru', 'persiapan.index', 'icon-[lucide--list-checks]', 'persiapan.*'],
                ['Identitas Sekolah', 'Nama, logo, warna, dan kepala sekolah', 'sekolah.edit', 'icon-[lucide--building-2]', 'sekolah.*'],
                ['Modul', 'Fitur yang dipakai sekolah', 'modul.edit', 'icon-[lucide--blocks]', 'modul.*'],
                ['Langganan', 'Masa aktif dan tagihan Siakad', 'langganan.show', 'icon-[lucide--receipt-text]', 'langganan.*'],
            ],
            'Akademik' => [
                ['Tahun Ajaran', 'Sebelumnya bernama Kurikulum', 'kurikulum.index', 'icon-[lucide--layers]', 'kurikulum.*'],
                ['Tingkat', 'Tingkat kelas di sekolah', 'tingkat.index', 'icon-[lucide--chart-no-axes-column]', 'tingkat.*'],
                ['Penilaian', 'Kriteria, bobot, dan predikat', 'penilaian.edit', 'icon-[lucide--sliders-horizontal]', 'penilaian.*'],
                ['Tampilan Rapor', 'Isi, kertas, dan tanda tangan', 'pengaturan-rapor.edit', 'icon-[lucide--file-cog]', 'pengaturan-rapor.*'],
            ],
            'Keuangan' => [
                ['Jenis Tagihan', 'SPP, daftar ulang, dan bendahara', 'keuangan.jenis.index', 'icon-[lucide--tags]', 'keuangan.jenis.*'],
            ],
            'Data & akses' => [
                ['Impor Excel', 'Juga ada di halaman Siswa dan Guru', 'impor.index', 'icon-[lucide--file-spreadsheet]', 'impor.*'],
                ['Admin', 'Akun yang mengelola sekolah', 'admin.index', 'icon-[lucide--shield-user]', 'admin.*'],
                ['Log Akses Data', 'Siapa membuka data siswa', 'log-akses.index', 'icon-[lucide--scroll-text]', 'log-akses.*'],
                ['Catatan Perubahan', 'Yang baru di Siakad', 'catatan-perubahan', 'icon-[lucide--sparkles]', 'catatan-perubahan'],
            ],
        ];
        if (! ModulSekolah::untuk()->pakai('keuangan')) {
            unset($kelompok['Keuangan']);
        }

        return $kelompok;
    }

    /** Pola nama route yang menandai menu Pengaturan. @return list<string> */
    public static function polaRoute(): array
    {
        return ['pengaturan.index', ...collect(self::kelompok())->flatten(1)->pluck(4)->all()];
    }
}
