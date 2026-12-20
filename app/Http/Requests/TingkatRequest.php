<?php

namespace App\Http\Requests;

use App\Rules\TingkatRule;
use Illuminate\Foundation\Http\FormRequest;

class TingkatRequest extends FormRequest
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
            'nama_tingkat' => ['required', new TingkatRule],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_tingkat.required' => 'Nama tingkat harus diisi!',
            'nama_tingkat.unique' => 'Nama tingkat Sudah ada!',
        ];
    }
}
