<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HapusDataMaster;
use App\Support\FotoProfil;

use App\Http\Requests\UpdateGuruRequest;
use App\Http\Requests\StoreGuruRequest;
use App\Models\Guru;
use App\Models\Mapel;
use App\Models\Kelas;
use App\Models\Jadwal;
use App\Models\Siswa;
use App\Models\Nilai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Support\DataTablesSql;
use App\Support\KelengkapanData;
use App\Support\PasswordAwal;

class GuruController extends Controller
{
    use HapusDataMaster;

    public function index(Request $request) {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                KelengkapanData::saringGuru(Guru::query()->filterAktif($request->query('status')), $request->query('kurang')),
                [
                    'nama_guru' => 'guru.nama_guru',
                    'alamat' => 'guru.alamat',
                ],
                ['guru.id_guru'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return view('guru.index', ['kurang' => KelengkapanData::ringkasanGuru()]);
    }

    public function create(){
        return view('guru.create');
    }

    public function store(StoreGuruRequest $request){
        $pass = PasswordAwal::buat();
        $bypass = Hash::make($pass);

        $guru = new Guru;
        $guru->nip = $request->nip ?: null;
        $guru->nuptk = $request->nuptk ?: null;
        $guru->nama_guru = $request->nama_guru;
        $guru->jenis_kelamin = $request->jenis_kelamin;
        $guru->tempat_lahir = $request->tempat_lahir;
        $guru->tanggal_lahir = $request->tanggal_lahir;
        $guru->alamat = $request->alamat;
        $guru->telepon = $request->telepon;
        $guru->agama = $request->agama;
        $guru->pendidikan = $request->pendidikan;
        $guru->email = $request->email;
        $guru->password = $bypass;
        $guru->harus_ganti_password = true;

        if ($request->file('foto')) {
            $guru->foto = FotoProfil::simpan($request->file('foto'), 'guru');
        }
        $guru->save();

        return redirect()->route('guru.index')
            ->with('simpan', 'Data Berhasil Ditambah')
            ->with('password_awal', ['email' => $guru->email, 'password' => $pass]);
    }
    public function edit(Guru $guru){
        return view('guru.edit', compact('guru'));
    }
    public function update(UpdateGuruRequest $request, Guru $guru){
        $guru->nip = $request->nip ?: null;
        $guru->nuptk = $request->nuptk ?: null;
        $guru->nama_guru = $request->nama_guru;
        $guru->jenis_kelamin = $request->jenis_kelamin;
        $guru->tempat_lahir = $request->tempat_lahir;
        $guru->tanggal_lahir = $request->tanggal_lahir;
        $guru->alamat = $request->alamat;
        $guru->telepon = $request->telepon;
        $guru->agama = $request->agama;
        $guru->pendidikan = $request->pendidikan;
        $guru->email = $request->email;

        //update foto
        if ($request->file('foto')) {
            // Foto lama diambil dari database, bukan dari input oldfoto.
            FotoProfil::hapus('guru', $guru->getOriginal('foto'));
            $guru->foto = FotoProfil::simpan($request->file('foto'), 'guru');
        }
        $guru -> update();

        return redirect()->route('guru.index')->with('edit', 'Data Berhasil Diubah');
    }
    /** Nonaktifkan atau aktifkan lagi guru. */
    public function aktif(Request $request, Guru $guru){
        $aktif = $request->boolean('aktif');

        if (! $aktif) {
            $wali = Kelas::aktif()->where('id_wali', $guru->id_guru)->count();
            $mapel = Mapel::aktif()->where('id_guru', $guru->id_guru)->count();
            if ($wali > 0 || $mapel > 0) {
                return back()->withErrors(['status_master' => "{$guru->nama_guru} masih jadi wali $wali kelas dan mengajar $mapel mapel yang aktif. "
                    .'Ganti dulu wali kelas dan guru pengajarnya, lalu nonaktifkan lagi.']);
            }
        }

        $guru->aktif = $aktif;
        $guru->save();

        return back()->with('status_master', $aktif ? 'Guru diaktifkan lagi.' : 'Guru dinonaktifkan. Akunnya tidak bisa login lagi.');
    }

    public function destroy(Request $request, Guru $guru){
        return $this->hapusDataMaster($request, $guru, "Guru {$guru->nama_guru}",
            'Kalau guru ini tidak mengajar lagi, nonaktifkan saja dari halaman ubah guru.',
            fn () => FotoProfil::hapus('guru', $guru->foto));
    }
    public function profile (Request $request){
        $guru = Auth::guard('guru')->user();

        return view('guru.profile', compact('guru'));
    }
    public function raport (Request $request){
        $idGuru = Auth::guard('guru')->user()->getKey();
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                // Mapel nonaktif tidak diajarkan lagi: tidak ditampilkan.
                Mapel::aktif()->where('mapel.id_guru', $idGuru)->with('kelas.tingkat'),
                [
                    'nama_mapel' => 'mapel.nama_mapel',
                    'kelas.tingkat.nama_tingkat' => DataTablesSql::tingkatKelas('mapel.id_kelas'),
                ],
                ['mapel.id_kelas', 'mapel.id_mapel'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        $jadwal = Jadwal::buka()->get();
        // dd($cek);
        return view('guru_new.raport', compact('jadwal'));
    }

}