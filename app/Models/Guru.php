<?php

namespace App\Models;

use App\Models\Concerns\MilikSekolah;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Model;

class Guru extends Authenticatable
{
    use MilikSekolah, HasFactory, Notifiable;
    protected $table = 'guru';

    protected $primaryKey = 'nip';
    protected $fillable = ['nip','nama_guru', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat',
'telepon','agama','pendidikan', 'level', 'email', 'password', 'foto'];

protected $hidden = [
    'password', 'remember_token',
];

protected $casts = [
    'email_verified_at' => 'datetime',
];

public function mapel(){
    return $this -> hasMany(Mapel::class, 'nip', 'nip');
}
public function kelas(){
    return $this -> hasMany(Kelas::class, 'nip', 'nip');
}
public function detgurus(){
    return $this -> hasMany(Detail_guru::class, 'nip', 'nip');
}
}
