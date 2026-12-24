<?php

namespace App\Services\ERapor;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;
use ZipArchive;

/**
 * Format import nilai rapor yang diunduh guru dari e-Rapor (.xlsx atau .xls).
 *
 * Yang dikenali: judul kolom NISN, NAMA SISWA dan NILAI RAPOR, satu kolom per
 * tujuan pembelajaran (TP.11210, ...) yang diisi T atau R, dan daftar teks TP
 * di bagian KETERANGAN. Susunannya mengikuti gambar di Panduan e-Rapor SLB
 * 2025.1 halaman 148. Posisi baris dan kolom dicari dari judulnya, bukan
 * ditulis tetap, karena kolom tersembunyinya bisa berbeda.
 *
 * File selalu diisi di tempat: hanya sel nilai dan T/R yang ditulis. Kolom
 * tersembunyi, rumus validasi dan kode TP milik e-Rapor tidak disentuh.
 */
class FormatNilai
{
    /** Isi .xlsx setelah dibuka (byte). Format satu kelas jauh di bawah ini. */
    private const MAKS_ISI = 10 * 1024 * 1024;

    private const MAKS_BARIS = 500;

    private const MAKS_KOLOM = 200;

    /**
     * @param  array<string, array{kolom: string, teks: string}>  $tp  kode TP => kolom dan teksnya
     * @param  list<array{baris: int, nisn: string, nama: string}>  $siswa
     */
    private function __construct(
        private readonly Spreadsheet $buku,
        private readonly Worksheet $sheet,
        private readonly string $jenis,
        private readonly string $kolomNilai,
        public readonly string $judul,
        public readonly array $tp,
        public readonly array $siswa,
    ) {
    }

    /** @throws FormatTidakDikenal */
    public static function buka(string $path): self
    {
        try {
            $jenis = IOFactory::identify($path, [IOFactory::READER_XLSX, IOFactory::READER_XLS]);
            if ($jenis === IOFactory::READER_XLSX) {
                self::cekUkuran($path);
            }
            $buku = IOFactory::createReader($jenis)->load($path);
        } catch (FormatTidakDikenal $e) {
            throw $e;
        } catch (Throwable) {
            throw new FormatTidakDikenal('File tidak bisa dibaca. Unggah file Excel yang diunduh dari e-Rapor.');
        }

        $adaDeskripsi = false;
        foreach ($buku->getAllSheets() as $sheet) {
            $kepala = self::cariKepala($sheet);
            if ($kepala === null) {
                continue;
            }
            $tp = self::cariTp($sheet, $kepala['baris']);
            if ($tp === []) {
                $adaDeskripsi = $adaDeskripsi || $kepala['deskripsi'];
                if ($kepala['deskripsi']) {
                    continue;
                }
            }
            $siswa = self::cariSiswa($sheet, $kepala);
            if ($siswa === []) {
                throw new FormatTidakDikenal('Tidak ada siswa di file ini. Unduh format nilai kelasnya lagi dari e-Rapor.');
            }

            return new self($buku, $sheet, $jenis, $kepala['nilai'], self::teks($sheet, 'A1'), $tp, $siswa);
        }

        throw new FormatTidakDikenal($adaDeskripsi
            ? 'Format ini memakai kolom teks capaian tertinggi dan terendah, yang belum didukung. Yang didukung adalah format dengan kolom T/R per tujuan pembelajaran.'
            : 'Kolom NISN dan NILAI RAPOR tidak ditemukan. Unggah format nilai rapor yang diunduh dari menu Import Nilai Rapor di e-Rapor.');
    }

    /** Ekstensi file asli, juga dipakai file hasilnya. */
    public function ekstensi(): string
    {
        return $this->jenis === IOFactory::READER_XLS ? 'xls' : 'xlsx';
    }

    public function isiNilai(int $baris, int $nilai): void
    {
        $this->sheet->setCellValue($this->kolomNilai.$baris, $nilai);
    }

    /** @param  'T'|'R'  $tanda */
    public function isiTanda(int $baris, string $kodeTp, string $tanda): void
    {
        $this->sheet->setCellValue($this->tp[$kodeTp]['kolom'].$baris, $tanda);
    }

    /** Simpan ke $path dengan jenis file yang sama. */
    public function simpan(string $path): void
    {
        IOFactory::createWriter($this->buku, $this->jenis)->save($path);
        $this->buku->disconnectWorksheets();
    }

    /** Teks untuk dibandingkan: huruf kecil, tanpa tanda baca, spasi tunggal. */
    public static function normal(string $teks): string
    {
        return (string) Str::of($teks)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish();
    }

    /** Tolak file kecil yang isinya sangat besar sebelum dimuat ke memori. */
    private static function cekUkuran(string $path): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new FormatTidakDikenal('File tidak bisa dibaca. Unggah file Excel yang diunduh dari e-Rapor.');
        }
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += $zip->statIndex($i)['size'] ?? 0;
        }
        $zip->close();
        if ($total > self::MAKS_ISI) {
            throw new FormatTidakDikenal('Isi file terlalu besar untuk format nilai satu kelas.');
        }
    }

    /** @return array{baris: int, nisn: string, nama: ?string, nilai: string, deskripsi: bool}|null */
    private static function cariKepala(Worksheet $sheet): ?array
    {
        for ($baris = 1; $baris <= min(15, $sheet->getHighestDataRow()); $baris++) {
            $kolom = ['nisn' => null, 'nama' => null, 'nilai' => null];
            $deskripsi = false;
            foreach (self::kolom($sheet) as $k) {
                $judul = self::normal(self::teks($sheet, $k.$baris));
                match (true) {
                    $judul === 'nisn' => $kolom['nisn'] ??= $k,
                    in_array($judul, ['nama', 'nama siswa', 'nama peserta didik'], true) => $kolom['nama'] ??= $k,
                    in_array($judul, ['nilai rapor', 'nilai akhir', 'nilai akhir rapor'], true) => $kolom['nilai'] ??= $k,
                    str_contains($judul, 'capaian') || str_contains($judul, 'deskripsi') => $deskripsi = true,
                    default => null,
                };
            }
            if ($kolom['nisn'] !== null && $kolom['nilai'] !== null) {
                return ['baris' => $baris, 'deskripsi' => $deskripsi] + $kolom;
            }
        }

        return null;
    }

    /**
     * Kolom TP di baris judul atau beberapa baris di bawahnya, dengan teks dari
     * daftar KETERANGAN ("> TP.11210 : mengidentifikasi ...").
     *
     * @return array<string, array{kolom: string, teks: string}>
     */
    private static function cariTp(Worksheet $sheet, int $kepala): array
    {
        $tp = [];
        for ($baris = $kepala; $baris <= $kepala + 5 && $tp === []; $baris++) {
            foreach (self::kolom($sheet) as $k) {
                if (preg_match('/^TP\W*(\d+)$/i', self::teks($sheet, $k.$baris), $cocok)) {
                    $tp['TP.'.$cocok[1]] ??= ['kolom' => $k, 'teks' => ''];
                }
            }
        }

        if ($tp !== []) {
            for ($baris = $kepala + 1; $baris <= self::barisAkhir($sheet); $baris++) {
                foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $k) {
                    if (preg_match('/^\W*TP\W*(\d+)\s*[:=]\s*(.+)$/isu', self::teks($sheet, $k.$baris), $cocok) && isset($tp['TP.'.$cocok[1]])) {
                        $tp['TP.'.$cocok[1]]['teks'] = trim($cocok[2]);
                    }
                }
            }
        }

        return $tp;
    }

    /** @return list<array{baris: int, nisn: string, nama: string}> */
    private static function cariSiswa(Worksheet $sheet, array $kepala): array
    {
        $siswa = [];
        for ($baris = $kepala['baris'] + 1; $baris <= self::barisAkhir($sheet); $baris++) {
            if (str_starts_with(self::normal(self::teks($sheet, 'A'.$baris)), 'keterangan')) {
                break;
            }
            $nisn = self::teks($sheet, $kepala['nisn'].$baris);
            if (! preg_match('/^\d{5,10}$/', $nisn)) {
                continue;
            }
            $siswa[] = [
                'baris' => $baris,
                // Excel membuang nol di depan NISN yang tersimpan sebagai angka.
                'nisn' => str_pad($nisn, 10, '0', STR_PAD_LEFT),
                'nama' => $kepala['nama'] === null ? '' : self::teks($sheet, $kepala['nama'].$baris),
            ];
        }

        return $siswa;
    }

    /** @return list<string> */
    private static function kolom(Worksheet $sheet): array
    {
        $akhir = min(self::MAKS_KOLOM, Coordinate::columnIndexFromString($sheet->getHighestDataColumn()));

        return array_map(fn (int $i) => Coordinate::stringFromColumnIndex($i), range(1, $akhir));
    }

    private static function barisAkhir(Worksheet $sheet): int
    {
        return min(self::MAKS_BARIS, $sheet->getHighestDataRow());
    }

    private static function teks(Worksheet $sheet, string $sel): string
    {
        if (! $sheet->cellExists($sel)) {
            return '';
        }
        $isi = $sheet->getCell($sel)->getValue();

        return trim($isi instanceof RichText ? $isi->getPlainText() : (is_scalar($isi) ? (string) $isi : ''));
    }
}
