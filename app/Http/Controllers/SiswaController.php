<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HapusDataMaster;
use App\Support\AksesLulus;
use App\Support\FotoProfil;

use App\Http\Requests\UpdateSiswaRequest;
use App\Http\Requests\StoreSiswaRequest;
use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\Kelas;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\Nilai;
use App\Services\KunciRapot;
use App\Models\PenerbitanRapor;
use App\Services\RapotData;
use App\Services\RapotService;
use App\Services\SalinanDataSiswa;
use App\Services\StatusSiswa;
use App\Support\DataTablesSql;
use App\Support\KelengkapanData;
use App\Support\PasswordAwal;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;

class SiswaController extends Controller
{
    use HapusDataMaster;

    public function index(Request $request) {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                KelengkapanData::saringSiswa(Siswa::query()->with('kelas.tingkat')->filterStatus($request->query('status')), $request->query('kurang')),
                DataTablesSql::kolomSiswa(),
                ['siswa.id_kelas', 'siswa.nama', 'siswa.id_siswa'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return view('siswa.index', ['kurang' => KelengkapanData::ringkasanSiswa()]);
    }

    /**
     * Form catat lulus atau keluar, atau status siswa yang sudah lulus/keluar
     * dengan tombol untuk membatalkannya.
     */
    public function status(StatusSiswa $status, Siswa $siswa){
        $siswa->load('kelas.tingkat', 'kelas.kurikulum');
        $isi = $siswa->isAktif() ? $status->isiSemesterBerjalan($siswa) : null;
        return view('siswa.status', compact('siswa', 'isi'));
    }

    public function simpan_status(Request $request, StatusSiswa $status, Siswa $siswa){
        $request->validate([
            'status' => 'required|in:'.Siswa::LULUS.','.Siswa::KELUAR,
            'tanggal_keluar' => 'required|date',
            'keterangan_keluar' => 'nullable|string|max:255|required_if:status,'.Siswa::KELUAR,
        ], [
            'status.required' => 'Pilih lulus atau keluar!',
            'status.in' => 'Pilih lulus atau keluar!',
            'tanggal_keluar.required' => 'Tanggal harus diisi!',
            'tanggal_keluar.date' => 'Tanggal tidak valid!',
            'keterangan_keluar.required_if' => 'Alasan keluar harus diisi, misalnya pindah ke sekolah lain.',
            'keterangan_keluar.max' => 'Keterangan paling panjang 255 huruf.',
        ]);

        $status->keluarkan($siswa, $request->input('status'), $request->input('tanggal_keluar'),
            $request->input('keterangan_keluar'), Auth::guard('user')->user()?->name);

        return redirect()->route('siswa.index')->with('edit', $siswa->nama.' dicatat '.strtolower($siswa->namaStatus()).'.');
    }

    /**
     * Batalkan lulus atau keluar (misalnya salah pilih siswa).
     */
    public function aktifkan(StatusSiswa $status, Siswa $siswa){
        $status->aktifkan($siswa);
        return redirect()->route('siswa.index')->with('edit', $siswa->nama.' aktif lagi di kelas '.$siswa->kelas?->tingkat?->nama_tingkat.' '.$siswa->kelas?->nama_kelas.'.');
    }

    public function create(){
        $kelas = Kelas::aktif()->with('tingkat')->get();
        return view('siswa.add', compact('kelas'));
    }

    public function store(StoreSiswaRequest $request)
    {
        $pass = PasswordAwal::buat();
        $bypass = Hash::make($pass);

        $siswa = new Siswa;
        $siswa->fill($request->only(['nis', 'nik', 'tanggal_masuk', 'telepon_ortu']));
        $siswa->nisn = $request->nisn;
        $siswa->nama = $request->nama;
        $siswa->jenis_kelamin = $request->jenis_kelamin;
        $siswa->tempat_lahir = $request->tempat_lahir;
        $siswa->tanggal_lahir = $request->tanggal_lahir;
        $siswa->alamat = $request->alamat;
        $siswa->telepon = $request->telepon;
        $siswa->agama = $request->agama;
        $siswa->nama_ayah = $request->nama_ayah;
        $siswa->nama_ibu = $request->nama_ibu;
        $siswa->id_kelas = $request->id_kelas;
        $siswa->email = $request->email;
        $siswa->password = $bypass;
        $siswa->harus_ganti_password = true;

        if ($request->hasFile('foto')) {
            $siswa->foto = FotoProfil::simpan($request->file('foto'), 'siswa');
        } else {
            $siswa->foto = 'default.png';
        }

        $siswa->save();
        return redirect()->route('siswa.index')
            ->with('simpan', 'Data Berhasil Ditambah')
            ->with('password_awal', ['email' => $siswa->nisn, 'password' => $pass]);
    }
    public function edit(Request $request, Siswa $siswa){
        $kelas = Kelas::untukPilihan($siswa->id_kelas)->with('tingkat')->get();
        return view('siswa.edit', compact('siswa', 'kelas'));
    }

    /** Salinan semua data satu siswa, untuk siswa atau orang tua yang memintanya (UU PDP). */
    public function salinan(SalinanDataSiswa $salinan, Siswa $siswa)
    {
        $nama = Str::slug((string) $siswa->nama) ?: 'siswa';

        return response()->download($salinan->buat($siswa), "data-{$nama}.zip", [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'no-store, private',
        ])->deleteFileAfterSend();
    }

    public function update(UpdateSiswaRequest $request, Siswa $siswa){
        $siswa->fill($request->only(['nis', 'nik', 'tanggal_masuk', 'telepon_ortu']));
        $siswa->nisn = $request->nisn;
        $siswa->nama = $request->nama;
        $siswa->jenis_kelamin = $request->jenis_kelamin;
        $siswa->tempat_lahir = $request->tempat_lahir;
        $siswa->tanggal_lahir = $request->tanggal_lahir;
        $siswa->alamat = $request->alamat;
        $siswa->telepon = $request->telepon;
        $siswa->agama = $request->agama;
        $siswa->nama_ayah = $request->nama_ayah;
        $siswa->nama_ibu = $request->nama_ibu;
        // Kelas tidak diubah dari form ini, tapi lewat Pindah kelas atau
        // Kenaikan kelas, supaya riwayat rapot tercatat dengan benar.
        $siswa->email = $request->email;

        if ($request->hasFile('foto')) {
            // Foto lama diambil dari database, bukan dari input oldfoto.
            FotoProfil::hapus('siswa', $siswa->getOriginal('foto'));
            $siswa->foto = FotoProfil::simpan($request->file('foto'), 'siswa');
        }
        // Tanpa foto baru, foto lama tetap (dulu diganti default.png).

        $siswa->update();
        return redirect()->route('siswa.index')->with('edit', 'Data Berhasil Diubah');
    }
    /**
     * Pindah kelas di semester yang sama (misalnya salah kelas atau pindah di
     * tengah semester). Naik kelas ke semester baru lewat halaman Akhir Semester.
     */
    public function pindah(Siswa $siswa){
        abort_unless($siswa->isAktif(), 422, 'Siswa ini sudah lulus atau keluar. Batalkan dulu dari menu Lulus/Keluar.');
        $siswa->load('kelas.tingkat', 'kelas.kurikulum');
        $kelas = $this->kelasPindah($siswa);
        $nilai_terisi = Nilai::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $siswa->kelas?->id_kuri)
            ->where('id_kelas', $siswa->id_kelas)->whereNotNull('nilai')->count();
        return view('siswa.pindah', compact('siswa', 'kelas', 'nilai_terisi'));
    }

    public function simpan_pindah(Request $request, KunciRapot $kunci, Siswa $siswa){
        abort_unless($siswa->isAktif(), 422, 'Siswa ini sudah lulus atau keluar. Batalkan dulu dari menu Lulus/Keluar.');
        $request->validate(['id_kelas' => 'required'], ['id_kelas.required' => 'Pilih kelas tujuan!']);
        $tujuan = $this->kelasPindah($siswa)->firstWhere('id_kelas', $request->input('id_kelas'));
        if ($tujuan === null) {
            return back()->withErrors(['id_kelas' => 'Kelas tujuan harus kelas lain di semester yang sama.']);
        }
        if ($kunci->terkunci($siswa->id_siswa, $tujuan->id_kuri)) {
            return back()->withErrors(['id_kelas' => 'Rapot siswa ini di semester sekarang sudah dikunci.']);
        }

        $siswa->id_kelas = $tujuan->id_kelas;
        $siswa->save();
        return redirect()->route('siswa.index')->with('edit', 'Siswa dipindah ke kelas '.$tujuan->tingkat?->nama_tingkat.' '.$tujuan->nama_kelas);
    }

    private function kelasPindah(Siswa $siswa)
    {
        $idKuri = Kelas::whereKey($siswa->id_kelas)->value('id_kuri');
        return Kelas::aktif()->with('tingkat')->where('id_kuri', $idKuri)->whereNotNull('id_kuri')
            ->where('id_kelas', '!=', $siswa->id_kelas)->get();
    }

    public function destroy(Request $request, Siswa $siswa){
        return $this->hapusDataMaster($request, $siswa, "Siswa {$siswa->nama}",
            'Kalau siswa ini tidak bersekolah di sini lagi, catat lewat tombol Lulus/Keluar supaya rapornya tetap ada.',
            fn () => FotoProfil::hapus('siswa', $siswa->foto));
    }
    public function profile (Request $request){
        $siswa = Auth::guard('siswa')->user();
        // dd($siswa);
        return view('siswa.profile', compact('siswa'));
    }

    public function index_rapot (Request $request, RapotService $rapot) {
        if ($request->ajax()) {
            // Semua semester siswa dari riwayat kelas, dengan label semester itu.
            // Hanya semester yang rapor kelasnya sudah diterbitkan sekolah.
            $data = $rapot->semesterTerbit(Auth::guard('siswa')->user())
                ->map(fn ($riwayat) => [
                    'id_kuri' => $riwayat->id_kuri,
                    'kurikulum' => ['tahun_ajaran' => $riwayat->tahunAjaran(), 'semester' => $riwayat->namaSemester()],
                ]);
            return Datatables::of($data)
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        // Siswa lulus atau keluar: sampai kapan rapornya masih bisa dibuka.
        $aksesSampai = AksesLulus::sampai(Auth::guard('siswa')->user());

        return view('siswa.rapot', compact('aksesSampai'));
    }

    public function rapot_detail (RapotService $rapot, $id_kuri){
        $siswa = Auth::guard('siswa')->user();
        $data = $this->rapotTerbit($rapot, $siswa, $id_kuri);
        return view('siswa.detail', $data->toView() + compact('siswa'));
    }

    public function rapot_cetak (RapotService $rapot, $id_kuri){
        $siswa = Auth::guard('siswa')->user();
        return $rapot->cetak($siswa, $this->rapotTerbit($rapot, $siswa, $id_kuri));
    }

    /** Rapor yang belum diterbitkan sekolah tidak bisa dibuka siswa. */
    private function rapotTerbit(RapotService $rapot, Siswa $siswa, $id_kuri): RapotData
    {
        $data = $rapot->semester($siswa, $id_kuri);
        abort_unless($data->terbit(), 403, 'Rapor semester ini belum diterbitkan sekolah.');

        return $data;
    }
}