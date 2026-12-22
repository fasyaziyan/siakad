<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use App\Models\Concerns\PunyaPemakaian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Siswa extends Authenticatable
{
    use MilikSekolah, PunyaPemakaian, Notifiable;
    protected $table = 'siswa';

    // ID internal: NISN lama untuk siswa lama, ULID untuk siswa baru. NISN
    // sendiri hanya data (kolom nisn), unik per sekolah.
    protected $primaryKey = 'id_siswa';
    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nisn', 'nis', 'nik', 'tanggal_masuk', 'telepon_ortu', 'email', 'password', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'telepon','agama','nama_ayah','nama_ibu', 'id_kelas', 'foto'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'nik',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'tanggal_keluar' => 'date',
        'tanggal_masuk' => 'date',
        // Data pribadi anak: disimpan terenkripsi dengan APP_KEY.
        'nik' => 'encrypted',
        'harus_ganti_password' => 'boolean',
    ];

    public const AKTIF = 'aktif';
    public const LULUS = 'lulus';
    public const KELUAR = 'keluar';

    /** Label status untuk tampilan. */
    public const STATUS = [
        self::AKTIF => 'Aktif',
        self::LULUS => 'Lulus',
        self::KELUAR => 'Keluar',
    ];

    /**
     * Siswa yang masih bersekolah. Siswa lulus dan keluar tidak ikut di daftar
     * kelas, input nilai, kenaikan kelas dan tutup semester, tapi rapotnya
     * tetap bisa dibuka admin dan wali kelas terakhirnya.
     */
    public function scopeAktif($query)
    {
        return $query->where($query->qualifyColumn('status'), self::AKTIF);
    }

    /**
     * Filter daftar siswa admin berdasarkan pilihan status (?status=...):
     * aktif (bawaan), lulus, keluar, atau semua.
     */
    public function scopeFilterStatus($query, mixed $status)
    {
        $status = is_string($status) ? $status : self::AKTIF;
        if ($status === 'semua') {
            return $query;
        }

        return $query->where($query->qualifyColumn('status'), array_key_exists($status, self::STATUS) ? $status : self::AKTIF);
    }

    public function isAktif(): bool
    {
        // Baris lama sebelum migration status: dianggap aktif.
        return ($this->status ?? self::AKTIF) === self::AKTIF;
    }

    public function namaStatus(): string
    {
        return self::STATUS[$this->status ?? self::AKTIF] ?? (string) $this->status;
    }

    /**
     * Riwayat kelas ikut dicatat setiap kali siswa dibuat atau pindah kelas,
     * supaya rapot semester lalu tetap terbaca dari kelas lamanya.
     */
    protected static function booted(): void
    {
        static::creating(function (Siswa $siswa) {
            $siswa->id_siswa ??= (string) Str::ulid();
        });

        static::created(function (Siswa $siswa) {
            if ($siswa->isAktif()) {
                RiwayatKelas::catatSekarang($siswa);
            }
        });

        static::updated(function (Siswa $siswa) {
            // Siswa lulus atau keluar tidak punya semester berjalan.
            if ($siswa->wasChanged('id_kelas') && $siswa->isAktif()) {
                $kelasLama = $siswa->getOriginal('id_kelas');
                $kuriLama = Kelas::whereKey($kelasLama)->value('id_kuri');
                $kuriBaru = Kelas::whereKey($siswa->id_kelas)->value('id_kuri');

                // Pindah ke semester lain: semester lama ditutup di kelas lamanya.
                // Pindah di semester yang sama: dicatat di kelas yang baru saja.
                if ($kuriLama !== $kuriBaru) {
                    RiwayatKelas::tutupSemester($siswa->id_siswa, $kelasLama, $kuriLama);
                }
                RiwayatKelas::catatSekarang($siswa);
            }
        });

        static::deleted(function (Siswa $siswa) {
            RiwayatKelas::where('id_siswa', $siswa->id_siswa)->delete();
            // Tautan ke akun orang tua; akunnya sendiri tetap ada.
            if (\Illuminate\Support\Facades\Schema::hasTable('orang_tua_siswa')) {
                \Illuminate\Support\Facades\DB::table('orang_tua_siswa')->where('id_siswa', $siswa->id_siswa)->delete();
            }
        });
    }

    public function riwayatKelas(){
        return $this -> hasMany(RiwayatKelas::class, 'id_siswa', 'id_siswa');
    }

    public function rapot(){
        return $this -> hasMany(Rapot::class, 'id_siswa', 'id_siswa');
    }
    public function kelas(){
        return $this -> belongsTo(Kelas::class, 'id_kelas');
    }

    /**
     * Riwayat kelas dan tautan orang tua tidak dihitung: keduanya ikut dihapus
     * bersama siswanya (lihat booted()). Notifikasi terhapus sendiri setelah
     * 180 hari.
     */
    public static function kolomPemakaian(): array
    {
        return [
            'nilai' => ['detnilai', 'id_siswa'],
            'rapot' => ['rapot', 'id_siswa'],
            'nilai tujuan pembelajaran' => ['nilai_tp', 'id_siswa'],
            'catatan kunci rapot' => ['log_kunci_rapot', 'id_siswa'],
            'presensi' => ['presensi', 'id_siswa'],
            'ekstrakurikuler' => ['anggota_ekskul', 'id_siswa'],
            'nilai kokurikuler' => ['nilai_kokurikuler', 'id_siswa'],
            'tagihan' => ['tagihan_siswa', 'id_siswa'],
            'pembayaran' => ['pembayaran_siswa', 'id_siswa'],
            'transaksi tabungan' => ['tabungan_siswa', 'id_siswa'],
            'detail kelas' => ['detail_kelas', 'id_siswa'],
        ];
    }
}
