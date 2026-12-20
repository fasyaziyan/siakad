<?php

namespace App\Http\Controllers;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Guru;
use App\Models\Mapel;
use App\Models\Tingkat;
use App\Models\Jadwal;
use App\Models\Nilai;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\PersiapanSekolah;
use App\Support\SekolahAktif;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request){
        $siswa = Siswa::aktif()->count();
        // Data master nonaktif tidak dihitung dan tidak ditampilkan.
        $kelas = Kelas::aktif()->count();
        $guru = Guru::aktif()->count();
        $mapel = Mapel::aktif()->count();

        $list_kelas = Kelas::aktif()->leftJoin('tingkat', 'tingkat.id_tingkat', '=', 'kelas.id_tingkat')->select('kelas.id_kelas', 'kelas.nama_kelas', 'tingkat.nama_tingkat')->get();

        // Jumlah siswa per kelas, urut id_kelas, dalam satu query (dulu satu query per kelas).
        $siswa_kelas_count = json_encode(
            Kelas::aktif()->withCount(['siswa' => fn ($query) => $query->aktif()])->orderBy('id_kelas', 'asc')->pluck('siswa_count')->all()
        );

        $data_kelas = Kelas::aktif()->with('tingkat')->get();

        $date = Carbon::now('Asia/Jakarta');
        $date = $date->format('d-M-Y');

        $jadwal = Jadwal::where('status', 'Active')->get();

        // Admin sekolah yang belum selesai disiapkan melihat kemajuannya.
        $persiapan = Auth::guard('user')->check() && SekolahAktif::get()
            ? app(PersiapanSekolah::class)->kemajuan(SekolahAktif::get())
            : null;

        return view('dashboard', compact('siswa', 'kelas', 'guru', 'mapel', 'list_kelas', 'siswa_kelas_count', 'data_kelas', 'date', 'jadwal', 'persiapan'));
    }

    /**
     * Total nilai tiap siswa di kelas (mapel kelas itu, kurikulum kelas sekarang),
     * sebagai JSON {nama: total} dari total terbesar. Siswa tanpa nilai bernilai 0.
     *
     * Satu query agregat (dulu satu query per siswa). Bentuk hasilnya sengaja sama
     * dengan versi lama: siswa diurutkan nama dulu, nilai seri tetap urut nama
     * (arsort stabil), dan dua siswa dengan nama sama tergabung jadi satu key.
     */
    public function peringkat (Request $request){
        // Kelas sekolah lain atau tanpa id_kelas: 404, bukan error 500.
        $id_kuri = Kelas::findOrFail($request->id_kelas)->id_kuri;

        $total = Nilai::query()
            ->join('mapel', 'mapel.id_mapel', '=', 'detnilai.id_mapel')
            ->whereColumn('detnilai.id_siswa', 'siswa.id_siswa')
            ->where('mapel.id_kelas', $request->id_kelas)
            ->where('detnilai.id_kuri', $id_kuri)
            ->selectRaw('SUM(detnilai.nilai)');

        $siswa = Siswa::aktif()->where('id_kelas', $request->id_kelas)
            ->orderBy('nama', 'asc')
            ->orderBy('nisn', 'asc')
            ->select('nama')
            ->selectSub($total, 'total_nilai')
            ->toBase()
            ->get();

        $array_gabung = [];
        foreach ($siswa as $value) {
            // SUM di MySQL dikembalikan sebagai string; + 0 menjadikannya angka seperti sum() collection.
            $array_gabung[$value->nama] = $value->total_nilai === null ? 0 : $value->total_nilai + 0;
        }
        arsort($array_gabung);
        return $array_gabung;
    }

    public function index1()
    {
        return view('layout.login');
    }

    public function index_siswa(){
        $date = Carbon::now('Asia/Jakarta');
        $date = $date->format('d-M-Y');

        //List Nama Mapel
        $id_kelas = Auth::guard('siswa')->user()->id_kelas;
        $list_mapel = Mapel::where('id_kelas', $id_kelas)->get();
        $mapel = [];
        foreach ($list_mapel as $item => $value) {
            $mapel[] = $value->nama_mapel;
        }
        $mapel = json_encode($mapel);

        $id_kuri = Kelas::where('id_kelas', $id_kelas)->value('id_kuri');

        // Total nilai per mapel kelas ini dalam satu query (dulu satu query per mapel).
        $total_mapel = Nilai::where('id_kuri', $id_kuri)
            ->where('id_kelas', $id_kelas)
            ->whereIn('id_mapel', $list_mapel->pluck('id_mapel'))
            ->groupBy('id_mapel')
            ->selectRaw('id_mapel, SUM(nilai) as total')
            ->toBase()
            ->pluck('total', 'id_mapel');

        $jumlah_siswa = Siswa::aktif()->where('id_kelas', $id_kelas)->count();
        $nilai_rata = [];
        foreach ($list_mapel as $value) {
            $total = $total_mapel[$value->id_mapel] ?? null;
            $nilai_rata[] = ($total === null ? 0 : $total + 0) / $jumlah_siswa;
        }
        $nilai_rata = json_encode($nilai_rata);
        return view('dashboard2', compact('date', 'mapel', 'nilai_rata'));
    }
}
