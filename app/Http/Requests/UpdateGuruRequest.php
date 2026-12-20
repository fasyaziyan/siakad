<?php

namespace App\Http\Requests;

use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGuruRequest extends FormRequest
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
            // Guru honorer belum tentu punya NIP: boleh kosong, login dengan email.
            'nip' => ['nullable', 'numeric', SekolahAktif::unique('guru', 'nip')->ignore($this->route('guru')?->getKey(), 'id_guru')],
            'nuptk' => ['nullable', 'digits:16', SekolahAktif::unique('guru', 'nuptk')->ignore($this->route('guru')?->getKey(), 'id_guru')],
            'nama_guru' => 'required',
            'tempat_lahir' => 'required',
            'alamat' => 'required',
            'telepon' => 'required|regex:/^([0-9\s\-\+\(\)]*)$/|max:15|min:10',
            'jenis_kelamin' => 'required',
            'tanggal_lahir' => 'required',
            'agama' => 'required',
            'pendidikan' => 'required',
            'email' => ['required', config('siakad.cek_dns_email') ? 'email:rfc,dns' : 'email:rfc', SekolahAktif::unique('guru', 'email')->ignore($this->route('guru')?->getKey(), 'id_guru')],
            'foto' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai guru lain di sekolah ini.',
            'nuptk.digits' => 'NUPTK harus 16 angka!',
            'nuptk.unique' => 'NUPTK sudah terdaftar di sekolah ini!',
            'nip.numeric' => 'NIP harus berupa angka!',
            'nip.unique' => 'NIP sudah terdaftar di sekolah ini!',
            'nama_guru.required' => 'Nama harus diisi!',
            'tempat_lahir.required' => 'Tempat lahir harus diisi!',
            'alamat.required' => 'Alamat harus diisi!',
            'telepon.required' => 'Telepon harus diisi!',
            'telepon.regex' => 'Telepon harus berupa angka!',
            'telepon.max' => 'Telepon maksimal 15 karakter!',
            'telepon.min' => 'Telepon minimal 10 karakter!',
            'agama.required' => 'Agama harus diisi!',
            'pendidikan.required' => 'Pendidikan harus diisi!',
            'email.required' => 'Email harus diisi!',
            'email.email' => 'Email harus valid!',
            'foto.image' => 'Foto harus berupa gambar!',
            'foto.mimes' => 'Foto harus berupa gambar!',
            'foto.max' => 'Foto maksimal 2 Mb',
            'jenis_kelamin.required' => 'Jenis kelamin harus diisi!',
            'tanggal_lahir.required' => 'Tanggal lahir harus diisi!',
        ];
    }
}
