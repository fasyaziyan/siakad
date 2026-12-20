<?php

namespace App\Http\Controllers;
use App\Models\Nilai;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Rapot;
use App\Models\KKM;
use App\Models\Jadwal;
use Yajra\DataTables\DataTables;
use Haruncpi\LaravelIdGenerator\IdGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Support\Carbon;

class NilaiController extends Controller
{
    public function store(Request $request){
        $request->validate([
            'id_mapel' => 'required|array|min:1',
            'nisn' => 'required|array',
            'nilai' => 'required|array',
        ]);

        // Form mengirim id_mapel per baris; semuanya harus mapel yang sama.
        $idMapel = collect($request->input('id_mapel'))->unique()->values();
        if ($idMapel->count() !== 1) {
            abort(422, 'Satu form nilai hanya untuk satu mapel.');
        }

        $mapel = Mapel::findOrFail($idMapel->first());
        $this->authorize('inputNilai', $mapel);

        // Kelas dan kurikulum diambil dari mapel di server, bukan dari hidden input.
        $id_kelas = $mapel->id_kelas;
        $id_kuri = Kelas::where('id_kelas', $id_kelas)->value('id_kuri');
        $nisnKelas = Siswa::where('id_kelas', $id_kelas)->pluck('nisn')->map(fn ($nisn) => (string) $nisn)->all();

        $nisn = $request->input('nisn');
        $nilai = $request->input('nilai');
        foreach ($nilai as $item => $value) {
            if (! in_array((string) ($nisn[$item] ?? ''), $nisnKelas, true)) {
                abort(422, 'Siswa tidak terdaftar di kelas mapel ini.');
            }
        }

        foreach ($nilai as $item => $value) {
            Nilai::updateOrCreate(['nisn' => $nisn[$item], 'id_mapel' => $mapel->id_mapel, 'id_kuri' => $id_kuri], ['id_kelas' => $id_kelas, 'nilai' => $value]);
        }
        return redirect()->route('raport.mapel')->with('success', 'Data Nilai Berhasil Ditambahkan');
    }
    
    public function shownilai (Request $request, $id_mapel){
        $mapel = Mapel::findOrFail($id_mapel);
        $this->authorize('inputNilai', $mapel);
        $siswa2 = Siswa::where('id_kelas', $mapel->id_kelas)->select('nisn')->get();
        $id_kuri = Kelas::where('id_kelas', $mapel->id_kelas)->select('id_kuri')->first();
        foreach ($siswa2 as $item => $value) {
            Nilai::firstOrCreate(['nisn' => $value->nisn, 'id_mapel' => $mapel->id_mapel, 'id_kuri' => $id_kuri->id_kuri], ['id_kelas' => $mapel->id_kelas]);
        }
        $siswa = Siswa::where('id_kelas', $mapel->id_kelas)->get();
        $jml = $siswa->count();
        // $detnilai = Nilai::rightJoin('siswa', 'siswa.nisn', '=', 'detnilai.nisn')->where('siswa.id_kelas' , $mapel->id_kelas)->get();
        $detnilai = Siswa::leftJoin('detnilai', 'detnilai.nisn', '=', 'siswa.nisn')->leftjoin('mapel', 'detnilai.id_mapel', '=', 'mapel.id_mapel')->where('siswa.id_kelas' , $mapel->id_kelas)->where('detnilai.id_mapel', $mapel->id_mapel)->where('detnilai.id_kuri', '=', $id_kuri->id_kuri)->orderBy('siswa.nama', 'asc')->get();
        // dd($id_kuri);
        return view('guru_new.nilai', compact('mapel', 'siswa', 'jml', 'detnilai'));
    }

    public function show (Request $request){
        if ($request->ajax()) {
            $data = Siswa::with('kelas.tingkat')->orderBy('id_kelas', 'asc')->orderBy('nama', 'asc')->get();
            return Datatables::of($data)
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        $kkm = Kkm::first()->set_kkm;
        return view('admin_new.raport', compact('kkm'));
    }

    public function shownilaiadmin (Request $request, $nisn){
        $siswa = Siswa::find($nisn);
        $kkm = Kkm::first()->set_kkm;
        // $siswa = Siswa::where('id_kelas', $mapel->id_kelas)->get();
        // $jml = $siswa->count();
        // $detnilai = Nilai::rightJoin('siswa', 'siswa.nisn', '=', 'detnilai.nisn')->where('siswa.id_kelas' , $mapel->id_kelas)->get();
        // $detnilai = Siswa::leftJoin('detnilai', 'detnilai.nisn', '=', 'siswa.nisn')->leftjoin('mapel', 'detnilai.id_mapel', '=', 'mapel.id_mapel')->where('siswa.id_kelas' , $mapel->id_kelas)->where('detnilai.id_mapel', $mapel->id_mapel)->get();
        $id_kelas = Siswa::where('nisn', $nisn)->value('id_kelas');
        $id_kuri = Kelas::where('id_kelas', $id_kelas)->value('id_kuri');
        $mapel2 = Mapel::where('id_kelas', $id_kelas)->select('id_mapel')->get();
        $mapel3 = [];
        foreach ($mapel2 as $item => $value) {
            $mapel3[] = $value->id_mapel;
        }
        foreach ($mapel3 as $item => $value) {
            Nilai::firstOrCreate(['nisn' => $nisn, 'id_mapel' => $value, 'id_kuri' => $id_kuri], ['id_kelas' => $id_kelas]);
        }
        Rapot::updateOrCreate(['nisn' => $nisn, 'id_kelas' => $id_kelas, 'id_kuri' => $id_kuri]);
        $nilai = Mapel::leftJoin('detnilai', 'mapel.id_mapel', '=', 'detnilai.id_mapel')->leftjoin('rapot', 'rapot.nisn', '=', 'detnilai.nisn')->where('mapel.id_kelas', '=', $id_kelas)->where('detnilai.nisn', '=', $nisn)->where('detnilai.id_kuri', '=', $id_kuri)->where('rapot.nisn', '=', $nisn)->where('rapot.id_kuri', '=', $id_kuri)->where('rapot.id_kelas', '=', $id_kelas)->get();
        // dd($nilai);
        $jumlah = [];
        foreach ($nilai as $key => $value) {
            $jumlah[$key] = $value->nilai;
        }
        $total = array_sum($jumlah);
        $rata_rata = $total / count($jumlah);
        Rapot::updateOrCreate(['nisn' => $nisn, 'id_kelas' => $id_kelas, 'id_kuri' => $id_kuri]);
        return view('admin_new.detail_raport', compact('siswa', 'nilai', 'kkm', 'rata_rata', 'total'));
    }

    public function nilaimapel (){
        $kelas = Kelas::get();
        return view('admin_new.nilai_mapel', compact('kelas'));
    }

    public function showmapel (Request $request, $id_kelas){
        if ($request->ajax()) {
            $data = Mapel::where('id_kelas', $id_kelas)->with('guru')->get();
            $kkm = Kkm::first()->set_kkm;
            return Datatables::of($data)
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return ;
    }

    public function showmapel_detail ($id_mapel){
        $mapel = Mapel::find($id_mapel);
        $id_kelas = Mapel::where('id_mapel', $id_mapel)->value('id_kelas');
        $id_kuri = Kelas::where('id_kelas', $id_kelas)->value('id_kuri');
        $siswa = Siswa::where('id_kelas', $id_kelas)->get();
        $siswa2 = [];
        foreach ($siswa as $item => $value) {
            $siswa2[] = $value->nisn;
        }
        foreach ($siswa2 as $item => $value) {
            Nilai::firstOrCreate(['nisn' => $value, 'id_mapel' => $id_mapel, 'id_kuri' => $id_kuri], ['id_kelas' => $id_kelas]);
        }
        $nilai = Siswa::leftJoin('detnilai', 'detnilai.nisn', '=', 'siswa.nisn')->leftjoin('mapel', 'detnilai.id_mapel', '=', 'mapel.id_mapel')->where('siswa.id_kelas' , $id_kelas)->where('detnilai.id_mapel', $id_mapel)->orderBy('siswa.nama', 'asc')->get();
        // dd($nilai);
        return view('admin_new.nilai_mapel_detail', compact('nilai', 'mapel', 'siswa'));
    }

    public function setkkm (Request $request)
    {
        $kkm = Kkm::find(1);
        $kkm->set_kkm = $request->set_kkm;
        $kkm->update();
        return redirect()->back();
    }

    public function jadwal (Request $request){
        if ($request->ajax()) {
            $data = Jadwal::get();
            return Datatables::of($data)
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        $jadwal = Jadwal::where('status', 'Active')->get();
        return view('admin_new.jadwal', compact('jadwal'));
    }

    public function store_jadwal (Request $request) {
        $jadwal = new Jadwal;
        $jadwal->judul = $request->judul;
        $jadwal->keterangan = $request->keterangan;
        $jadwal->tanggal_mulai = $request->tanggal_mulai;
        $jadwal->tanggal_selesai = $request->tanggal_selesai;
        $jadwal->status = 'Inactive';
        $jadwal->save();
        
        return redirect()->route('nilai.jadwal')->with('success', 'Jadwal berhasil ditambahkan');
    }

    public function update_jadwal ($id){
        $jadwal = Jadwal::find($id);
        if ($jadwal->status == 'Inactive') {
            $jadwal->status = 'Active';
        } else {
            $jadwal->status = 'Disabled';
        }
        $jadwal->update();

        return ;
    }

    public function delete_jadwal ($id){
        $jadwal = Jadwal::find($id);
        $jadwal->delete();
        return ;
    }
    
}