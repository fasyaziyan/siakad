<?php

namespace App\Http\Requests;

use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Satu mapel di satu kelas (penugasan mengajar): mata pelajaran dari
 * katalog, kelas dan guru pengajarnya.
 */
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
        $mapel = $this->route('mapel');

        return [
            // Mata pelajaran, guru dan kelas harus milik sekolah yang sedang dibuka.
            // Hanya yang aktif, kecuali yang sudah dipilih sebelumnya.
            'id_mata_pelajaran' => [
                'required',
                SekolahAktif::existsAktif('mata_pelajaran', 'id', $mapel?->id_mata_pelajaran),
                // Satu mata pelajaran sekali saja di satu kelas.
                SekolahAktif::unique('mapel', 'id_mata_pelajaran')
                    ->where('id_kelas', (string) $this->input('id_kelas'))
                    ->ignore($mapel?->id_mapel, 'id_mapel'),
            ],
            'id_guru' => ['required', SekolahAktif::existsAktif('guru', 'id_guru', $mapel?->id_guru)],
            'id_kelas' => ['required', SekolahAktif::existsAktif('kelas', 'id_kelas', $mapel?->id_kelas)],
        ];
    }

    public function messages(): array
    {
        return [
            'id_mata_pelajaran.required' => 'Mata pelajaran harus dipilih!',
            'id_mata_pelajaran.exists' => 'Mata pelajaran tidak ditemukan di sekolah ini atau sudah nonaktif.',
            'id_mata_pelajaran.unique' => 'Mata pelajaran ini sudah ada di kelas itu.',
            'id_guru.exists' => 'Guru tidak ditemukan di sekolah ini atau sudah nonaktif.',
            'id_kelas.exists' => 'Kelas tidak ditemukan di sekolah ini atau sudah nonaktif.',
            'id_guru.required' => 'Guru pengajar harus dipilih!',
            'id_kelas.required' => 'Kelas harus diisi!',
        ];
    }
}
