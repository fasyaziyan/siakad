<?php

namespace App\Http\Requests;

use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;

class MapelRequest extends FormRequest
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
            'nama_mapel' => 'required',
            // Guru dan kelas harus milik sekolah yang sedang dibuka.
            'id_guru' => ['required', SekolahAktif::exists('guru', 'id_guru')],
            'id_kelas' => ['required', SekolahAktif::exists('kelas', 'id_kelas')],
        ];
    }

    public function messages(): array
    {
        return [
            'id_guru.exists' => 'Guru tidak ditemukan di sekolah ini.',
            'id_kelas.exists' => 'Kelas tidak ditemukan di sekolah ini.',
            'nama_mapel.required' => 'Nama mapel harus diisi!',
            'id_guru.required' => 'Guru pengajar harus dipilih!',
            'id_kelas.required' => 'Kelas harus diisi!',
        ];
    }
}
