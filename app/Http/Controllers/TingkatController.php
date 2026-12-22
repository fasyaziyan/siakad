<?php

namespace App\Http\Controllers;

use App\Http\Requests\TingkatRequest;
use App\Models\Tingkat;
use App\Support\DataTablesSql;
use App\Support\IdMaster;
use App\Support\KatalogMapel;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;

class TingkatController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Tingkat::query(),
                [
                    'id_tingkat' => 'tingkat.id_tingkat',
                    'nama_tingkat' => 'tingkat.nama_tingkat',
                ],
                ['tingkat.id_tingkat'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        $pilihan = $this->pilihan();

        return view('tingkat.index', compact('pilihan'));
    }

    public function create(){
        $pilihan = $this->pilihan();

        return view('tingkat.create', compact('pilihan'));
    }

    public function store(TingkatRequest $request){
        $id = IdMaster::baru('tingkat', 'id_tingkat', 'TKT-', 4);

        $tingkat = new Tingkat;
        $tingkat->id_tingkat = $id;
        $tingkat->nama_tingkat = $request->nama_tingkat;
        $tingkat->save();

        return redirect()->route('tingkat.index')->with('simpan', 'Data Berhasil Ditambah');
    }

    public function edit(Request $request, Tingkat $tingkat){
        $pilihan = $this->pilihan($tingkat);

        return view('tingkat.edit', compact('tingkat', 'pilihan'));
    }

    public function update(TingkatRequest $request, Tingkat $tingkat){
        // id_tingkat tidak ikut diubah: kolomnya tidak dikirim form (disabled),
        // dan mengganti kunci akan memutus kelas yang memakainya.
        $tingkat->nama_tingkat = $request->nama_tingkat;
        $tingkat->update();

        return redirect()->route('tingkat.index')->with('edit', 'Data Berhasil Diubah');
    }

    /**
     * Tingkat menurut jenjang sekolah yang belum dibuat. Saat mengubah, nama
     * tingkat itu sendiri ikut, juga kalau di luar jenjang (data lama).
     *
     * @return list<string>
     */
    private function pilihan(?Tingkat $tingkat = null): array
    {
        $dipakai = Tingkat::when($tingkat, fn ($q) => $q->whereKeyNot($tingkat->id_tingkat))->pluck('nama_tingkat')->all();
        $semua = KatalogMapel::tingkat(SekolahAktif::get()->jenjang);
        if ($tingkat && ! in_array($tingkat->nama_tingkat, $semua, true)) {
            array_unshift($semua, $tingkat->nama_tingkat);
        }

        return array_values(array_diff($semua, $dipakai));
    }

    public function destroy(Tingkat $tingkat){
        $tingkat -> delete();
        return redirect()->back();
    }
}
