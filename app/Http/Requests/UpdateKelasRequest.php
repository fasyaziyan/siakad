<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKelasRequest extends FormRequest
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
            'nama_kelas' => 'required',
            'nip' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kelas.required' => 'Nama Kelas harus diisi!',
            'tahun.required' => 'Tahun harus diisi!',
            'nip.required' => 'NIP harus diisi!',
        ];
    }
}
