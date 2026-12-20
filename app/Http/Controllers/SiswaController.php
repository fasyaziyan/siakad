<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSiswaRequest;
use App\Http\Requests\StoreSiswaRequest;
use Illuminate\Http\Request;
use App\Models\Siswa;
use App\Models\Kelas;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Services\RapotService;
use App\Support\DataTablesSql;
use App\Support\PasswordAwal;
use Yajra\DataTables\DataTables;

class SiswaController extends Controller
{
    public function index(Request $request) {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Siswa::query()->with('kelas.tingkat'),
                DataTablesSql::kolomSiswa(),
                ['siswa.id_kelas', 'siswa.nama', 'siswa.nisn'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return view('siswa.index');
    }

    public function create(){
        $kelas = Kelas::with('tingkat')->get();
        return view('siswa.add', compact('kelas'));
    }

    public function store(StoreSiswaRequest $request)
    {
        $levels = 'siswa';
        $pass = PasswordAwal::buat();
        $bypass = Hash::make($pass);

        $siswa = new Siswa;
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
        $siswa->level = $levels;

        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            $extension = $file->getClientOriginalExtension();
            $filename = time() . '.' . $extension;
            $file->move(public_path('img/siswa'), $filename);
            $siswa->foto = $filename;
        } else {
            $siswa->foto = 'default.png';
        }

        $siswa->save();
        return redirect()->route('siswa.index')
            ->with('simpan', 'Data Berhasil Ditambah')
            ->with('password_awal', ['email' => $siswa->email, 'password' => $pass]);
    }
    public function edit(Request $request, Siswa $siswa){
        $kelas = Kelas::with('tingkat')->get();
        return view('siswa.edit', compact('siswa', 'kelas'));
    }

    public function update(UpdateSiswaRequest $request, Siswa $siswa){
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

        if ($request->hasFile('foto')) {
            // Foto lama diambil dari database, bukan dari input oldfoto.
            $this->hapusFoto('img/siswa', $siswa->getOriginal('foto'));
            $file = $request->file('foto');
            $extension = $file->getClientOriginalExtension();
            $filename = time() . '.' . $extension;
            $file->move(public_path('img/siswa'), $filename);
            $siswa->foto = $filename;
        } else {
            $siswa->foto = 'default.png';
        }
        
        $siswa->update();
        return redirect()->route('siswa.index')->with('edit', 'Data Berhasil Diubah');
    }
    public function destroy(Siswa $siswa){
        $this->hapusFoto('img/siswa', $siswa->foto);
        $siswa->delete();
        return redirect()->back();
    }
    public function profile (Request $request){
        $siswa = Auth::guard('siswa')->user();
        // dd($siswa);
        return view('siswa.profile', compact('siswa'));
    }

    //craete function validate check
    public function check(Request $request){
        $request->validate([
            'email' => 'required|exists:siswa,email',
            'password' => 'required'
        ]);

        $creds = $request->only('email', 'password');

        if( Auth::guard('siswa')->attempt($creds)){
            return redirect()->route('siswas.home');
        }else {
            return redirect()->route('siswas.login')->with('fail', 'Incorrect Credentials');
        }
    }

    //create function Logout
    public function logout(){
        Auth::guard('siswa')->logout();
        return redirect()->route('siswas.login');
    }

    public function index_rapot (Request $request, RapotService $rapot) {
        if ($request->ajax()) {
            // Semua semester siswa dari riwayat kelas, dengan label semester itu.
            $data = $rapot->daftarSemester(Auth::guard('siswa')->user())
                ->map(fn ($riwayat) => [
                    'id_kuri' => $riwayat->id_kuri,
                    'kurikulum' => ['tahun_ajaran' => $riwayat->tahunAjaran(), 'semester' => $riwayat->namaSemester()],
                ]);
            return Datatables::of($data)
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return view('siswa.rapot');
    }

    public function rapot_detail (RapotService $rapot, $id_kuri){
        $siswa = Auth::guard('siswa')->user();
        return view('siswa.detail', $rapot->semester($siswa, $id_kuri)->toView() + compact('siswa'));
    }

    public function rapot_cetak (RapotService $rapot, $id_kuri){
        $siswa = Auth::guard('siswa')->user();
        return $rapot->cetak($siswa, $rapot->semester($siswa, $id_kuri));
    }
}