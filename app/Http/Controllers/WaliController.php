<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Jadwal;
use App\Services\RapotService;
use Illuminate\Support\Facades\Auth;

use Yajra\DataTables\DataTables;
use Illuminate\Http\Request;

class WaliController extends Controller
{
    public function index_rapot (Request $request){
        $kelas = Kelas::where('nip', Auth::guard('guru')->user()->nip)->get();
        return view('wali.index', compact('kelas'));
    }

    public function index_kelas (Request $request, Kelas $kelas){
        $this->authorize('wali', $kelas);
        if ($request->ajax()) {
            $data = Siswa::where('id_kelas', $kelas->id_kelas)->orderBy('nama', 'asc')->get();
            return Datatables::of($data)
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return;
    }

    public function detail_rapot (RapotService $rapot, Siswa $siswa){
        $this->authorize('wali', $siswa);
        $rapot->siapkanBaris($siswa);
        $jadwal = Jadwal::where('status', 'Active')->get();
        return view('wali.detail_rapot', $rapot->kelasSekarang($siswa)->toView() + compact('siswa', 'jadwal'));
    }

    public function set_catatan (Request $request, RapotService $rapot)
    {
        $siswa = Siswa::findOrFail($request->nisn);
        $this->authorize('wali', $siswa);

        // Kelas dan kurikulum diambil dari data siswa, bukan dari hidden input.
        $rapot->simpanCatatan($siswa, [
            'keterangan' => $request->keterangan,
            'sakit' => $request->sakit,
            'izin' => $request->izin,
            'alpa' => $request->alpa,
        ]);
        return ;
    }

    public function cetak(RapotService $rapot, Siswa $siswa){
        $this->authorize('wali', $siswa);
        return $rapot->cetak($siswa, $rapot->kelasSekarang($siswa));
    }

    public function profil_siswa (Request $request, Siswa $siswa){
        $this->authorize('wali', $siswa);
        return view('wali.profil_siswa', compact('siswa'));
    }
}
