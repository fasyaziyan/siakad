<?php

namespace App\Http\Controllers;

use App\Http\Requests\KurikulumRequest;
use App\Models\Kurikulum;
use Haruncpi\LaravelIdGenerator\IdGenerator;
use App\Support\DataTablesSql;

use Illuminate\Http\Request;

class KurikulumController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Kurikulum::query(),
                [
                    'tahun_ajaran' => 'kurikulum.tahun_ajaran',
                    'semester' => 'kurikulum.semester',
                ],
                ['kurikulum.id_kuri'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return view('kurikulum.index');
    }

    public function create()
    {
        $kurikulum = Kurikulum::get();
        return view('kurikulum.create',compact('kurikulum'));
    }

    public function store(KurikulumRequest $request)
    {
        $id = IdGenerator::generate(['table' => 'kurikulum', 'field' => 'id_kuri', 'length' => 10, 'prefix' =>'KRK-']);

        $tahun_ajaran = $request->tahun_ajaran1.'/'.$request->tahun_ajaran2;

        $kurikulum = new Kurikulum;
        $kurikulum->id_kuri = $id;
        $kurikulum->tahun_ajaran = $tahun_ajaran;
        $kurikulum->semester = $request->semester;
        $kurikulum->save();

        return redirect()->route('kurikulum.index')->with('simpan', 'Data Berhasil Ditambah');
    }

    public function edit(Request $request, Kurikulum $kurikulum){
        $tahun_ajaran1 = substr($kurikulum->tahun_ajaran, 0, 4);
        $tahun_ajaran2 = substr($kurikulum->tahun_ajaran, 5, 4);
        $terkunci = $kurikulum->sudahDipakai();
        return view('kurikulum.edit', compact('kurikulum', 'tahun_ajaran1', 'tahun_ajaran2', 'terkunci'));
    }

    public function update(KurikulumRequest $request, Kurikulum $kurikulum){
        $tahun_ajaran = $request->tahun_ajaran1.'/'.$request->tahun_ajaran2;

        // Kurikulum yang sudah dipakai untuk nilai atau rapot tidak boleh
        // diedit, karena label rapot semester itu ikut berubah. Buat
        // kurikulum baru untuk semester berikutnya.
        $berubah = $tahun_ajaran !== $kurikulum->tahun_ajaran || $request->semester !== $kurikulum->semester;
        if ($berubah && $kurikulum->sudahDipakai()) {
            return back()->withInput()->withErrors(['semester' => 'Kurikulum ini sudah dipakai untuk nilai atau rapot, jadi tidak bisa diedit lagi. Untuk semester baru, buat kurikulum baru lewat Tambah Data.']);
        }

        // id_kuri tidak ikut diubah: form tidak mengirimnya, dan mengganti
        // kunci akan memutus kelas, nilai dan rapot yang memakainya.
        $kurikulum -> tahun_ajaran = $tahun_ajaran;
        $kurikulum-> semester = $request->semester;
        $kurikulum -> update();
        return redirect()->route('kurikulum.index')->with('edit', 'Data Berhasil Diubah');
    }

    public function destroy(Request $request, Kurikulum $kurikulum){
        $pemakaian = $kurikulum->pemakaian();
        if ($pemakaian !== []) {
            $rincian = collect($pemakaian)->map(fn ($jumlah, $jenis) => "$jumlah $jenis")->implode(', ');
            $pesan = "Kurikulum {$kurikulum->tahun_ajaran} {$kurikulum->semester} tidak bisa dihapus karena masih dipakai ($rincian).";

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['message' => $pesan], 422)
                : redirect()->back()->with('gagal', $pesan);
        }

        $kurikulum -> delete();

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->back();
    }
}
