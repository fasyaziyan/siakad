<?php

namespace App\Models;

use App\Support\WaktuSekolah;

use App\Models\Concerns\MilikSekolah;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengumuman sekolah untuk guru, siswa dan/atau orang tua, untuk semua kelas
 * atau satu kelas (id_kelas), tampil dari tampil_mulai sampai tampil_sampai
 * (kosong: terus tampil). Yang punya tanggal_kegiatan juga tampil sebagai
 * agenda sampai hari kegiatannya lewat.
 */
class Pengumuman extends Model
{
    use MilikSekolah;

    protected $table = 'pengumuman';

    protected $fillable = [
        'judul', 'isi', 'untuk_guru', 'untuk_siswa', 'untuk_ortu', 'id_kelas',
        'tampil_mulai', 'tampil_sampai', 'tanggal_kegiatan', 'penting', 'oleh',
    ];

    protected $casts = [
        'untuk_guru' => 'boolean',
        'untuk_siswa' => 'boolean',
        'untuk_ortu' => 'boolean',
        'penting' => 'boolean',
        'tampil_mulai' => 'date',
        'tampil_sampai' => 'date',
        'tanggal_kegiatan' => 'date',
    ];

    public const SASARAN = [
        'untuk_guru' => 'Guru',
        'untuk_siswa' => 'Siswa',
        'untuk_ortu' => 'Orang tua',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'id_kelas', 'id_kelas');
    }

    /** Sedang tampil hari ini. */
    public function scopeTampil(Builder $query): Builder
    {
        $hariIni = WaktuSekolah::hariIni()->toDateString();

        return $query->whereDate('tampil_mulai', '<=', $hariIni)
            ->where(fn ($q) => $q->whereNull('tampil_sampai')->orWhereDate('tampil_sampai', '>=', $hariIni));
    }

    /**
     * Yang boleh dibaca akun ini: admin semua; guru yang ditujukan ke guru;
     * siswa yang ditujukan ke siswa, untuk semua kelas atau kelasnya; orang
     * tua yang ditujukan ke orang tua, untuk semua kelas atau kelas anaknya.
     */
    public function scopeUntuk(Builder $query, mixed $akun): Builder
    {
        return match (true) {
            $akun instanceof User => $query,
            $akun instanceof Guru => $query->where('untuk_guru', true),
            $akun instanceof Siswa => $query->where('untuk_siswa', true)
                ->where(fn ($q) => $q->whereNull('id_kelas')->orWhere('id_kelas', $akun->id_kelas)),
            $akun instanceof OrangTua => $query->where('untuk_ortu', true)
                ->where(fn ($q) => $q->whereNull('id_kelas')->orWhereIn('id_kelas', $akun->anakAktif()->pluck('id_kelas')->filter()->all())),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderByDesc('penting')->orderByDesc('tampil_mulai')->orderByDesc('id');
    }

    /** Pengumuman untuk dibaca akun ini sekarang, terbaru dan yang penting dulu. */
    public static function untukDibaca(mixed $akun, ?int $batas = null)
    {
        return static::untuk($akun)->tampil()->with('kelas.tingkat')->urut()->when($batas, fn ($q) => $q->limit($batas))->get();
    }

    /** Agenda yang belum lewat untuk akun ini, terdekat dulu. */
    public static function agenda(mixed $akun, int $batas = 5)
    {
        return static::untuk($akun)->tampil()->whereNotNull('tanggal_kegiatan')
            ->whereDate('tanggal_kegiatan', '>=', WaktuSekolah::hariIni()->toDateString())
            ->orderBy('tanggal_kegiatan')->limit($batas)->get();
    }

    public function namaSasaran(): string
    {
        $sasaran = collect(self::SASARAN)->filter(fn ($nama, $kolom) => $this->{$kolom})->values();
        $kelas = $this->id_kelas ? 'kelas '.trim(($this->kelas?->tingkat?->nama_tingkat ?? '').' - '.($this->kelas?->nama_kelas ?? ''), ' -') : 'semua kelas';

        return ($sasaran->isEmpty() ? 'Tidak ada' : $sasaran->join(', ', ' dan ')).', '.$kelas;
    }

    public function sedangTampil(): bool
    {
        $hariIni = WaktuSekolah::hariIni();

        return $this->tampil_mulai->lessThanOrEqualTo($hariIni)
            && ($this->tampil_sampai === null || $this->tampil_sampai->greaterThanOrEqualTo($hariIni));
    }
}
