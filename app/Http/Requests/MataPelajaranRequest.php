<?php

namespace App\Http\Requests;

use App\Models\MataPelajaran;
use App\Support\SekolahAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MataPelajaranRequest extends FormRequest
{
    /** Hak akses sudah dicek di route (middleware role:user). */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => $this->filled('kode') ? strtoupper(trim((string) $this->input('kode'))) : null,
            'nama' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama'))),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('mataPelajaran')?->id;

        return [
            'kode' => ['nullable', 'string', 'max:20', 'regex:/^[A-Z0-9.\-]+$/', SekolahAktif::unique('mata_pelajaran', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) use ($id) {
                // Tanpa membedakan huruf besar/kecil, di semua database.
                $ada = MataPelajaran::whereRaw('LOWER(nama) = ?', [mb_strtolower((string) $value)])
                    ->when($id, fn ($q) => $q->whereKeyNot($id))->exists();
                if ($ada) {
                    $fail('Mata pelajaran dengan nama ini sudah ada.');
                }
            }],
            'kelompok' => ['required', Rule::in(array_keys(MataPelajaran::KELOMPOK))],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'kriteria' => ['nullable', 'integer', 'between:0,100'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.regex' => 'Kode hanya boleh huruf, angka, titik dan tanda minus, tanpa spasi.',
            'kode.unique' => 'Kode ini sudah dipakai mata pelajaran lain.',
            'nama.required' => 'Nama mata pelajaran harus diisi.',
            'kriteria.integer' => 'Kriteria harus angka bulat.',
            'kriteria.between' => 'Kriteria harus 0 sampai 100.',
        ];
    }
}
