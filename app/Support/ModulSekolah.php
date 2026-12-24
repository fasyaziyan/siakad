<?php

namespace App\Support;

use App\Models\Sekolah;

/**
 * Modul tambahan yang dinyalakan satu sekolah, dari
 * sekolah.pengaturan['modul']. Modul yang mati tidak muncul di menu dan
 * halamannya membalas 404, tapi datanya tetap tersimpan.
 *
 * - presensi: presensi harian per siswa. Rekap sakit, izin dan alpa
 *   semester berjalan mengisi rapor; wali tidak mengetik angkanya lagi.
 * - pengumuman: pengumuman dan agenda sekolah di dashboard guru dan siswa.
 * - ortu: akun orang tua (login nomor HP) untuk rapor, presensi dan
 *   pengumuman anaknya.
 * - keuangan: tagihan SPP dan iuran siswa, pembayaran dengan kuitansi, dan
 *   tunggakan per kelas.
 * - tabungan: setoran dan penarikan tabungan siswa dengan bukti.
 * - notifikasi: notifikasi orang tua (rapor terbit, alpa, tagihan, pengumuman) di halaman
 *   orang tua, di HP (web push) dan lewat email. Hanya berlaku kalau modul ortu juga nyala.
 *
 * Semua modul bawaannya mati, supaya sekolah yang sudah berjalan tidak
 * berubah sampai admin menyalakannya. Modul yang bisa dinyalakan mengikuti
 * paket langganan sekolah (lihat Paket).
 */
final class ModulSekolah
{
    public const MODUL = [
        'presensi' => 'Presensi harian',
        'pengumuman' => 'Pengumuman dan agenda',
        'ortu' => 'Akun orang tua',
        'keuangan' => 'Keuangan siswa',
        'tabungan' => 'Tabungan siswa',
        'notifikasi' => 'Notifikasi orang tua',
    ];

    public const KETERANGAN = [
        'presensi' => 'Wali kelas, guru piket atau admin mengisi hadir, sakit, izin dan alpa setiap hari. Angka ketidakhadiran di rapor dihitung dari presensi, tidak diketik lagi oleh wali.',
        'pengumuman' => 'Admin menulis pengumuman untuk guru, siswa atau orang tua, untuk semua kelas atau satu kelas. Pengumuman dengan tanggal kegiatan juga tampil sebagai agenda.',
        'ortu' => 'Orang tua login dengan nomor HP untuk melihat rapor anak yang sudah terbit, presensi dan pengumuman. Satu akun bisa untuk beberapa anak.',
        'keuangan' => 'Admin membuat jenis tagihan (SPP, daftar ulang, seragam), menerbitkannya per kelas atau per siswa, lalu mencatat pembayaran tunai atau transfer dengan kuitansi. Tunggakan tampil per kelas.',
        'tabungan' => 'Admin atau guru bendahara mencatat setoran dan penarikan tabungan siswa dengan bukti. Siswa dan orang tua melihat saldo dan riwayatnya.',
        'notifikasi' => 'Orang tua diberi tahu saat rapor anaknya terbit, anaknya alpa, ada pengumuman untuk orang tua, dan tagihan baru terbit atau mendekati dan lewat jatuh tempo (kalau modul keuangan nyala). Notifikasi tampil di halaman orang tua, muncul di HP orang tua yang menyalakannya, dan dikirim ke email orang tua yang sudah mengonfirmasi emailnya.',
    ];

    private function __construct(private readonly array $data)
    {
    }

    /**
     * Modul yang berlaku di sekolah itu; tanpa sekolah: sekolah aktif. Modul di
     * luar paket langganannya mati, tapi pilihannya tetap tersimpan.
     */
    public static function untuk(?Sekolah $sekolah = null): self
    {
        $sekolah ??= SekolahAktif::get();

        return self::dari(array_filter(
            $sekolah?->pengaturan['modul'] ?? [],
            fn (string $modul) => Paket::termasuk($modul, $sekolah),
            ARRAY_FILTER_USE_KEY,
        ));
    }

    public static function dari(array $data): self
    {
        $hasil = [];
        foreach (array_keys(self::MODUL) as $modul) {
            $hasil[$modul] = (bool) ($data[$modul] ?? false);
        }

        return new self($hasil);
    }

    public static function nyala(string $modul, ?Sekolah $sekolah = null): bool
    {
        return self::untuk($sekolah)->pakai($modul);
    }

    public function pakai(string $modul): bool
    {
        return $this->data[$modul] ?? false;
    }

    public function toArray(): array
    {
        return $this->data;
    }

    /** Simpan modul sekolah. Modul yang tidak dikirim tetap seperti yang tersimpan. */
    public static function simpan(Sekolah $sekolah, array $data): self
    {
        $pengaturan = $sekolah->pengaturan ?? [];
        $baru = self::dari(array_merge(
            self::dari($pengaturan['modul'] ?? [])->toArray(),
            array_intersect_key($data, self::MODUL),
        ));

        $pengaturan['modul'] = $baru->toArray();
        $sekolah->forceFill(['pengaturan' => $pengaturan])->save();

        return $baru;
    }
}
