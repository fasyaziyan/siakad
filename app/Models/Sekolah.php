<?php

namespace App\Models;

use App\Support\TampilanSekolah;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu sekolah klien siakad. Semua data sekolah (guru, siswa, kelas, nilai,
 * rapot, admin, dst.) menyimpan sekolah_id dan hanya terlihat di sekolahnya
 * sendiri (lihat App\Models\Concerns\MilikSekolah).
 *
 * Sekolah dibuka dari subdomain {slug}.{SIAKAD_DOMAIN}, dari domain sendiri
 * (kolom domain), atau sebagai sekolah bawaan (lihat config/siakad.php).
 */
class Sekolah extends Model
{
    protected $table = 'sekolah';

    protected $fillable = [
        'slug', 'domain', 'nama', 'npsn', 'jenjang', 'naungan', 'instansi_induk', 'yayasan',
        'alamat', 'telepon', 'email', 'kepala_sekolah', 'nip_kepala_sekolah', 'aktif',
        'langganan_sampai', 'paket', 'zona_waktu',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'pengaturan' => 'array',
        'langganan_sampai' => 'date',
    ];

    public const JENJANG = [
        'sd' => 'SD/MI',
        'smp' => 'SMP/MTs',
        'sma' => 'SMA/MA',
        'smk' => 'SMK/MAK',
    ];

    /** Zona waktu yang bisa dipilih sekolah. */
    public const ZONA_WAKTU = [
        'Asia/Jakarta' => 'WIB (Asia/Jakarta)',
        'Asia/Makassar' => 'WITA (Asia/Makassar)',
        'Asia/Jayapura' => 'WIT (Asia/Jayapura)',
    ];

    public const NAUNGAN = [
        'kemendikdasmen' => 'Kemendikdasmen',
        'kemenag' => 'Kemenag (madrasah)',
    ];

    public function madrasah(): bool
    {
        return $this->naungan === 'kemenag';
    }

    /**
     * Gambar di menu dan halaman login: logo yang diunggah sekolah. Tanpa logo,
     * madrasah memakai lambang Kemenag dan sekolah lain memakai ikon Siakad.
     */
    public function logo(): string
    {
        return TampilanSekolah::untuk($this)->urlLogo()
            ?? asset($this->madrasah() ? 'images/Logo.png' : 'images/ikon-192.png');
    }

    /** Jabatan penanda tangan rapor: Kepala Madrasah untuk madrasah. */
    public function jabatanKepala(): string
    {
        return $this->madrasah() ? 'Kepala Madrasah' : 'Kepala Sekolah';
    }

    public function namaJenjang(): string
    {
        return self::JENJANG[$this->jenjang] ?? (string) $this->jenjang;
    }

    public function namaNaungan(): string
    {
        return self::NAUNGAN[$this->naungan] ?? (string) $this->naungan;
    }

    /**
     * Alamat yang membuka sekolah ini: domain sendiri, subdomain
     * {slug}.{SIAKAD_DOMAIN}, atau alamat yang sedang dipakai (server satu
     * sekolah atau sekolah bawaan). Skema (http atau https) ikut request.
     */
    public function host(): ?string
    {
        if ($this->domain) {
            return $this->domain;
        }
        if ($domain = config('siakad.domain')) {
            return $this->slug.'.'.$domain;
        }

        return null;
    }

    public function url(string $path = '/'): string
    {
        $path = '/'.ltrim($path, '/');
        $host = $this->host();

        if ($host === null) {
            return url($path);
        }

        $request = request();
        $port = in_array($request->getPort(), [80, 443, null], true) ? '' : ':'.$request->getPort();

        return $request->getScheme().'://'.$host.$port.$path;
    }

    public function langganan(): \App\Support\Langganan
    {
        return \App\Support\Langganan::untuk($this);
    }

    public function tagihan()
    {
        return $this->hasMany(Tagihan::class);
    }

    /** Admin sekolah ini, dicari tanpa saringan sekolah aktif. */
    public function admin()
    {
        return $this->hasMany(\App\User::class, 'sekolah_id')->withoutGlobalScopes();
    }
}
