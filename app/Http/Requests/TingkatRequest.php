<?php

namespace App\Http\Requests;

use App\Support\KatalogMapel;
use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $tingkat = $this->route('tingkat');

        return [
            'nama_tingkat' => [
                'required',
                // Nama lama di luar jenjang boleh disimpan lagi apa adanya.
                Rule::in(array_filter([...$this->tingkatJenjang(), $tingkat?->nama_tingkat])),
                SekolahAktif::unique('tingkat', 'nama_tingkat')->ignore($tingkat?->id_tingkat, 'id_tingkat'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_tingkat.required' => 'Nama tingkat harus diisi!',
            'nama_tingkat.in' => 'Tingkat harus salah satu dari '.implode(', ', $this->tingkatJenjang()).'.',
            'nama_tingkat.unique' => 'Tingkat ini sudah ada.',
        ];
    }

    /** @return list<string> */
    private function tingkatJenjang(): array
    {
        return KatalogMapel::tingkat(SekolahAktif::get()->jenjang);
    }
}
