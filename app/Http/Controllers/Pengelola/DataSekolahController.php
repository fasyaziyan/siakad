<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\LogPengelola;
use App\Models\Sekolah;
use App\Services\EksporDataSekolah;
use App\Services\HapusDataSekolah;
use Illuminate\Http\Request;

/**
 * Ekspor dan hapus semua data satu sekolah (UU PDP), dari halaman sekolah di
 * /pengelola. Hapus hanya untuk sekolah yang sudah dihentikan, dengan
 * mengetik slug sekolah. Keduanya dicatat di log pengelola.
 */
class DataSekolahController extends Controller
{
    public function ekspor(Sekolah $sekolah, EksporDataSekolah $ekspor)
    {
        $path = $ekspor->buat($sekolah);
        LogPengelola::catat(LogPengelola::EKSPOR_DATA, $sekolah, ['keterangan' => basename($path)]);

        return response()->download($path, basename($path), ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    public function hapus(Request $request, Sekolah $sekolah, HapusDataSekolah $hapus)
    {
        if ($sekolah->aktif) {
            return back()->withErrors(['konfirmasi' => 'Hentikan sekolah dulu sebelum menghapus datanya.']);
        }

        $request->validate([
            'konfirmasi' => ['required', 'string', function ($attribute, $value, $fail) use ($sekolah) {
                if (strtolower(trim((string) $value)) !== $sekolah->slug) {
                    $fail('Ketik slug sekolah ('.$sekolah->slug.') untuk menghapus.');
                }
            }],
        ], ['konfirmasi.required' => 'Ketik slug sekolah untuk menghapus.']);

        $nama = $sekolah->nama;
        $slug = $sekolah->slug;
        $log = LogPengelola::catat(LogPengelola::HAPUS_DATA, $sekolah);

        $jumlah = $hapus->hapus($sekolah);

        $log->forceFill(['keterangan' => "{$nama} ({$slug}): ".array_sum($jumlah).' baris dihapus'])->save();

        return redirect()->route('pengelola.index')->with('success', "Semua data {$nama} sudah dihapus.");
    }
}
