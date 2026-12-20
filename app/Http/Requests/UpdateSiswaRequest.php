<?php

namespace App\Http\Requests;

use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiswaRequest extends FormRequest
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
            'nisn' => ['required', 'numeric', 'min:10', SekolahAktif::unique('siswa', 'nisn')->ignore($this->route('siswa')?->getKey(), 'id_siswa')],
            'nama' => 'required',
            'jenis_kelamin' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required',
            'nama_ayah' => 'required',
            'nama_ibu' => 'required',
            'alamat' => 'required',
            'telepon' => 'required',
            'agama' => 'required',
            'email' => 'required|email',
            'foto' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'nisn.required' => 'NISN harus diisi!',
            'nisn.min' => 'NISN harus 10 karakter!',
            'nisn.numeric' => 'NISN harus berupa angka!',
            'nisn.unique' => 'NISN sudah terdaftar di sekolah ini!',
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
