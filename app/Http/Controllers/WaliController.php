<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Jadwal;
use App\Services\RapotService;
use Illuminate\Support\Facades\Auth;

use App\Support\DataTablesSql;
use Illuminate\Http\Request;

class WaliController extends Controller
{
    public function index_rapot (Request $request){
        $kelas = Kelas::with('tingkat')->where('nip', Auth::guard('guru')->user()->nip)->get();
        return view('wali.index', compact('kelas'));
    }

    public function index_kelas (Request $request, Kelas $kelas){
        $this->authorize('wali', $kelas);
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Siswa::where('siswa.id_kelas', $kelas->id_kelas),
                [
                    'nisn' => 'siswa.nisn',
                    'nama' => 'siswa.nama',
                ],
                ['siswa.nama', 'siswa.nisn'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return;
    }

    public function detail_rapot (Request $request, RapotService $rapot, Siswa $siswa){
        $this->authorize('wali', $siswa);
        $rapot->siapkanBaris($siswa);
        $jadwal = Jadwal::where('status', 'Active')->get();
        $daftar_semester = $rapot->daftarSemester($siswa);
        return view('wali.detail_rapot', $rapot->semester($siswa, $this->semesterDipilih($request))->toView()
            + compact('siswa', 'jadwal', 'daftar_semester'));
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

    public function cetak(Request $request, RapotService $rapot, Siswa $siswa){
        $this->authorize('wali', $siswa);
        return $rapot->cetak($siswa, $rapot->semester($siswa, $this->semesterDipilih($request)));
    }

    public function profil_siswa (Request $request, Siswa $siswa){
        $this->authorize('wali', $siswa);
        return view('wali.profil_siswa', compact('siswa'));
    }
}
