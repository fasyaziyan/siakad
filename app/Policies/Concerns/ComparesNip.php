<?php

namespace App\Policies\Concerns;

use App\Models\Guru;

trait ComparesNip
{
    /**
     * Model Guru memakai primary key nip tanpa $keyType string, jadi
     * $guru->nip di-cast ke integer. Bandingkan dengan nilai asli dari database.
     */
    protected function samaNip(Guru $guru, $nip): bool
    {
        return $nip !== null && (string) $guru->getRawOriginal('nip') === (string) $nip;
    }
}
