<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Hapus guru, siswa atau kelas dari daftar admin. Data yang masih dipakai
 * ditolak dengan pesan yang menyebut pemakaiannya, bukan error 500.
 */
trait HapusDataMaster
{
    /**
     * @param  string  $nama  sebutan data di pesan, misalnya "Guru Ani"
     * @param  string  $saran  yang bisa dilakukan admin sebagai gantinya
     * @param  callable|null  $setelah  dijalankan hanya setelah datanya benar-benar terhapus
     */
    protected function hapusDataMaster(Request $request, Guru|Siswa|Kelas $data, string $nama, string $saran, ?callable $setelah = null)
    {
        $pemakaian = $data->pemakaian();
        if ($pemakaian !== []) {
            $rincian = collect($pemakaian)->map(fn ($jumlah, $jenis) => "$jumlah $jenis")->implode(', ');

            return $this->hapusDitolak($request, "$nama tidak bisa dihapus karena masih dipakai ($rincian). $saran");
        }

        try {
            DB::transaction(fn () => $data->delete());
        } catch (QueryException $e) {
            // Dipakai data lain di antara pemeriksaan dan penghapusan
            // (SQLSTATE 23xxx: foreign key). Error lain tetap error.
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            return $this->hapusDitolak($request, "$nama tidak bisa dihapus karena masih dipakai data lain. $saran");
        }

        if ($setelah !== null) {
            $setelah();
        }

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->back();
    }

    private function hapusDitolak(Request $request, string $pesan)
    {
        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => $pesan], 422)
            : redirect()->back()->with('gagal', $pesan);
    }
}
