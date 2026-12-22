<?php

namespace App\Http\Requests;

use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;

class StoreKelasRequest extends FormRequest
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
            // Impor siswa mencari kelas dari tingkat dan namanya, jadi dua kelas
            // aktif tidak boleh sama.
            'nama_kelas' => ['required', SekolahAktif::unique('kelas', 'nama_kelas')
                ->where('id_tingkat', $this->input('id_tingkat'))->where('aktif', true)],
            'id_tingkat' => ['required', SekolahAktif::exists('tingkat', 'id_tingkat')],
            // Wali kelas dan semester harus milik sekolah yang sedang dibuka.
            'id_wali' => ['required', SekolahAktif::existsAktif('guru', 'id_guru')],
            'id_kuri' => ['nullable', SekolahAktif::exists('kurikulum', 'id_kuri')],
        ];
    }

    public function messages(): array
    {
        return [
            'id_wali.exists' => 'Guru tidak ditemukan di sekolah ini atau sudah nonaktif.',
            'id_tingkat.exists' => 'Tingkat tidak ditemukan di sekolah ini.',
            'id_kuri.exists' => 'Tahun ajaran tidak ditemukan di sekolah ini.',
            'nama_kelas.unique' => 'Kelas dengan nama ini sudah ada di tingkat itu.',
            'nama_kelas.required' => 'Nama Kelas harus diisi!',
            'id_wali.required' => 'Wali kelas harus dipilih!',
        ];
    }
}
