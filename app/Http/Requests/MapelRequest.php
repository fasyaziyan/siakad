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
            'nip' => ['required', SekolahAktif::exists('guru', 'nip')],
            'id_kelas' => ['required', SekolahAktif::exists('kelas', 'id_kelas')],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.exists' => 'Guru tidak ditemukan di sekolah ini.',
            'id_kelas.exists' => 'Kelas tidak ditemukan di sekolah ini.',
            'nama_mapel.required' => 'Nama mapel harus diisi!',
            'nip.required' => 'NIP harus diisi!',
            'id_kelas.required' => 'Kelas harus diisi!',
        ];
    }
}
