<?php

namespace App\Http\Controllers;

use App\Http\Requests\TingkatRequest;
use App\Models\Tingkat;
use App\Support\DataTablesSql;
use Haruncpi\LaravelIdGenerator\IdGenerator;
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
        $tingkat = Tingkat::count();
        return view('tingkat.index', compact('tingkat'));
    }

    public function create(){
        $tingkat = Tingkat::get();
        return view('tingkat.create', compact('tingkat'));
    }

    public function store(TingkatRequest $request){
        $id = IdGenerator::generate(['table' => 'tingkat', 'field' => 'id_tingkat', 'length' => 8, 'prefix' =>'TKT-']);

        $tingkat = new Tingkat;
        $tingkat->id_tingkat = $id;
        $tingkat->nama_tingkat = $request->nama_tingkat;
        $tingkat->save();

        return redirect()->route('tingkat.index')->with('simpan', 'Data Berhasil Ditambah');
    }

    public function edit(Request $request, Tingkat $tingkat){
        return view('tingkat.edit', compact('tingkat'));
    }

    public function update(TingkatRequest $request, Tingkat $tingkat){
        // id_tingkat tidak ikut diubah: kolomnya tidak dikirim form (disabled),
        // dan mengganti kunci akan memutus kelas yang memakainya.
        $tingkat->nama_tingkat = $request->nama_tingkat;
        $tingkat->update();

        return redirect()->route('tingkat.index')->with('edit', 'Data Berhasil Diubah');
    }

    public function destroy(Tingkat $tingkat){
        $tingkat -> delete();
        return redirect()->back();
    }
}
