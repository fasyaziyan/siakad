<?php

namespace App\Http\Requests;

use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;

class StoreSiswaRequest extends FormRequest
{
    /**
     * Hak akses sudah dicek di route (middleware role:user).
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // NISN unik di sekolah ini; siswa yang pindah ke sekolah klien lain boleh
            // terdaftar lagi dengan NISN yang sama.
            'nisn' => ['required', 'numeric', 'min:10', SekolahAktif::unique('siswa', 'nisn')],
            'nama' => 'required',
            'jenis_kelamin' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required',
            'nama_ayah' => 'required',
            'nama_ibu' => 'required',
            'alamat' => 'required',
            'telepon' => 'required',
            'agama' => 'required',
            'email' => 'nullable|email',
            'id_kelas' => ['required', SekolahAktif::existsAktif('kelas', 'id_kelas')],
            'foto' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'id_kelas.exists' => 'Kelas tidak ditemukan di sekolah ini atau sudah nonaktif.',
            'nisn.required' => 'NISN harus diisi!',
            'nisn.min' => 'NISN harus 10 karakter!',
            'nisn.unique' => 'NISN sudah terdaftar di sekolah ini!',
            'nisn.numeric' => 'NISN harus berupa angka!',
            'nama.required' => 'Nama harus diisi!',
            'jenis_kelamin.required' => 'Jenis kelamin harus diisi!',
            'tempat_lahir.required' => 'Tempat lahir harus diisi!',
            'tanggal_lahir.required' => 'Tanggal lahir harus diisi!',
            'nama_ayah.required' => 'Nama ayah harus diisi!',
            'nama_ibu.required' => 'Nama ibu harus diisi!',
            'alamat.required' => 'Alamat harus diisi!',
            'telepon.required' => 'Telepon harus diisi!',
            'telepon.integer' => 'Telepon harus berupa angka!',
            'agama.required' => 'Agama harus diisi!',
            'email.required' => 'Email harus diisi!',
            'email.email' => 'Email harus valid!',
            'id_kelas.required' => 'Kelas harus diisi!',
            'foto.image' => 'Foto harus berupa gambar!',
            'foto.mimes' => 'Foto harus berupa gambar!',
            'foto.max' => 'Foto tidak boleh lebih dari 2MB!',
        ];
    }
}
