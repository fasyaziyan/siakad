<?php

namespace App\Http\Controllers;

use App\Models\JenisTagihan;
use App\Support\Rupiah;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Jenis tagihan sekolah (modul keuangan): SPP, daftar ulang, seragam dan
 * lainnya. Jenis yang tidak dipakai lagi dinonaktifkan, tidak dihapus,
 * supaya tagihan lamanya tetap utuh.
 */
class JenisTagihanController extends Controller
{
    public function index()
    {
        $jenis = JenisTagihan::withCount(['tagihan' => fn ($q) => $q->berlaku()])->orderByDesc('aktif')->orderBy('nama')->get();
        // Hanya admin yang memilih bendahara.
        $guru = \Illuminate\Support\Facades\Auth::guard('user')->check() ? \App\Models\Guru::aktif()->orderBy('nama_guru')->get(['id_guru', 'nama_guru']) : null;
        $bendahara = app(\App\Services\KeuanganSiswa::class)->bendahara();

        return view('keuangan.jenis.index', compact('jenis', 'guru', 'bendahara'));
    }

    public function create()
    {
        return view('keuangan.jenis.form', ['jenis' => null]);
    }

    public function store(Request $request)
    {
        $jenis = JenisTagihan::create($this->validasi($request));

        return redirect()->route('keuangan.jenis.index')->with('success', "Jenis tagihan \"{$jenis->nama}\" disimpan.");
    }

    public function edit(JenisTagihan $jenisTagihan)
    {
        $jenis = $jenisTagihan;
        return view('keuangan.jenis.form', ['jenis' => $jenis]);
    }

    public function update(Request $request, JenisTagihan $jenisTagihan)
    {
        $jenis = $jenisTagihan;
        $data = $this->validasi($request, $jenis);
        if ($data['periode'] !== $jenis->periode && $jenis->tagihan()->exists()) {
            throw ValidationException::withMessages(['periode' => 'Periode tidak bisa diubah karena tagihan jenis ini sudah pernah diterbitkan.']);
        }
        $jenis->update($data);

        return redirect()->route('keuangan.jenis.index')->with('success', "Jenis tagihan \"{$jenis->nama}\" diubah. Tagihan yang sudah terbit tidak berubah.");
    }

    public function aktif(JenisTagihan $jenisTagihan)
    {
        $jenis = $jenisTagihan;
        $jenis->forceFill(['aktif' => ! $jenis->aktif])->save();

        return redirect()->route('keuangan.jenis.index')->with('success', $jenis->aktif
            ? "Jenis tagihan \"{$jenis->nama}\" diaktifkan lagi."
            : "Jenis tagihan \"{$jenis->nama}\" dinonaktifkan. Tagihan yang sudah terbit tetap ada.");
    }

    private function validasi(Request $request, ?JenisTagihan $jenis = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60', SekolahAktif::unique('jenis_tagihan', 'nama')->ignore($jenis?->getKey())],
            'periode' => ['required', Rule::in(array_keys(JenisTagihan::PERIODE))],
            'nominal' => 'nullable|string|max:20',
        ], [
            'nama.required' => 'Nama jenis tagihan wajib diisi.',
            'nama.max' => 'Nama jenis tagihan paling banyak 60 karakter.',
            'nama.unique' => 'Jenis tagihan dengan nama itu sudah ada.',
            'periode.required' => 'Pilih periode tagihan.',
            'periode.in' => 'Periode tagihan tidak dikenal.',
        ]);

        $nominal = ($data['nominal'] ?? '') === '' ? 0 : Rupiah::baca($data['nominal']);
        if ($nominal === null || $nominal > 100000000) {
            throw ValidationException::withMessages(['nominal' => 'Nominal diisi angka rupiah bulat tanpa sen, paling banyak 100.000.000.']);
        }

        return ['nama' => trim($data['nama']), 'periode' => $data['periode'], 'nominal' => $nominal];
    }
}
