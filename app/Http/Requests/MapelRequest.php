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
            // Hanya guru dan kelas aktif, kecuali yang sudah dipilih sebelumnya.
            'id_guru' => ['required', SekolahAktif::existsAktif('guru', 'id_guru', $this->route('mapel')?->id_guru)],
            'id_kelas' => ['required', SekolahAktif::existsAktif('kelas', 'id_kelas', $this->route('mapel')?->id_kelas)],
        ];
    }

    public function messages(): array
    {
        return [
            'id_guru.exists' => 'Guru tidak ditemukan di sekolah ini atau sudah nonaktif.',
            'id_kelas.exists' => 'Kelas tidak ditemukan di sekolah ini atau sudah nonaktif.',
            'nama_mapel.required' => 'Nama mapel harus diisi!',
            'id_guru.required' => 'Guru pengajar harus dipilih!',
            'id_kelas.required' => 'Kelas harus diisi!',
        ];
    }
}
