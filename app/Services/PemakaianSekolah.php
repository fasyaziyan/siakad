<?php

namespace App\Services;

use App\Models\Siswa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Angka pemakaian tiap sekolah untuk halaman pengelola: jumlah admin, guru,
 * siswa aktif, kelas dan nilai terisi, dan kapan nilai terakhir disimpan.
 * Satu query per tabel untuk semua sekolah sekaligus.
 */
class PemakaianSekolah
{
    /** @return Collection<int, array{admin: int, guru: int, siswa: int, kelas: int, nilai: int, nilai_terakhir: ?Carbon}> */
    public function semua(?int $sekolahId = null): Collection
    {
        $hitung = function (string $tabel, ?callable $saring = null) use ($sekolahId) {
            $query = DB::table($tabel)->select('sekolah_id', DB::raw('count(*) as jumlah'))->groupBy('sekolah_id');
            if ($sekolahId !== null) {
                $query->where('sekolah_id', $sekolahId);
            }
            if ($saring) {
                $saring($query);
            }

            return $query->pluck('jumlah', 'sekolah_id');
        };

        $admin = $hitung('users');
        $guru = $hitung('guru');
        $siswa = $hitung('siswa', fn ($q) => $q->where(fn ($q) => $q->where('status', Siswa::AKTIF)->orWhereNull('status')));
        $kelas = $hitung('kelas');
        $nilai = $hitung('detnilai', fn ($q) => $q->whereNotNull('nilai'));

        $terakhir = DB::table('detnilai')->select('sekolah_id', DB::raw('max(updated_at) as terakhir'))->groupBy('sekolah_id')
            ->when($sekolahId !== null, fn ($q) => $q->where('sekolah_id', $sekolahId))
            ->pluck('terakhir', 'sekolah_id');

        $ids = $sekolahId !== null ? [$sekolahId] : DB::table('sekolah')->pluck('id')->all();

        return collect($ids)->mapWithKeys(fn ($id) => [$id => [
            'admin' => (int) ($admin[$id] ?? 0),
            'guru' => (int) ($guru[$id] ?? 0),
            'siswa' => (int) ($siswa[$id] ?? 0),
            'kelas' => (int) ($kelas[$id] ?? 0),
            'nilai' => (int) ($nilai[$id] ?? 0),
            'nilai_terakhir' => isset($terakhir[$id]) ? Carbon::parse($terakhir[$id]) : null,
        ]]);
    }

    /** @return array{admin: int, guru: int, siswa: int, kelas: int, nilai: int, nilai_terakhir: ?Carbon} */
    public function untuk(int $sekolahId): array
    {
        return $this->semua($sekolahId)->get($sekolahId);
    }
}
