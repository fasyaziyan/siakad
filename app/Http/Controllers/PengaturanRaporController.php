<?php

namespace App\Http\Controllers;

use App\Support\PengaturanRapor;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Bentuk rapor sekolah oleh admin: komponen yang dipakai, kolom tambahan
 * cetak rapor, ukuran kertas, tempat tanda tangan, dan berapa lama siswa
 * lulus atau keluar masih bisa membuka rapornya.
 */
class PengaturanRaporController extends Controller
{
    public function edit()
    {
        $rapor = PengaturanRapor::untuk();

        return view('pengaturan_rapor.edit', compact('rapor'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'komponen' => 'array',
            'komponen.*' => 'boolean',
            'kolom' => 'array',
            'kolom.*' => 'boolean',
            'kertas' => ['required', Rule::in(array_keys(PengaturanRapor::KERTAS))],
            'tempat' => 'nullable|string|max:100',
            'akses_lulus' => ['sometimes', 'required', 'integer', Rule::in(array_keys(PengaturanRapor::AKSES_LULUS))],
        ], [
            'kertas.required' => 'Pilih ukuran kertas.',
            'kertas.in' => 'Ukuran kertas tidak dikenal.',
            'tempat.max' => 'Tempat paling banyak 100 karakter.',
            'akses_lulus.*' => 'Pilih lama akses rapor setelah lulus.',
        ]);

        PengaturanRapor::simpan(SekolahAktif::get(), array_filter([
            // Kotak yang tidak dicentang tidak terkirim: dianggap mati.
            'komponen' => array_map(fn ($k) => (bool) ($data['komponen'][$k] ?? false), array_combine(array_keys(PengaturanRapor::KOMPONEN), array_keys(PengaturanRapor::KOMPONEN))),
            'kolom' => array_map(fn ($k) => (bool) ($data['kolom'][$k] ?? false), array_combine(array_keys(PengaturanRapor::KOLOM), array_keys(PengaturanRapor::KOLOM))),
            'kertas' => $data['kertas'],
            'tempat' => $data['tempat'] ?? null,
            // Tidak dikirim: tetap seperti yang tersimpan.
            'akses_lulus' => isset($data['akses_lulus']) ? (int) $data['akses_lulus'] : null,
        ], fn ($nilai, $kunci) => $kunci !== 'akses_lulus' || $nilai !== null, ARRAY_FILTER_USE_BOTH));

        return redirect()->route('pengaturan-rapor.edit')->with('success', 'Pengaturan rapor disimpan.');
    }
}
