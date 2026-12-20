<?php

namespace App\Models\Concerns;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Scopes\SekolahScope;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\SekolahAktif;
use LogicException;

/**
 * Model yang datanya milik satu sekolah (kolom sekolah_id).
 *
 * - Semua query model ini disaring ke sekolah aktif (SekolahScope), termasuk
 *   route model binding, relasi dan login. Data sekolah lain jadi 404.
 * - Baris baru otomatis mendapat sekolah_id sekolah aktif. Tanpa sekolah
 *   aktif (perintah artisan), sekolah_id diambil dari siswa, kelas atau mapel
 *   yang ditunjuk baris itu.
 */
trait MilikSekolah
{
    public static function bootMilikSekolah(): void
    {
        static::addGlobalScope(new SekolahScope());

        static::creating(function ($model) {
            if ($model->sekolah_id !== null) {
                return;
            }

            $model->sekolah_id = SekolahAktif::id() ?? $model->sekolahDariRelasi();

            if ($model->sekolah_id === null) {
                throw new LogicException('Baris '.$model->getTable().' baru tidak punya sekolah_id: tidak ada sekolah aktif.');
            }
        });
    }

    public function sekolah()
    {
        return $this->belongsTo(Sekolah::class, 'sekolah_id');
    }

    /**
     * Sekolah dari siswa (id_siswa), kelas (id_kelas) atau mapel (id_mapel) yang
     * ditunjuk baris ini. Dipakai di perintah artisan yang tidak punya sekolah
     * aktif, misalnya siakad:kunci-rapot dan siakad:riwayat.
     */
    protected function sekolahDariRelasi(): ?int
    {
        $sumber = [
            'id_siswa' => Siswa::class,
            'id_kelas' => Kelas::class,
            'id_mapel' => Mapel::class,
        ];

        foreach ($sumber as $kolom => $model) {
            if ($this->getTable() !== (new $model)->getTable() && $this->getAttribute($kolom) !== null) {
                $id = $model::withoutGlobalScope(SekolahScope::class)->whereKey($this->getAttribute($kolom))->value('sekolah_id');
                if ($id !== null) {
                    return (int) $id;
                }
            }
        }

        return null;
    }
}
