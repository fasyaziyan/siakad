<?php

namespace App\Support;

use App\Models\Sekolah;

/**
 * Bentuk rapor satu sekolah, dari sekolah.pengaturan['rapor']:
 *
 * - komponen: bagian rapor yang dipakai sekolah (kokurikuler,
 *   ekstrakurikuler, ketidakhadiran, catatan wali kelas, tanda tangan orang
 *   tua). Yang dimatikan tidak tampil di halaman rapor maupun cetakannya.
 * - kolom: kolom tambahan tabel intrakurikuler di cetak rapor (kriteria dan
 *   predikat). Bawaannya mati, sesuai format Kurikulum Merdeka.
 * - kertas: ukuran kertas cetak rapor, A4 atau F4.
 * - tempat: kota atau tempat di atas tanda tangan rapor, misalnya "Kediri".
 * - akses_lulus: berapa bulan setelah lulus atau keluar siswa dan orang
 *   tuanya masih bisa membuka rapor yang sudah terbit (lihat AksesLulus).
 *
 * Kop, kepala sekolah dan NIP-nya diatur di Identitas Sekolah. Sekolah yang
 * belum mengatur rapor memakai BAWAAN, yang sama dengan rapor sebelumnya.
 */
final class PengaturanRapor
{
    public const KOMPONEN = [
        'kokurikuler' => 'Kokurikuler',
        'ekskul' => 'Ekstrakurikuler',
        'presensi' => 'Ketidakhadiran',
        'catatan_wali' => 'Catatan wali kelas',
        'ttd_ortu' => 'Tanda tangan orang tua/wali',
    ];

    public const KOLOM = [
        'kriteria' => 'Kriteria',
        'predikat' => 'Predikat',
    ];

    /** Ukuran kertas DomPDF: A4, dan F4 (215 x 330 mm) dalam point. */
    public const KERTAS = [
        'a4' => 'A4 (210 x 297 mm)',
        'f4' => 'F4/Folio (215 x 330 mm)',
    ];

    /** Pilihan lama akses rapor setelah lulus atau keluar, dalam bulan. */
    public const AKSES_LULUS = [
        0 => 'Tidak bisa dibuka lagi',
        6 => '6 bulan',
        12 => '1 tahun',
        24 => '2 tahun',
        36 => '3 tahun',
    ];

    public const BAWAAN = [
        'komponen' => ['kokurikuler' => true, 'ekskul' => true, 'presensi' => true, 'catatan_wali' => true, 'ttd_ortu' => true],
        'kolom' => ['kriteria' => false, 'predikat' => false],
        'kertas' => 'a4',
        'tempat' => null,
        'akses_lulus' => 12,
    ];

    private function __construct(private readonly array $data)
    {
    }

    /** Pengaturan rapor sekolah itu; tanpa sekolah: sekolah aktif. */
    public static function untuk(?Sekolah $sekolah = null): self
    {
        $sekolah ??= SekolahAktif::get();

        return self::dari($sekolah?->pengaturan['rapor'] ?? []);
    }

    /** Dari isian tersimpan; kunci yang tidak ada diisi bawaan. */
    public static function dari(array $data): self
    {
        $saring = fn (string $kunci) => array_map('boolval', array_merge(
            self::BAWAAN[$kunci],
            array_intersect_key((array) ($data[$kunci] ?? []), self::BAWAAN[$kunci]),
        ));
        $tempat = trim((string) ($data['tempat'] ?? ''));

        return new self([
            'komponen' => $saring('komponen'),
            'kolom' => $saring('kolom'),
            'kertas' => array_key_exists($data['kertas'] ?? null, self::KERTAS) ? $data['kertas'] : self::BAWAAN['kertas'],
            'tempat' => $tempat === '' ? null : $tempat,
            'akses_lulus' => array_key_exists((int) ($data['akses_lulus'] ?? -1), self::AKSES_LULUS)
                ? (int) $data['akses_lulus'] : self::BAWAAN['akses_lulus'],
        ]);
    }

    /** Komponen rapor dipakai sekolah ini. */
    public function pakai(string $komponen): bool
    {
        return $this->data['komponen'][$komponen] ?? false;
    }

    /** Kolom tambahan tabel intrakurikuler di cetak rapor. */
    public function kolom(string $kolom): bool
    {
        return $this->data['kolom'][$kolom] ?? false;
    }

    public function kertas(): string
    {
        return $this->data['kertas'];
    }

    /** Ukuran kertas untuk DomPDF: nama ukuran, atau [0, 0, lebar, tinggi] dalam point. */
    public function ukuranPdf(): string|array
    {
        return match ($this->data['kertas']) {
            'f4' => [0, 0, 609.45, 935.43],
            default => 'a4',
        };
    }

    public function tempat(): ?string
    {
        return $this->data['tempat'];
    }

    /** Bulan siswa lulus atau keluar masih bisa membuka rapornya; 0 = tidak bisa. */
    public function aksesLulus(): int
    {
        return $this->data['akses_lulus'];
    }

    /**
     * Huruf bagian rapor setelah A. Intrakurikuler, mengikuti komponen yang
     * dipakai: kokurikuler B dan ekstrakurikuler C, atau ekstrakurikuler B
     * kalau kokurikuler dimatikan.
     *
     * @return array<string, string>
     */
    public function hurufBagian(): array
    {
        $huruf = 'B';
        $hasil = [];
        foreach (['kokurikuler', 'ekskul', 'presensi', 'catatan_wali'] as $komponen) {
            if ($this->pakai($komponen)) {
                $hasil[$komponen] = $huruf++;
            }
        }

        return $hasil;
    }

    /**
     * Isian catatan rapot yang boleh disimpan: catatan wali dan
     * ketidakhadiran yang komponennya dimatikan tidak ikut, supaya isian
     * lama tidak terhapus oleh form yang tidak menampilkannya.
     *
     * @param  array<string, mixed>  $catatan
     * @return array<string, mixed>
     */
    public function saringCatatan(array $catatan): array
    {
        if (! $this->pakai('catatan_wali')) {
            unset($catatan['keterangan']);
        }
        if (! $this->pakai('presensi')) {
            unset($catatan['sakit'], $catatan['izin'], $catatan['alpa']);
        }

        return $catatan;
    }

    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Simpan pengaturan rapor sekolah. Kunci yang tidak dikirim tetap seperti
     * yang tersimpan.
     */
    public static function simpan(Sekolah $sekolah, array $data): self
    {
        $pengaturan = $sekolah->pengaturan ?? [];
        $lama = self::dari($pengaturan['rapor'] ?? [])->toArray();
        foreach (['komponen', 'kolom'] as $kunci) {
            if (isset($data[$kunci])) {
                $data[$kunci] = array_merge($lama[$kunci], array_intersect_key($data[$kunci], $lama[$kunci]));
            }
        }
        $baru = self::dari(array_merge($lama, $data));

        $pengaturan['rapor'] = $baru->toArray();
        $sekolah->forceFill(['pengaturan' => $pengaturan])->save();

        return $baru;
    }
}
