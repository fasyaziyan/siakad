<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pengaturan identitas sekolah oleh admin sekolah: nama, jenjang, naungan,
 * kop dan kepala sekolah untuk rapor. Alamat yang membuka sekolah (slug dan
 * domain) dan status aktif diatur pengelola siakad, bukan dari sini.
 */
class SekolahController extends Controller
{
    public function edit()
    {
        $sekolah = SekolahAktif::get();

        return view('sekolah.edit', compact('sekolah'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'npsn' => 'nullable|digits:8',
            'jenjang' => ['required', Rule::in(array_keys(Sekolah::JENJANG))],
            'naungan' => ['required', Rule::in(array_keys(Sekolah::NAUNGAN))],
            'instansi_induk' => 'nullable|string|max:255',
            'yayasan' => 'nullable|string|max:255',
            'alamat' => 'nullable|string|max:255',
            'telepon' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'kepala_sekolah' => 'nullable|string|max:255',
            'nip_kepala_sekolah' => 'nullable|string|max:30',
            'zona_waktu' => ['sometimes', 'required', Rule::in(array_keys(Sekolah::ZONA_WAKTU))],
        ], [
            'nama.required' => 'Nama sekolah harus diisi!',
            'npsn.digits' => 'NPSN terdiri dari 8 angka.',
            'jenjang.required' => 'Pilih jenjang sekolah!',
            'jenjang.in' => 'Pilih jenjang sekolah!',
            'naungan.required' => 'Pilih naungan sekolah!',
            'naungan.in' => 'Pilih naungan sekolah!',
            'email.email' => 'Email harus valid!',
            'zona_waktu.required' => 'Pilih zona waktu sekolah!',
            'zona_waktu.in' => 'Pilih zona waktu sekolah!',
        ]);

        SekolahAktif::get()->update($data);

        return redirect()->route('sekolah.edit')->with('success', 'Identitas sekolah disimpan.');
    }
}
