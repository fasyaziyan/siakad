<?php

namespace App\Models\Scopes;

use App\Support\SekolahAktif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Saring query model ke sekolah yang sedang dibuka. Tanpa sekolah aktif
 * (perintah artisan, antrean) tidak ada saringan.
 */
class SekolahScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $id = SekolahAktif::id();

        if ($id !== null) {
            $builder->where($model->qualifyColumn('sekolah_id'), $id);
        }
    }
}
