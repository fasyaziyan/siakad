<?php

namespace App\Http\Controllers;

use App\Http\Requests\MapelRequest;
use App\Models\Mapel;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Nilai;
use Illuminate\Support\Facades\DB;
use Haruncpi\LaravelIdGenerator\IdGenerator;
use App\Support\DataTablesSql;
use Illuminate\Http\Request;

class MapelController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Mapel::with('kelas.tingkat', 'guru'),
                [
                    'nama_mapel' => 'mapel.nama_mapel',
                    'kelas.tingkat.nama_tingkat' => DataTablesSql::tingkatKelas('mapel.id_kelas'),
                    'guru.nama_guru' => DataTablesSql::namaGuru('mapel.nip'),
                ],
                ['mapel.id_mapel'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        
        return view('mapel.index');
    }
    public function create()
    {
        $mapel = Mapel::get();
        $guru = Guru::get();
        $kelas = Kelas::with('tingkat')->get();
        return view('mapel.add',compact('guru', 'mapel', 'kelas'));
    }
    public function store(MapelRequest $request)
    {
        $id = IdGenerator::generate(['table' => 'mapel', 'field' => 'id_mapel', 'length' => 10, 'prefix' =>'MPL-']);

        $mapel = new Mapel;
        $mapel->id_mapel = $id;
        $mapel->nama_mapel = $request->nama_mapel;
        $mapel->nip = $request->nip;
        $mapel->id_kelas = $request->id_kelas;
        $mapel->save();
        // $mapel = ['Al-Quran Hadits', 'Aqidah Akhlaq', 'Fiqih', 'Sejarah Kebudayaan Islam', 'Pendidikan Kewarganegaraan', 'Bahasa Indonesia', 'Bahasa Arab', 'Bahasa Inggris', 'Matematika', 'Ilmu Pengetahuan Alam', 'Ilmu Pengetahuan Sosial', 'Seni Budaya', 'Pendidikan Jasmani', 'Informatika', 'Bahasa Jawa'];
        // foreach ($mapel as $key => $value) {
        //     $nip = Guru::inRandomOrder()->first()->nip;
        //     $mapel = new Mapel;
        //     $mapel->id_mapel = IdGenerator::generate(['table' => 'mapel', 'field' => 'id_mapel', 'length' => 10, 'prefix' =>'MPL-']);
        //     $mapel->nama_mapel = $value;
        //     $mapel->nip = $nip;
        //     $mapel->id_kelas = 'KLS-000006';
        //     $mapel->save();
        // }
        return redirect()->route('mapel.index')->with('simpan', 'Data Berhasil Ditambah');
    }
    public function edit(Request $request, Mapel $mapel){
        $guru = Guru::get();
        $kelas = Kelas::with('tingkat')->get();
        return view('mapel.edit', compact('mapel', 'guru', 'kelas'));
    }
    public function update(MapelRequest $request, Mapel $mapel){
        // id_mapel tidak ikut diubah: kolomnya tidak dikirim form (disabled),
        // dan mengganti kunci akan memutus nilai yang sudah ada.
        $mapel -> nama_mapel = $request->nama_mapel;
        $mapel -> nip = $request->nip;
        $mapel->id_kelas = $request->id_kelas;

        $mapel -> update();
        return redirect()->route('mapel.index')->with('edit', 'Data Berhasil Diubah');
    }
    public function destroy(Request $request, Mapel $mapel){
        // Mapel yang sudah punya nilai tidak boleh dihapus: nilai siswa akan
        // kehilangan mapelnya (detnilai.id_mapel jadi kosong).
        $jumlah = $mapel->jumlahNilai();
        if ($jumlah > 0) {
            $pesan = "Mapel {$mapel->nama_mapel} tidak bisa dihapus karena sudah punya $jumlah nilai siswa. "
                .'Kalau mapel ini tidak diajarkan lagi, biarkan saja datanya supaya rapot lama tetap lengkap.';

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['message' => $pesan], 422)
                : redirect()->back()->with('gagal', $pesan);
        }

        DB::transaction(function () use ($mapel) {
            // Baris nilai yang masih kosong (dibuat saat halaman input dibuka)
            // ikut dihapus, supaya tidak tertinggal tanpa mapel.
            Nilai::where('id_mapel', $mapel->id_mapel)->whereNull('nilai')->delete();
            $mapel->delete();
        });

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->back();
    }
}
