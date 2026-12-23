<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use App\Support\SekolahAktif;
use App\Support\TampilanSekolah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Pengaturan identitas sekolah oleh admin sekolah: nama, jenjang, naungan,
 * kop dan kepala sekolah untuk rapor, logo dan warna. Alamat yang membuka sekolah (slug dan
 * domain) dan status aktif diatur pengelola siakad, bukan dari sini.
 */
class SekolahController extends Controller
{
    public function edit()
    {
        $sekolah = SekolahAktif::get();

        return view('sekolah.edit', compact('sekolah') + ['tampilan' => TampilanSekolah::untuk($sekolah)]);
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

    public function tampilan(Request $request)
    {
        $data = $request->validate([
            'warna' => ['required', Rule::in(array_keys(TampilanSekolah::WARNA))],
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048|dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000',
            'hapus_logo' => 'nullable|boolean',
        ], [
            'warna.required' => 'Pilih warna sekolah!',
            'warna.in' => 'Pilih warna sekolah!',
            'logo.uploaded' => 'Logo gagal diunggah. Ukurannya paling besar 2 MB.',
            'logo.image' => 'Logo harus berupa gambar PNG, JPG atau WebP.',
            'logo.mimes' => 'Logo harus berupa gambar PNG, JPG atau WebP.',
            'logo.max' => 'Logo tidak boleh lebih dari 2 MB.',
            'logo.dimensions' => 'Logo harus berukuran 64 sampai 4000 piksel di tiap sisi.',
        ]);

        $sekolah = SekolahAktif::get();
        if ($request->hasFile('logo')) {
            TampilanSekolah::simpanLogo($sekolah, $request->file('logo'));
        } elseif ($request->boolean('hapus_logo')) {
            TampilanSekolah::hapusLogo($sekolah);
        }
        TampilanSekolah::simpanWarna($sekolah, $data['warna']);

        return redirect()->route('sekolah.edit')->with('success', 'Logo dan warna sekolah disimpan.');
    }

    /** Logo sekolah yang sedang dibuka. Tanpa login, karena tampil di halaman login. */
    public function logo()
    {
        $path = TampilanSekolah::untuk()->pathLogo();
        abort_if($path === null, 404);

        return response()->file($path, ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff'])
            ->setPrivate()->setMaxAge(86400);
    }
}
