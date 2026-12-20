<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Catatan kunci dan buka kunci rapot satu siswa di satu semester: siapa,
 * kapan, dan alasannya.
 */
class LogKunciRapot extends Model
{
    protected $table = 'log_kunci_rapot';

    protected $fillable = ['nisn', 'id_kuri', 'aksi', 'alasan', 'oleh'];

    public const KUNCI = 'kunci';
    public const BUKA = 'buka';
}
