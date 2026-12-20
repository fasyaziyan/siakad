<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Jadwal;
use App\Services\RapotService;
use Illuminate\Support\Facades\Auth;

use App\Support\DataTablesSql;
use Illuminate\Http\Request;

class WaliController extends Controller
{
    public function index_rapot (Request $request, RapotService $rapot){
        $guru = Auth::guard('guru')->user();
        $kelas = Kelas::aktif()->with('tingkat')->where('id_wali', $guru->id_guru)->get();
        $lulus_keluar = $this->siswaLulusKeluar($guru, $rapot);
        return view('wali.index', compact('kelas', 'lulus_keluar'));
    }

    /**
     * Siswa lulus atau keluar yang wali kelas terakhirnya guru ini, terbaru
     * dulu, dengan semester terakhirnya.
     */
    private function siswaLulusKeluar(Guru $guru, RapotService $rapot)
    {
        $idGuru = $guru->getKey();

        return Siswa::where('status', '!=', Siswa::AKTIF)
            ->where(function ($query) use ($idGuru) {
                $query->whereIn('id_siswa', RiwayatKelas::where('id_wali', $idGuru)->select('id_siswa'))
                    ->orWhereIn('id_kelas', Kelas::where('id_wali', $idGuru)->select('id_kelas'));
            })
            ->orderByDesc('tanggal_keluar')->orderBy('nama')
            ->get()
            ->filter(fn (Siswa $siswa) => $guru->can('wali', $siswa))
            ->map(fn (Siswa $siswa) => (object) [
                'siswa' => $siswa,
                'terakhir' => $rapot->daftarSemester($siswa)->last(),
            ])
            ->values();
    }

    public function index_kelas (Request $request, Kelas $kelas){
        $this->authorize('wali', $kelas);
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Siswa::aktif()->where('siswa.id_kelas', $kelas->id_kelas),
                [
                    'nisn' => 'siswa.nisn',
                    'nama' => 'siswa.nama',
                ],
                ['siswa.nama', 'siswa.id_siswa'],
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
        $siswa = Siswa::findOrFail($request->id_siswa);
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
