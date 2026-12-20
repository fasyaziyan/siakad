<?php

namespace App\Http\Controllers;
use App\Models\Nilai;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\KKM;
use App\Models\Jadwal;
use App\Models\LogKunciRapot;
use App\Models\RiwayatKelas;
use App\Services\KunciRapot;
use App\Services\RapotService;
use Illuminate\Support\Facades\Auth;
use App\Support\DataTablesSql;
use Haruncpi\LaravelIdGenerator\IdGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Support\Carbon;

class NilaiController extends Controller
{
    public function store(Request $request){
        $request->validate([
            'id_mapel' => 'required|array|min:1',
            'id_siswa' => 'required|array',
            'nilai' => 'required|array',
            // Boleh kosong (belum dinilai), selain itu angka bulat 0-100.
            'nilai.*' => 'nullable|integer|between:0,100',
        ], [
            'nilai.*.integer' => 'Nilai harus angka bulat.',
            'nilai.*.between' => 'Nilai harus 0 sampai 100.',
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
        $siswaKelas = Siswa::aktif()->where('id_kelas', $id_kelas)->pluck('id_siswa')->map(fn ($id) => (string) $id)->all();

        $idSiswa = $request->input('id_siswa');
        $nilai = $request->input('nilai');
        foreach ($nilai as $item => $value) {
            if (! in_array((string) ($idSiswa[$item] ?? ''), $siswaKelas, true)) {
                abort(422, 'Siswa tidak terdaftar di kelas mapel ini.');
            }
        }

        $terkunci = app(KunciRapot::class)->siswaTerkunci($id_kuri, array_map(fn ($item) => (string) ($idSiswa[$item] ?? ''), array_keys($nilai)));
        if ($terkunci->isNotEmpty()) {
            $nama = Siswa::whereIn('id_siswa', $terkunci)->orderBy('nama')->pluck('nama');
            abort(422, 'Rapot semester ini sudah dikunci untuk: '.$nama->implode(', ').'.');
        }

        foreach ($nilai as $item => $value) {
            Nilai::updateOrCreate(['id_siswa' => $idSiswa[$item], 'id_mapel' => $mapel->id_mapel, 'id_kuri' => $id_kuri], ['id_kelas' => $id_kelas, 'nilai' => $value]);
        }

        return redirect()->route('raport.mapel')->with('success', $this->ringkasanNilai($mapel, $nilai));
    }

    /**
     * Ringkasan setelah simpan nilai, misalnya
     * "Nilai Matematika disimpan: 28 siswa dinilai, 2 belum dinilai, 3 di bawah KKM (75)."
     */
    private function ringkasanNilai(Mapel $mapel, array $nilai): string
    {
        $terisi = collect($nilai)->reject(fn ($n) => $n === null || $n === '');
        $kkm = KKM::nilai();
        $pesan = 'Nilai '.$mapel->nama_mapel.' disimpan: '.$terisi->count().' siswa dinilai';
        if (($kosong = count($nilai) - $terisi->count()) > 0) {
            $pesan .= ', '.$kosong.' belum dinilai';
        }
        if ($kkm !== null) {
            $pesan .= ', '.$terisi->filter(fn ($n) => $n < $kkm)->count().' di bawah KKM ('.$kkm.')';
        }

        return $pesan.'.';
    }
    
    public function shownilai (Request $request, KunciRapot $kunci, Mapel $mapel){
        $this->authorize('inputNilai', $mapel);
        $siswa2 = Siswa::aktif()->where('id_kelas', $mapel->id_kelas)->select('id_siswa')->get();
        $id_kuri = Kelas::where('id_kelas', $mapel->id_kelas)->select('id_kuri')->first();
        // Rapot yang sudah dikunci hanya ditampilkan, tidak bisa diisi.
        $terkunci = $kunci->siswaTerkunci($id_kuri->id_kuri, $siswa2->pluck('id_siswa'));
        Nilai::siapkanBaris($siswa2->pluck('id_siswa')->diff($terkunci), [$mapel->id_mapel], $id_kuri->id_kuri, $mapel->id_kelas);
        $terkunci = $terkunci->map(fn ($n) => (string) $n)->all();
        $siswa = Siswa::aktif()->where('id_kelas', $mapel->id_kelas)->get();
        $jml = $siswa->count();
        $detnilai = Siswa::aktif()->leftJoin('detnilai', 'detnilai.id_siswa', '=', 'siswa.id_siswa')->leftjoin('mapel', 'detnilai.id_mapel', '=', 'mapel.id_mapel')->where('siswa.id_kelas' , $mapel->id_kelas)->where('detnilai.id_mapel', $mapel->id_mapel)->where('detnilai.id_kuri', '=', $id_kuri->id_kuri)->orderBy('siswa.nama', 'asc')->get();
        // dd($id_kuri);
        $kkm = KKM::nilai();
        return view('guru_new.nilai', compact('mapel', 'siswa', 'jml', 'detnilai', 'terkunci', 'kkm'));
    }

    public function show (Request $request){
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Siswa::query()->with('kelas.tingkat')->filterStatus($request->query('status')),
                DataTablesSql::kolomSiswa(),
                ['siswa.id_kelas', 'siswa.nama', 'siswa.id_siswa'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        $kkm = KKM::nilai();
        return view('admin_new.raport', compact('kkm'));
    }

    public function shownilaiadmin (Request $request, RapotService $rapot, Siswa $siswa){
        $rapot->siapkanBaris($siswa);
        $daftar_semester = $rapot->daftarSemester($siswa);
        $data = $rapot->semester($siswa, $this->semesterDipilih($request));
        $log_kunci = LogKunciRapot::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $data->idKuri)
            ->latest('id')->take(10)->get();
        return view('admin_new.detail_raport', $data->toView() + compact('siswa', 'daftar_semester', 'log_kunci'));
    }

    /**
     * Kunci lagi rapot yang sudah dibuka untuk koreksi.
     */
    public function kunci_rapot (Request $request, KunciRapot $kunci, Siswa $siswa){
        $riwayat = $this->riwayatRapot($request, $siswa);
        $kunci->kunci($riwayat, $this->namaAdmin(), 'Dikunci lagi oleh admin');
        return redirect($this->halamanRapot($siswa, $riwayat))->with('success', 'Rapot sudah dikunci.');
    }

    /**
     * Buka kunci satu rapot supaya bisa dikoreksi, dengan alasan.
     */
    public function buka_rapot (Request $request, KunciRapot $kunci, Siswa $siswa){
        $request->validate(['alasan' => 'required|string|max:255'], ['alasan.required' => 'Alasan buka kunci harus diisi!']);
        $riwayat = $this->riwayatRapot($request, $siswa);
        abort_unless($riwayat->terkunci(), 422, 'Rapot ini tidak sedang dikunci.');
        $kunci->buka($riwayat, $this->namaAdmin(), $request->input('alasan'));
        return redirect($this->halamanRapot($siswa, $riwayat))->with('success', 'Kunci rapot dibuka. Kunci lagi setelah selesai koreksi.');
    }

    /**
     * Koreksi nilai dan catatan rapot semester lalu yang kuncinya sudah dibuka.
     */
    public function koreksi_rapot (Request $request, RapotService $rapot, Siswa $siswa){
        $request->validate([
            'nilai' => 'array',
            'nilai.*' => 'nullable|integer|min:0|max:100',
            'keterangan' => 'nullable|string|max:255',
            'sakit' => 'nullable|integer|min:0',
            'izin' => 'nullable|integer|min:0',
            'alpa' => 'nullable|integer|min:0',
        ], [
            'nilai.*.integer' => 'Nilai harus angka.',
            'nilai.*.min' => 'Nilai paling kecil 0.',
            'nilai.*.max' => 'Nilai paling besar 100.',
        ]);

        $data = $rapot->semester($siswa, $this->semesterDipilih($request));
        $rapot->koreksi($siswa, $data, $request->input('nilai', []), $request->only('keterangan', 'sakit', 'izin', 'alpa'));
        return redirect($this->halamanRapot($siswa, $data->riwayat))->with('success', 'Koreksi rapot disimpan.');
    }

    private function riwayatRapot(Request $request, Siswa $siswa): RiwayatKelas
    {
        $kuri = $this->semesterDipilih($request) ?? ($siswa->isAktif()
            ? Kelas::whereKey($siswa->id_kelas)->value('id_kuri')
            : app(RapotService::class)->semesterTerakhir($siswa));
        return RiwayatKelas::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $kuri)->firstOrFail();
    }

    private function halamanRapot(Siswa $siswa, ?RiwayatKelas $riwayat): string
    {
        return route('nilai.showadmin', ['siswa' => $siswa->id_siswa, 'kuri' => $riwayat?->id_kuri]);
    }

    private function namaAdmin(): ?string
    {
        return Auth::guard('user')->user()?->name;
    }

    public function nilaimapel (){
        $kelas = Kelas::with('tingkat')->get();
        return view('admin_new.nilai_mapel', compact('kelas'));
    }

    public function showmapel (Request $request, $id_kelas){
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Mapel::where('mapel.id_kelas', $id_kelas)->with('guru'),
                [
                    'nama_mapel' => 'mapel.nama_mapel',
                    'guru.nama_guru' => DataTablesSql::namaGuru('mapel.id_guru'),
                ],
                ['mapel.id_mapel'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }
        return ;
    }

    public function showmapel_detail (Mapel $mapel){
        $id_kelas = $mapel->id_kelas;
        $id_kuri = Kelas::where('id_kelas', $id_kelas)->value('id_kuri');
        $siswa = Siswa::aktif()->where('id_kelas', $id_kelas)->get();
        $terkunci = app(KunciRapot::class)->siswaTerkunci($id_kuri, $siswa->pluck('id_siswa'));
        Nilai::siapkanBaris($siswa->pluck('id_siswa')->diff($terkunci), [$mapel->id_mapel], $id_kuri, $id_kelas);
        // Hanya nilai semester kelas sekarang. Tanpa filter id_kuri, nilai mapel
        // yang sama dari semester lain ikut tampil dan siswa muncul dobel.
        $nilai = Siswa::aktif()->join('detnilai', function ($join) use ($mapel, $id_kuri) {
            $join->on('detnilai.id_siswa', '=', 'siswa.id_siswa')
                ->where('detnilai.id_mapel', $mapel->id_mapel)
                ->where('detnilai.id_kuri', $id_kuri);
        })->leftjoin('mapel', 'detnilai.id_mapel', '=', 'mapel.id_mapel')->where('siswa.id_kelas' , $id_kelas)->orderBy('siswa.nama', 'asc')->get();
        // dd($nilai);
        return view('admin_new.nilai_mapel_detail', compact('nilai', 'mapel', 'siswa'));
    }

    public function setkkm (Request $request)
    {
        // Satu baris KKM per sekolah; sekolah baru mendapat barisnya saat
        // pertama kali mengatur KKM.
        $kkm = KKM::orderBy('id')->firstOrNew();
        $kkm->set_kkm = $request->set_kkm;
        $kkm->save();
        return redirect()->back();
    }

    public function jadwal (Request $request){
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Jadwal::query(),
                [
                    'judul' => 'jadwal.judul',
                    'keterangan' => 'jadwal.keterangan',
                    'tanggal_mulai' => 'jadwal.tanggal_mulai',
                    'tanggal_selesai' => 'jadwal.tanggal_selesai',
                    // Kolom status di view tidak punya `data`, jadi DataTables mengirim
                    // indeksnya ("5"); engine lama memetakannya ke key ke-6 baris, yaitu status.
                    '5' => 'jadwal.status',
                ],
                ['jadwal.id'],
            )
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

    public function update_jadwal (Jadwal $jadwal){
        if ($jadwal->status == 'Inactive') {
            $jadwal->status = 'Active';
        } else {
            $jadwal->status = 'Disabled';
        }
        $jadwal->update();

        return ;
    }

    public function delete_jadwal (Jadwal $jadwal){
        $jadwal->delete();
        return ;
    }
    
}