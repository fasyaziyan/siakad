<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HapusDataMaster;
use App\Support\WaktuSekolah;

use App\Http\Requests\UpdateKelasRequest;
use App\Http\Requests\StoreKelasRequest;
use App\Models\Kelas;
use App\Models\Guru;
use App\Models\Siswa;
use App\Models\Tingkat;
use App\Models\Kurikulum;
use App\Models\Nilai;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use App\Support\DataTablesSql;
use Illuminate\Support\Facades\DB;
use App\Support\IdMaster;

class KelasController extends Controller
{
    use HapusDataMaster;

    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Kelas::with('kurikulum', 'guru', 'tingkat')->filterAktif($request->query('status')),
                [
                    // Kolom "kelas.nama_kelas" di view sengaja tidak dipasang: engine lama
                    // mencarinya sebagai relasi `kelas` di baris Kelas, yang tidak ada,
                    // jadi kolom itu tidak pernah ikut dicari atau diurutkan.
                    'kurikulum.tahun_ajaran' => DB::table('kurikulum')->whereColumn('kurikulum.id_kuri', 'kelas.id_kuri')->select('kurikulum.tahun_ajaran'),
                    'guru.nama_guru' => DataTablesSql::namaGuru('kelas.id_wali'),
                ],
                ['kelas.id_kelas'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return view('kelas.index');
    }

    public function create()
    {
        $kelas = Kelas::get();
        $guru = Guru::aktif()->get();
        $tingkat = Tingkat::get();
        $kurikulum = Kurikulum::get();
        return view('kelas.create',compact('kelas', 'guru', 'tingkat', 'kurikulum'));
    }

    public function store(StoreKelasRequest $request)
    {
        $id = IdMaster::baru('kelas', 'id_kelas', 'KLS-', 6);

        $kelas = new Kelas;
        $kelas->id_kelas = $id;
        $kelas->id_wali = $request->id_wali;
        $kelas->id_tingkat = $request->id_tingkat;
        $kelas->nama_kelas = $request->nama_kelas;
        $kelas->id_kuri = $request->id_kuri;
        $kelas->save();

        return redirect()->route('kelas.index')->with('simpan', 'Data Berhasil Ditambah');
    }

    public function edit(Request $request, Kelas $kelas){
        $guru = Guru::untukPilihan($kelas->id_wali)->get();
        $tingkat = Tingkat::get();
        $kurikulum = Kurikulum::get();
        $semester_terkunci = $this->punyaNilai($kelas);
        return view('kelas.edit', compact('kelas', 'guru', 'tingkat', 'kurikulum', 'semester_terkunci'));
    }

    public function update(UpdateKelasRequest $request, Kelas $kelas){
        // Semester kelas yang sudah punya nilai diganti lewat Tutup semester,
        // supaya rapotnya dikunci dulu.
        if ((string) $request->id_kuri !== (string) $kelas->id_kuri && $this->punyaNilai($kelas)) {
            return back()->withInput()->withErrors(['id_kuri' => 'Kelas ini sudah punya nilai di semester sekarang. Ganti semester lewat halaman Akhir Semester (Tutup semester).']);
        }

        // id_kelas tidak ikut diubah: kolomnya tidak dikirim form (disabled),
        // dan mengganti kunci akan memutus siswa, mapel dan nilai yang memakainya.
        $kelas->id_wali = $request->id_wali;
        $kelas -> id_tingkat = $request->id_tingkat;
        $kelas -> nama_kelas = $request->nama_kelas;
        $kelas->id_kuri = $request->id_kuri;

        $kelas -> update();
        return redirect()->route('kelas.index')->with('edit', 'Data Berhasil Diubah');
    }

    private function punyaNilai(Kelas $kelas): bool
    {
        return $kelas->id_kuri !== null && Nilai::where('id_kelas', $kelas->id_kelas)
            ->where('id_kuri', $kelas->id_kuri)->whereNotNull('nilai')->exists();
    }

    /** Nonaktifkan atau aktifkan lagi kelas. */
    public function aktif(Request $request, Kelas $kelas){
        $aktif = $request->boolean('aktif');

        if (! $aktif) {
            $siswa = Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->count();
            if ($siswa > 0) {
                return back()->withErrors(['status_master' => "Kelas {$kelas->nama_kelas} masih punya $siswa siswa aktif. "
                    .'Pindahkan, naikkan atau luluskan siswanya dulu, lalu nonaktifkan lagi.']);
            }
        }

        $kelas->aktif = $aktif;
        $kelas->save();

        return back()->with('status_master', $aktif ? 'Kelas diaktifkan lagi.' : 'Kelas dinonaktifkan.');
    }

    public function destroy(Request $request, Kelas $kelas){
        return $this->hapusDataMaster($request, $kelas, trim("Kelas {$kelas->tingkat?->nama_tingkat} {$kelas->nama_kelas}"),
            'Kalau kelas ini tidak dipakai lagi, nonaktifkan saja dari halaman ubah kelas.');
    }

    public function detail_kelas(Kelas $kelas){
        $siswa = Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->orderBy('nama', 'asc')->get();
        return view('admin_new.detail_kelas', compact('siswa', 'kelas'));
    }

    public function absen(Kelas $kelas){
        $bulan = WaktuSekolah::sekarang()->format('F');
        $siswa = Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->orderBy('nama', 'asc')->get();
        $pdf = PDF::loadView('admin_new.absen', compact('siswa', 'kelas', 'bulan'));
        $pdf->setPaper('A4', 'landscape');
        return $pdf->stream($this->pdfFilename("Absensi ".$kelas->tingkat->nama_tingkat."-".$kelas->nama_kelas." ".$bulan.".pdf"));
    }
}
