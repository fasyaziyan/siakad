<?php

namespace App\Http\Requests;

use App\Rules\TingkatValidate;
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
            'nama_kelas' => 'required',
            'id_tingkat' => ['required', new TingkatValidate],
            'nip' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kelas.required' => 'Nama Kelas harus diisi!',
            'nip.required' => 'NIP harus diisi!',
        ];
    }
}
