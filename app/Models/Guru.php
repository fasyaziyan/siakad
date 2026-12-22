<?php

namespace App\Models;

use App\Models\Concerns\BisaNonaktif;
use App\Models\Concerns\MilikSekolah;
use App\Models\Concerns\PunyaPemakaian;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Guru extends Authenticatable
{
    use BisaNonaktif, MilikSekolah, PunyaPemakaian, HasFactory, Notifiable;
    protected $table = 'guru';

    // ID internal: NIP lama untuk guru lama, ULID untuk guru baru. NIP sendiri
    // hanya data (kolom nip), unik per sekolah.
    protected $primaryKey = 'id_guru';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['nip', 'nuptk', 'nama_guru', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat',
'telepon','agama','pendidikan', 'email', 'password', 'foto'];

protected $hidden = [
    'password', 'remember_token',
];

protected $casts = [
    'email_verified_at' => 'datetime',
    'harus_ganti_password' => 'boolean',
];

protected static function booted(): void
{
    static::creating(function (Guru $guru) {
        $guru->id_guru ??= (string) Str::ulid();
    });
}

public function mapel(){
    return $this -> hasMany(Mapel::class, 'id_guru', 'id_guru');
}
/** Kelas yang diwalikan guru ini. */
public function kelas(){
    return $this -> hasMany(Kelas::class, 'id_wali', 'id_guru');
}
public function detgurus(){
    return $this -> hasMany(Detail_guru::class, 'id_guru', 'id_guru');
}

    public static function kolomPemakaian(): array
    {
        return [
            'mapel' => ['mapel', 'id_guru'],
            'kelas sebagai wali' => ['kelas', 'id_wali'],
            'riwayat wali kelas' => ['riwayat_kelas', 'id_wali'],
            'ekstrakurikuler' => ['ekstrakurikuler', 'id_pembina'],
            'kokurikuler' => ['kokurikuler', 'id_koordinator'],
            'detail guru' => ['detail_guru', 'id_guru'],
        ];
    }
}
