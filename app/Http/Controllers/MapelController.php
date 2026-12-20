<?php

namespace App\Http\Controllers;

use App\Http\Requests\MapelRequest;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Support\DataTablesSql;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penugasan mengajar: mata pelajaran dari katalog di satu kelas, dengan
 * gurunya. Satu baris mapel per kelas per mata pelajaran; nilai siswa
 * menunjuk baris ini.
 */
class MapelController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            return DataTablesSql::eloquent(
                Mapel::with('kelas.tingkat', 'guru', 'mataPelajaran')->filterAktif($request->query('status')),
                [
                    'nama_mapel' => 'mapel.nama_mapel',
                    'kelas.tingkat.nama_tingkat' => DataTablesSql::tingkatKelas('mapel.id_kelas'),
                    'guru.nama_guru' => DataTablesSql::namaGuru('mapel.id_guru'),
                ],
                ['mapel.id_mapel'],
            )
                    ->addIndexColumn()
                    ->rawColumns(['action'])
                    ->make(true);
        }

        $kelas = Kelas::aktif()->with('tingkat')->withCount(['mapel' => fn ($q) => $q->where('aktif', true)])
            ->get()->sortBy(fn ($k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();

        return view('mapel.index', compact('kelas'));
    }
    public function create(Request $request)
    {
        $guru = Guru::aktif()->get();
        $kelas = Kelas::aktif()->with('tingkat')->get();
        $mataPelajaran = MataPelajaran::aktif()->urut()->get();
        return view('mapel.add', compact('guru', 'kelas', 'mataPelajaran'));
    }
    public function store(MapelRequest $request)
    {
        $mapel = new Mapel;
        $mapel->id_mata_pelajaran = $request->id_mata_pelajaran;
        $mapel->id_guru = $request->id_guru;
        $mapel->id_kelas = $request->id_kelas;
        $mapel->save();
        return redirect()->route('mapel.index')->with('simpan', 'Data Berhasil Ditambah');
    }
    public function edit(Request $request, Mapel $mapel){
        $guru = Guru::untukPilihan($mapel->id_guru)->get();
        $kelas = Kelas::untukPilihan($mapel->id_kelas)->with('tingkat')->get();
        $mataPelajaran = MataPelajaran::untukPilihan($mapel->id_mata_pelajaran)->urut()->get();
        return view('mapel.edit', compact('mapel', 'guru', 'kelas', 'mataPelajaran'));
    }
    public function update(MapelRequest $request, Mapel $mapel){
        // id_mapel tidak ikut diubah: kolomnya tidak dikirim form (disabled),
        // dan mengganti kunci akan memutus nilai yang sudah ada.
        $mapel->id_mata_pelajaran = $request->id_mata_pelajaran;
        $mapel->id_guru = $request->id_guru;
        $mapel->id_kelas = $request->id_kelas;

        $mapel -> update();
        return redirect()->route('mapel.index')->with('edit', 'Data Berhasil Diubah');
    }
    /** Nonaktifkan atau aktifkan lagi mapel. Nilai yang sudah ada tetap di rapot. */
    public function aktif(Request $request, Mapel $mapel){
        $aktif = $request->boolean('aktif');
        $mapel->aktif = $aktif;
        $mapel->save();

        return back()->with('status_master', $aktif ? 'Mapel diaktifkan lagi.' : 'Mapel dinonaktifkan.');
    }

    public function destroy(Request $request, Mapel $mapel){
        // Mapel yang sudah punya nilai tidak boleh dihapus: nilai siswa akan
        // kehilangan mapelnya (detnilai.id_mapel jadi kosong).
        $jumlah = $mapel->jumlahNilai();
        if ($jumlah > 0) {
            $pesan = "Mapel {$mapel->nama_mapel} tidak bisa dihapus karena sudah punya $jumlah nilai siswa. "
                .'Kalau mapel ini tidak diajarkan lagi, nonaktifkan saja dari halaman ubah mapel supaya rapot lama tetap lengkap.';

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['message' => $pesan], 422)
                : redirect()->back()->with('gagal', $pesan);
        }

        $this->hapus($mapel);

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->back();
    }

    /**
     * Semua mata pelajaran katalog untuk satu kelas: dicentang kalau
     * diajarkan, dengan gurunya. ?salin={id_kelas} mengisi centang dan guru
     * dari kelas lain (belum disimpan sampai admin menekan Simpan).
     */
    public function kelas(Request $request, Kelas $kelas)
    {
        $mapelKelas = $this->mapelKelas($kelas);

        $katalog = MataPelajaran::where(fn ($q) => $q->where('aktif', true)
            ->orWhereIn('id', $mapelKelas->filter->aktif->keys()))
            ->urut()->get();

        $sumber = null;
        $isian = $mapelKelas->filter->aktif->map->id_guru;
        if ($request->filled('salin')) {
            $sumber = Kelas::with('tingkat')->findOrFail($request->query('salin'));
            $isian = $this->mapelKelas($sumber)->filter->aktif->map->id_guru;
        }

        $dipakai = $mapelKelas->pluck('id_guru')->merge($isian->values())->filter()->unique();
        $guru = Guru::where(fn ($q) => $q->where('aktif', true)->orWhereIn('id_guru', $dipakai))
            ->orderBy('nama_guru')->get();
        $kelasLain = Kelas::aktif()->whereKeyNot($kelas->id_kelas)->with('tingkat')->get()
            ->sortBy(fn ($k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
        $kelas->load('tingkat');

        return view('mapel.kelas', compact('kelas', 'katalog', 'mapelKelas', 'isian', 'guru', 'kelasLain', 'sumber'));
    }

    public function simpanKelas(Request $request, Kelas $kelas)
    {
        $mapelKelas = $this->mapelKelas($kelas);
        $katalog = MataPelajaran::whereIn('id', collect($request->input('mapel', []))->keys())
            ->orWhereIn('id', $mapelKelas->keys())->get()->keyBy('id');
        $input = collect($request->input('mapel', []));

        $dipilih = $input->filter(fn ($baris) => ! empty($baris['ajar']));
        $galat = [];
        foreach ($dipilih as $idMp => $baris) {
            $mp = $katalog->get($idMp);
            $sekarang = $mapelKelas->get($idMp);
            if (! $mp || (! $mp->aktif && ! $sekarang?->aktif)) {
                $galat["mapel.$idMp.ajar"] = 'Mata pelajaran tidak ditemukan atau sudah nonaktif.';
                continue;
            }
            $idGuru = $baris['guru'] ?? null;
            $guruSah = $idGuru && Guru::whereKey($idGuru)
                ->where(fn ($q) => $q->where('aktif', true)->when($sekarang?->id_guru, fn ($q, $lama) => $q->orWhere('id_guru', $lama)))
                ->exists();
            if (! $guruSah) {
                $galat["mapel.$idMp.guru"] = "Pilih guru untuk {$mp->nama}.";
            }
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        $hitung = ['tambah' => 0, 'ubah' => 0, 'nonaktif' => 0, 'hapus' => 0];
        DB::transaction(function () use ($kelas, $katalog, $mapelKelas, $dipilih, &$hitung) {
            foreach ($katalog as $idMp => $mp) {
                $sekarang = $mapelKelas->get($idMp);
                $baris = $dipilih->get($idMp) ?? $dipilih->get((string) $idMp);

                if ($baris) {
                    if (! $sekarang) {
                        $mapel = new Mapel;
                        $mapel->id_mata_pelajaran = $mp->id;
                        $mapel->id_kelas = $kelas->id_kelas;
                        $mapel->id_guru = $baris['guru'];
                        $mapel->save();
                        $hitung['tambah']++;
                    } elseif (! $sekarang->aktif || $sekarang->id_guru !== $baris['guru']) {
                        $sekarang->aktif = true;
                        $sekarang->id_guru = $baris['guru'];
                        $sekarang->save();
                        $hitung['ubah']++;
                    }
                } elseif ($sekarang?->aktif) {
                    // Tidak diajarkan lagi: yang sudah punya nilai dinonaktifkan
                    // supaya rapot lama tetap lengkap, sisanya dihapus.
                    if ($sekarang->jumlahNilai() > 0) {
                        $sekarang->aktif = false;
                        $sekarang->save();
                        $hitung['nonaktif']++;
                    } else {
                        $this->hapus($sekarang);
                        $hitung['hapus']++;
                    }
                }
            }
        });

        $bagian = array_filter([
            $hitung['tambah'] ? "{$hitung['tambah']} mapel ditambahkan" : null,
            $hitung['ubah'] ? "{$hitung['ubah']} diubah" : null,
            $hitung['nonaktif'] ? "{$hitung['nonaktif']} dinonaktifkan karena sudah punya nilai" : null,
            $hitung['hapus'] ? "{$hitung['hapus']} dihapus" : null,
        ]);
        $pesan = $bagian ? ucfirst(implode(', ', $bagian)).'.' : 'Tidak ada perubahan.';

        return redirect()->route('mapel.kelas', $kelas)->with('success', $pesan);
    }

    /**
     * Mapel kelas ini per mata pelajaran. Kalau ada dua baris untuk satu
     * mata pelajaran (data lama), yang aktif dipakai.
     *
     * @return \Illuminate\Support\Collection<int, Mapel>
     */
    private function mapelKelas(Kelas $kelas)
    {
        return Mapel::where('id_kelas', $kelas->id_kelas)->whereNotNull('id_mata_pelajaran')
            ->orderByDesc('aktif')->orderBy('id_mapel')->get()
            ->unique('id_mata_pelajaran')->keyBy('id_mata_pelajaran');
    }

    private function hapus(Mapel $mapel): void
    {
        DB::transaction(function () use ($mapel) {
            // Baris nilai yang masih kosong (dibuat saat halaman input dibuka)
            // ikut dihapus, supaya tidak tertinggal tanpa mapel.
            Nilai::where('id_mapel', $mapel->id_mapel)->whereNull('nilai')->delete();
            $mapel->delete();
        });
    }
}
