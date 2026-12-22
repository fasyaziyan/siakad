<?php

namespace App\Http\Controllers;
use App\Models\Nilai;
use App\Models\Mapel;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Jadwal;
use App\Models\LogKunciRapot;
use App\Models\RiwayatKelas;
use App\Models\TujuanPembelajaran;
use App\Services\KunciRapot;
use App\Services\RapotService;
use App\Services\RincianNilai;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\DataTablesSql;
use App\Support\Penilaian;
use Haruncpi\LaravelIdGenerator\IdGenerator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Support\Carbon;

class NilaiController extends Controller
{
    public function store(Request $request, RincianNilai $rincian){
        $request->validate([
            'id_mapel' => 'required|array|min:1',
            'id_siswa' => 'required|array',
            'nilai' => 'nullable|array',
            // Boleh kosong (belum dinilai), selain itu angka bulat 0-100.
            'nilai.*' => 'nullable|integer|between:0,100',
            'tp' => 'nullable|array',
            'tp.*' => 'nullable|array',
            'tp.*.*' => 'nullable|integer|between:0,100',
            'sas' => 'nullable|array',
            'sas.*' => 'nullable|integer|between:0,100',
            'deskripsi' => 'nullable|array',
            'deskripsi.*' => 'nullable|string|max:1000',
        ], [
            'nilai.*.integer' => 'Nilai harus angka bulat.',
            'nilai.*.between' => 'Nilai harus 0 sampai 100.',
            'tp.*.*.integer' => 'Nilai harus angka bulat.',
            'tp.*.*.between' => 'Nilai harus 0 sampai 100.',
            'sas.*.integer' => 'Nilai harus angka bulat.',
            'sas.*.between' => 'Nilai harus 0 sampai 100.',
            'deskripsi.*.max' => 'Deskripsi paling panjang 1000 huruf.',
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
        foreach ($idSiswa as $item => $value) {
            if (! in_array((string) $value, $siswaKelas, true)) {
                abort(422, 'Siswa tidak terdaftar di kelas mapel ini.');
            }
        }

        $terkunci = app(KunciRapot::class)->siswaTerkunci($id_kuri, array_map(fn ($id) => (string) $id, array_values($idSiswa)));
        if ($terkunci->isNotEmpty()) {
            $nama = Siswa::whereIn('id_siswa', $terkunci)->orderBy('nama')->pluck('nama');
            abort(422, 'Rapot semester ini sudah dikunci untuk: '.$nama->implode(', ').'.');
        }

        $penilaian = Penilaian::untuk();
        $kriteria = $this->kriteria($mapel);
        $tujuan = $rincian->tujuan($mapel, $id_kuri);
        $nilai = $request->input('nilai', []);
        $deskripsi = $request->input('deskripsi', []);
        $akhir = [];

        DB::transaction(function () use ($idSiswa, $tujuan, $rincian, $mapel, $id_kuri, $id_kelas, $request, $nilai, $deskripsi, $penilaian, $kriteria, &$akhir) {
            foreach ($idSiswa as $item => $satu) {
                if ($tujuan->isNotEmpty()) {
                    // Nilai akhir dihitung dari tujuan pembelajaran dan sumatif akhir semester.
                    $akhir[$item] = $rincian->simpanSiswa($mapel, $id_kuri, (string) $satu, $tujuan,
                        (array) $request->input('tp.'.$item, []), $request->input('sas.'.$item), $deskripsi[$item] ?? null, $penilaian, $kriteria);
                    continue;
                }

                $akhir[$item] = $nilai[$item] ?? null;
                $data = ['id_kelas' => $id_kelas, 'nilai' => $akhir[$item]];
                if (array_key_exists($item, $deskripsi)) {
                    $data['deskripsi'] = RincianNilai::deskripsiDisimpan($deskripsi[$item], null);
                }
                Nilai::updateOrCreate(['id_siswa' => $satu, 'id_mapel' => $mapel->id_mapel, 'id_kuri' => $id_kuri], $data);
            }
        });

        return redirect()->route('raport.mapel')->with('success', $this->ringkasanNilai($mapel, $akhir));
    }

    /**
     * Tujuan pembelajaran mapel ini di semester berjalan: ubah teks, hapus,
     * atau tambah satu. Nilai akhir siswa dihitung ulang (rapot yang dikunci
     * tidak berubah).
     */
    public function simpanTujuan(Request $request, RincianNilai $rincian, KunciRapot $kunci, Mapel $mapel){
        $this->authorize('inputNilai', $mapel);
        $data = $request->validate([
            'tujuan' => 'nullable|array',
            'tujuan.*' => 'nullable|string|max:500',
            'hapus' => 'nullable|array',
            'baru' => 'nullable|string|max:500',
        ], [
            'tujuan.*.max' => 'Tujuan pembelajaran paling panjang 500 huruf.',
            'baru.max' => 'Tujuan pembelajaran paling panjang 500 huruf.',
        ]);

        $id_kuri = Kelas::where('id_kelas', $mapel->id_kelas)->value('id_kuri');
        $tujuan = $rincian->tujuan($mapel, $id_kuri)->keyBy(fn ($tp) => (string) $tp->id);
        $hapus = collect($data['hapus'] ?? [])->map(fn ($id) => (string) $id)->intersect($tujuan->keys());
        $baru = trim((string) ($data['baru'] ?? ''));

        if ($baru !== '' && $tujuan->count() - $hapus->count() >= RincianNilai::MAKS_TUJUAN) {
            return back()->withErrors(['baru' => 'Paling banyak '.RincianNilai::MAKS_TUJUAN.' tujuan pembelajaran per mapel.'])->withInput();
        }

        DB::transaction(function () use ($data, $tujuan, $hapus, $baru, $mapel, $id_kuri) {
            foreach ($data['tujuan'] ?? [] as $id => $teks) {
                $tp = $tujuan->get((string) $id);
                $teks = trim((string) $teks);
                if ($tp !== null && $teks !== '' && ! $hapus->contains((string) $id)) {
                    $tp->update(['deskripsi' => $teks]);
                }
            }
            $tujuan->only($hapus->all())->each->delete();
            if ($baru !== '') {
                TujuanPembelajaran::create([
                    'id_mapel' => $mapel->id_mapel, 'id_kuri' => $id_kuri, 'deskripsi' => $baru,
                    'urutan' => (int) $tujuan->max('urutan') + 1,
                ]);
            }
        });

        $siswa = Siswa::aktif()->where('id_kelas', $mapel->id_kelas)->pluck('id_siswa');
        $rincian->hitungUlang($mapel, $id_kuri, $siswa->diff($kunci->siswaTerkunci($id_kuri, $siswa)), Penilaian::untuk());

        return redirect()->route('nilai.show', $mapel)->with('success', 'Tujuan pembelajaran disimpan.');
    }

    /**
     * Ringkasan setelah simpan nilai, misalnya
     * "Nilai Matematika disimpan: 28 siswa dinilai, 2 belum dinilai, 3 di bawah kriteria (75)."
     */
    private function ringkasanNilai(Mapel $mapel, array $nilai): string
    {
        $terisi = collect($nilai)->reject(fn ($n) => $n === null || $n === '');
        $kriteria = $this->kriteria($mapel);
        $pesan = 'Nilai '.$mapel->nama_mapel.' disimpan: '.$terisi->count().' siswa dinilai';
        if (($kosong = count($nilai) - $terisi->count()) > 0) {
            $pesan .= ', '.$kosong.' belum dinilai';
        }
        $pesan .= ', '.$terisi->filter(fn ($n) => $n < $kriteria)->count().' di bawah kriteria ('.$kriteria.')';

        return $pesan.'.';
    }

    /** Kriteria mata pelajaran mapel ini, atau kriteria bawaan sekolah. */
    private function kriteria(Mapel $mapel): int
    {
        return Penilaian::untuk()->kriteriaMapel($mapel->mataPelajaran?->kriteria);
    }
    
    public function shownilai (Request $request, KunciRapot $kunci, RincianNilai $rincian, Mapel $mapel){
        $this->authorize('inputNilai', $mapel);
        $siswa2 = Siswa::aktif()->where('id_kelas', $mapel->id_kelas)->select('id_siswa')->get();
        $id_kuri = Kelas::where('id_kelas', $mapel->id_kelas)->select('id_kuri')->first();
        // Rapot yang sudah dikunci hanya ditampilkan, tidak bisa diisi.
        $terkunci = $kunci->siswaTerkunci($id_kuri->id_kuri, $siswa2->pluck('id_siswa'));
        Nilai::siapkanBaris($siswa2->pluck('id_siswa')->diff($terkunci), [$mapel->id_mapel], $id_kuri->id_kuri, $mapel->id_kelas);
        $terkunci = $terkunci->map(fn ($n) => (string) $n)->all();
        $siswa = Siswa::aktif()->where('id_kelas', $mapel->id_kelas)->get();
        $jml = $siswa->count();
        $detnilai = Siswa::aktif()->leftJoin('detnilai', 'detnilai.id_siswa', '=', 'siswa.id_siswa')->leftjoin('mapel', 'detnilai.id_mapel', '=', 'mapel.id_mapel')->where('siswa.id_kelas' , $mapel->id_kelas)->where('detnilai.id_mapel', $mapel->id_mapel)->where('detnilai.id_kuri', '=', $id_kuri->id_kuri)->orderBy('siswa.nama', 'asc')
            ->select('siswa.*', 'detnilai.nilai', 'detnilai.nilai_sas', 'detnilai.deskripsi')->get();
        $kriteria = $this->kriteria($mapel);
        $penilaian = Penilaian::untuk();
        $tujuan = $rincian->tujuan($mapel, $id_kuri->id_kuri);
        $nilaiTp = $rincian->nilaiTp($tujuan, $detnilai->pluck('id_siswa'));
        // Deskripsi otomatis tiap siswa (isian deskripsi yang kosong memakai ini).
        $otomatis = $detnilai->mapWithKeys(fn ($data) => [(string) $data->id_siswa => RincianNilai::deskripsiOtomatis(
            $tujuan->map(fn ($tp) => [$tp->deskripsi, $nilaiTp[(string) $data->id_siswa][$tp->id] ?? null])->all(), $kriteria, $penilaian,
        )]);
        return view('guru_new.nilai', compact('mapel', 'siswa', 'jml', 'detnilai', 'terkunci', 'kriteria', 'penilaian', 'tujuan', 'nilaiTp', 'otomatis'));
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
        return view('admin_new.raport');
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
        $jadwal = Jadwal::buka()->get();
        return view('admin_new.jadwal', compact('jadwal'));
    }

    public function store_jadwal (Request $request) {
        $data = $request->validate([
            'judul' => 'required|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after:tanggal_mulai',
        ], [
            'judul.required' => 'Judul jadwal wajib diisi.',
            'judul.max' => 'Judul paling banyak 100 karakter.',
            'keterangan.max' => 'Keterangan paling banyak 255 karakter.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date' => 'Tanggal mulai tidak dikenal.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date' => 'Tanggal selesai tidak dikenal.',
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ]);

        // Simpan dalam satu format (jam sekolah), apa pun format isian pemilih tanggal.
        $jadwal = new Jadwal;
        $jadwal->judul = $data['judul'];
        $jadwal->keterangan = $data['keterangan'] ?? null;
        $jadwal->tanggal_mulai = Carbon::parse($data['tanggal_mulai'])->format('Y-m-d H:i:s');
        $jadwal->tanggal_selesai = Carbon::parse($data['tanggal_selesai'])->format('Y-m-d H:i:s');
        $jadwal->status = Jadwal::BELUM;
        $jadwal->save();

        return redirect()->route('nilai.jadwal')->with('success', 'Jadwal berhasil ditambahkan');
    }

    /** Buka lebih awal (belum aktif jadi aktif) atau tutup (aktif jadi selesai). */
    public function update_jadwal (Jadwal $jadwal){
        $jadwal->status = $jadwal->status === Jadwal::BELUM ? Jadwal::AKTIF : Jadwal::SELESAI;
        $jadwal->update();

        return ;
    }

    public function delete_jadwal (Jadwal $jadwal){
        $jadwal->delete();
        return ;
    }
    
}