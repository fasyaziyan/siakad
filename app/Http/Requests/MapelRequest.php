<?php

namespace App\Http\Requests;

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
            'nip' => 'required',
            'id_kelas' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'nama_mapel.required' => 'Nama mapel harus diisi!',
            'nip.required' => 'NIP harus diisi!',
            'id_kelas.required' => 'Kelas harus diisi!',
        ];
    }
}
