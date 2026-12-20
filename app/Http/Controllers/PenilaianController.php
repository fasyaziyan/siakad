<?php

namespace App\Http\Controllers;

use App\Models\MataPelajaran;
use App\Support\Penilaian;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

/**
 * Pengaturan penilaian sekolah oleh admin: kriteria ketercapaian bawaan,
 * kriteria tiap mata pelajaran, batas predikat A, B dan C, dan bobot nilai
 * akhir (tujuan pembelajaran dan sumatif akhir semester).
 */
class PenilaianController extends Controller
{
    public function edit()
    {
        $penilaian = Penilaian::untuk();
        $mataPelajaran = MataPelajaran::aktif()->urut()->get();

        return view('penilaian.edit', compact('penilaian', 'mataPelajaran'));
    }

    public function update(Request $request)
    {
        $validator = validator($request->all(), [
            'kriteria' => 'required|integer|between:0,100',
            'predikat' => 'required|array',
            'predikat.A' => 'required|integer|between:0,100',
            'predikat.B' => 'required|integer|between:0,100',
            'predikat.C' => 'required|integer|between:0,100',
            // Form selalu mengirimnya; kosong: bobot yang tersimpan tetap.
            'bobot_tp' => 'nullable|integer|between:0,100',
            'kriteria_mapel' => 'array',
            'kriteria_mapel.*' => 'nullable|integer|between:0,100',
        ], [
            'kriteria.required' => 'Kriteria bawaan harus diisi.',
            'kriteria.integer' => 'Kriteria harus angka bulat.',
            'kriteria.between' => 'Kriteria harus 0 sampai 100.',
            'predikat.*.required' => 'Batas predikat harus diisi.',
            'predikat.*.integer' => 'Batas predikat harus angka bulat.',
            'predikat.*.between' => 'Batas predikat harus 0 sampai 100.',
            'bobot_tp.integer' => 'Bobot harus angka bulat.',
            'bobot_tp.between' => 'Bobot harus 0 sampai 100.',
            'kriteria_mapel.*.integer' => 'Kriteria harus angka bulat.',
            'kriteria_mapel.*.between' => 'Kriteria harus 0 sampai 100.',
        ]);
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $p = $v->getData()['predikat'];
            if (! ($p['A'] > $p['B'] && $p['B'] > $p['C'])) {
                $v->errors()->add('predikat', 'Batas predikat harus urut: A lebih besar dari B, dan B lebih besar dari C.');
            }
        });
        $data = $validator->validate() + ['kriteria_mapel' => []];

        // Hanya mata pelajaran sekolah ini (saringan sekolah di model).
        $idSah = MataPelajaran::whereIn('id', array_keys($data['kriteria_mapel']))->pluck('id')->map(fn ($id) => (string) $id)->flip();

        DB::transaction(function () use ($data, $idSah) {
            Penilaian::simpan(SekolahAktif::get(), array_filter([
                'kriteria' => (int) $data['kriteria'],
                'predikat' => array_map('intval', $data['predikat']),
                'bobot_tp' => isset($data['bobot_tp']) ? (int) $data['bobot_tp'] : null,
            ], fn ($nilai) => $nilai !== null));

            foreach ($data['kriteria_mapel'] as $id => $kriteria) {
                if (! $idSah->has((string) $id)) {
                    continue;
                }
                MataPelajaran::whereKey($id)->update(['kriteria' => $kriteria === null || $kriteria === '' ? null : (int) $kriteria]);
            }
        });

        return redirect()->route('penilaian.edit')->with('success', 'Pengaturan penilaian disimpan.');
    }
}
