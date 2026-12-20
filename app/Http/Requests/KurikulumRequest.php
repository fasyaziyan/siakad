<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KurikulumRequest extends FormRequest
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
            'tahun_ajaran1' => 'required|numeric',
            'tahun_ajaran2' => 'required|numeric',
            'semester' => 'required',
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran1.required' => 'Tahun ajaran 1 harus diisi',
            'tahun_ajaran1.numeric' => 'Tahun ajaran harus berupa angka',
            'tahun_ajaran2.required' => 'Tahun ajaran 2 harus diisi',
            'tahun_ajaran2.numeric' => 'Tahun ajaran harus berupa angka',
            'semester.required' => 'Semester harus diisi',
        ];
    }
}
