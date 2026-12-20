<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Kelas seorang siswa di satu semester (kurikulum). Satu baris per siswa per
 * semester (unique id_siswa + id_kuri).
 *
 * Label (nama kelas, tingkat, wali, tahun ajaran, semester) dibekukan saat
 * semester itu lewat. Selama masih kosong, label diambil dari data kelas dan
 * kurikulum sekarang.
 *
 * status: aktif (semester yang sedang berjalan untuk siswa ini) atau selesai.
 * sumber: input (dicatat aplikasi), migrasi (diisi siakad:riwayat dari data
 * semester berjalan), migrasi_perkiraan (diisi siakad:riwayat untuk semester
 * lalu; labelnya dari data sekarang, jadi bisa berbeda dari aslinya).
 *
 * dikunci_at: rapot semester itu dikunci (lihat App\Services\KunciRapot).
 * dibuka_at: admin membuka kuncinya untuk koreksi; tidak ikut dikunci lagi
 * oleh siakad:kunci-rapot sampai dikunci lagi oleh admin.
 */
class RiwayatKelas extends Model
{
    use MilikSekolah;

    protected $table = 'riwayat_kelas';

    protected $fillable = [
        'id_siswa', 'id_kuri', 'id_kelas', 'nama_kelas', 'nama_tingkat', 'id_wali', 'nama_wali',
        'tahun_ajaran', 'semester', 'status', 'sumber',
    ];

    protected $casts = [
        'dikunci_at' => 'datetime',
        'dibuka_at' => 'datetime',
    ];

    public const AKTIF = 'aktif';
    public const SELESAI = 'selesai';

    public function terkunci(): bool
    {
        return $this->dikunci_at !== null;
    }

    public function dibuka(): bool
    {
        return $this->dikunci_at === null && $this->dibuka_at !== null;
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    public function kurikulum()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kuri', 'id_kuri');
    }

    public function namaKelas(): ?string
    {
        return $this->nama_kelas ?? $this->kelas?->nama_kelas;
    }

    public function namaTingkat(): ?string
    {
        return $this->nama_tingkat ?? $this->kelas?->tingkat?->nama_tingkat;
    }

    public function namaWali(): ?string
    {
        return $this->nama_wali ?? $this->kelas?->guru?->nama_guru;
    }

    public function tahunAjaran(): ?string
    {
        return $this->tahun_ajaran ?? $this->kurikulum?->tahun_ajaran;
    }

    public function namaSemester(): ?string
    {
        return $this->semester ?? $this->kurikulum?->semester;
    }

    /**
     * Label dari data sekarang, untuk dibekukan.
     *
     * @return array<string, string|null>
     */
    public function labelSekarang(): array
    {
        $kelas = Kelas::with('tingkat', 'guru')->find($this->id_kelas);
        $kurikulum = Kurikulum::find($this->id_kuri);

        return [
            'nama_kelas' => $kelas?->nama_kelas,
            'nama_tingkat' => $kelas?->tingkat?->nama_tingkat,
            'id_wali' => $kelas?->id_wali,
            'nama_wali' => $kelas?->guru?->nama_guru,
            'tahun_ajaran' => $kurikulum?->tahun_ajaran,
            'semester' => $kurikulum?->semester,
        ];
    }

    /**
     * Bekukan label yang masih kosong dengan data sekarang.
     */
    public function bekukanLabel(): void
    {
        foreach ($this->labelSekarang() as $kolom => $nilai) {
            if ($this->{$kolom} === null) {
                $this->{$kolom} = $nilai;
            }
        }
    }

    /**
     * Catat kelas siswa di semester kelasnya sekarang. Baris semester lain yang
     * masih aktif ditandai selesai dan labelnya dibekukan.
     */
    public static function catatSekarang(Siswa $siswa): ?self
    {
        $idKuri = Kelas::whereKey($siswa->id_kelas)->value('id_kuri');
        if ($idKuri === null) {
            return null;
        }

        $riwayat = static::firstOrNew(['id_siswa' => $siswa->id_siswa, 'id_kuri' => $idKuri]);
        if ($riwayat->exists && $riwayat->dikunci_at !== null) {
            return $riwayat;
        }

        if (! $riwayat->exists || $riwayat->id_kelas !== $siswa->id_kelas) {
            // Semester berjalan: label diambil dari data sekarang.
            $riwayat->fill(array_fill_keys(array_keys($riwayat->labelSekarang()), null));
        }
        $riwayat->id_kelas = $siswa->id_kelas;
        $riwayat->status = self::AKTIF;
        $riwayat->save();

        static::where('id_siswa', $siswa->id_siswa)
            ->where('id_kuri', '!=', $idKuri)
            ->where('status', self::AKTIF)
            ->get()
            ->each(fn (self $lama) => $lama->tutup());

        return $riwayat;
    }

    /**
     * Pastikan siswa tercatat di kelas ini pada semester yang sudah lewat, lalu
     * tandai selesai dan bekukan labelnya. Kalau sudah tercatat di kelas lain
     * untuk semester itu, kelasnya tidak diubah.
     */
    public static function tutupSemester(string $idSiswa, ?string $idKelas, ?string $idKuri): void
    {
        if ($idKelas === null || $idKuri === null) {
            return;
        }

        $riwayat = static::firstOrNew(['id_siswa' => $idSiswa, 'id_kuri' => $idKuri]);
        if (! $riwayat->exists) {
            $riwayat->id_kelas = $idKelas;
        }
        $riwayat->tutup();
    }

    public function tutup(): void
    {
        $this->bekukanLabel();
        $this->status = self::SELESAI;
        $this->save();
    }
}
