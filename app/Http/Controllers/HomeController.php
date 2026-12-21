<?php

namespace App\Http\Controllers;

use App\Support\WaktuSekolah;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Guru;
use App\Models\Mapel;
use App\Models\Tingkat;
use App\Models\Jadwal;
use App\Models\Nilai;
use App\Models\Pengumuman;
use App\Models\Rapot;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\PersiapanSekolah;
use App\Services\PresensiHarian;
use App\Services\RapotService;
use App\Support\ModulSekolah;
use App\Support\Penilaian;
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

        // Guru hanya memilih kelas yang dia walikan atau ajar (siswa perlu perhatian).
        $data_kelas = Kelas::aktif()->with('tingkat')
            ->when(Auth::guard('guru')->user(), fn ($q, $guru) => $q->whereIn('id_kelas', $this->kelasGuru($guru)->keys()))
            ->get();

        $date = WaktuSekolah::sekarang();
        $date = $date->format('d-M-Y');

        $jadwal = Jadwal::where('status', 'Active')->get();

        // Admin sekolah yang belum selesai disiapkan melihat kemajuannya.
        $persiapan = Auth::guard('user')->check() && SekolahAktif::get()
            ? app(PersiapanSekolah::class)->kemajuan(SekolahAktif::get())
            : null;

        $data = compact('siswa', 'kelas', 'guru', 'mapel', 'list_kelas', 'siswa_kelas_count', 'data_kelas', 'date', 'jadwal', 'persiapan');

        // Guru di sekolah yang memakai pengumuman: pengumuman dan agenda terbaru.
        if (($akunGuru = Auth::guard('guru')->user()) && ModulSekolah::nyala('pengumuman')) {
            $data['pengumuman'] = Pengumuman::untukDibaca($akunGuru, 5);
            $data['agenda'] = Pengumuman::agenda($akunGuru);
        }

        return view('dashboard', $data);
    }

    /** Alpa sebanyak ini atau lebih di semester berjalan masuk daftar perhatian. */
    public const ALPA_PERHATIAN = 3;

    /**
     * Siswa aktif di kelas yang perlu perhatian di semester berjalan: punya
     * nilai di bawah kriteria mata pelajarannya, atau alpa minimal
     * ALPA_PERHATIAN hari. Menggantikan peringkat kelas (total nilai).
     *
     * JSON list {nama, di_bawah, mapel, alpa}, yang paling banyak nilai di
     * bawah kriteria dulu, lalu alpa terbanyak, lalu nama. Jumlah query tetap,
     * berapa pun siswa dan mapelnya.
     */
    public function perhatian (Request $request){
        // Kelas sekolah lain atau tanpa id_kelas: 404, bukan error 500.
        $kelas = Kelas::findOrFail($request->id_kelas);
        $penilaian = Penilaian::untuk();

        // Guru: wali kelas melihat semua mapel kelasnya; guru pengajar hanya
        // mapel yang dia ajar di kelas itu; guru lain 403.
        $mapelGuru = null;
        if ($guru = Auth::guard('guru')->user()) {
            $akses = $this->kelasGuru($guru)->get($kelas->id_kelas);
            abort_if($akses === null, 403, 'Kamu hanya bisa melihat kelas yang kamu walikan atau ajar.');
            $mapelGuru = $akses === 'wali' ? null : $akses;
        }

        $kurang = Nilai::query()
            ->join('mapel', 'mapel.id_mapel', '=', 'detnilai.id_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'mapel.id_mata_pelajaran')
            ->where('mapel.id_kelas', $kelas->id_kelas)
            ->where('detnilai.id_kuri', $kelas->id_kuri)
            ->when($mapelGuru !== null, fn ($q) => $q->whereIn('mapel.id_mapel', $mapelGuru))
            ->whereNotNull('detnilai.nilai')
            ->orderBy('mata_pelajaran.urutan')->orderBy('mapel.nama_mapel')
            ->toBase()
            ->get(['detnilai.id_siswa', 'detnilai.nilai', 'mapel.nama_mapel', 'mata_pelajaran.kriteria'])
            ->filter(fn ($n) => $n->nilai < $penilaian->kriteriaMapel($n->kriteria))
            ->groupBy(fn ($n) => (string) $n->id_siswa);

        $alpa = Rapot::where('id_kelas', $kelas->id_kelas)->where('id_kuri', $kelas->id_kuri)
            ->toBase()->pluck('alpa', 'id_siswa')->mapWithKeys(fn ($a, $id) => [(string) $id => (int) $a]);

        return Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->orderBy('nama')->get(['id_siswa', 'nama'])
            ->map(function (Siswa $siswa) use ($kurang, $alpa) {
                $mapel = $kurang->get((string) $siswa->id_siswa, collect())->pluck('nama_mapel')->unique()->values();

                return [
                    'nama' => $siswa->nama,
                    'di_bawah' => $mapel->count(),
                    'mapel' => $mapel->implode(', '),
                    'alpa' => $alpa->get((string) $siswa->id_siswa, 0),
                ];
            })
            ->filter(fn ($baris) => $baris['di_bawah'] > 0 || $baris['alpa'] >= self::ALPA_PERHATIAN)
            ->sortBy([['di_bawah', 'desc'], ['alpa', 'desc'], ['nama', 'asc']])
            ->values();
    }

    /**
     * Kelas aktif yang boleh dilihat guru di daftar siswa perlu perhatian:
     * id_kelas => 'wali' (semua mapel) atau daftar id_mapel yang dia ajar.
     *
     * @return \Illuminate\Support\Collection<string, 'wali'|list<string>>
     */
    private function kelasGuru(Guru $guru)
    {
        $wali = Kelas::aktif()->where('id_wali', $guru->getKey())->pluck('id_kelas')
            ->mapWithKeys(fn ($id) => [(string) $id => 'wali']);
        $ajar = Mapel::aktif()->where('id_guru', $guru->getKey())
            ->whereIn('id_kelas', Kelas::aktif()->select('id_kelas'))
            ->get(['id_mapel', 'id_kelas'])
            ->groupBy(fn (Mapel $m) => (string) $m->id_kelas)
            ->map(fn ($mapel) => $mapel->pluck('id_mapel')->map(fn ($id) => (string) $id)->all());

        return $wali->union($ajar);
    }

    public function index1()
    {
        return view('layout.login');
    }

    /**
     * Dashboard siswa: rapor terbit terakhir, kehadiran semester ini,
     * pengumuman dan agenda. Nilai semester berjalan tidak ditampilkan
     * sebelum rapornya diterbitkan sekolah.
     */
    public function index_siswa(RapotService $rapot){
        $akun = Auth::guard('siswa')->user();
        $id_kuri = Kelas::where('id_kelas', $akun->id_kelas)->value('id_kuri');

        $raporTerakhir = $rapot->semesterTerbit($akun)->last();

        // Modul sekolah: kehadiran semester ini, pengumuman dan agenda.
        $modul = ModulSekolah::untuk();
        $presensi = $modul->pakai('presensi') && $id_kuri !== null
            ? app(PresensiHarian::class)->jumlah($id_kuri, [$akun->id_siswa])[(string) $akun->id_siswa]
            : null;
        $pengumuman = $modul->pakai('pengumuman') ? Pengumuman::untukDibaca($akun, 5) : null;
        $agenda = $modul->pakai('pengumuman') ? Pengumuman::agenda($akun) : collect();

        return view('dashboard2', compact('raporTerakhir', 'presensi', 'pengumuman', 'agenda'));
    }
}
