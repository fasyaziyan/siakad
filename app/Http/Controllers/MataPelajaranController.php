<?php

namespace App\Http\Controllers;

use App\Http\Requests\MataPelajaranRequest;
use App\Models\MataPelajaran;
use App\Support\KatalogMapel;
use App\Support\Penilaian;
use Illuminate\Http\Request;

/**
 * Katalog mata pelajaran sekolah. Mapel di tiap kelas (penugasan mengajar)
 * dipilih dari katalog ini.
 */
class MataPelajaranController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');
        $mataPelajaran = MataPelajaran::filterAktif($status)->withCount([
            'mapel as jumlah_kelas' => fn ($q) => $q->where('aktif', true),
        ])->urut()->get();

        $kriteriaBawaan = Penilaian::untuk()->kriteria();

        return view('mata_pelajaran.index', compact('mataPelajaran', 'status', 'kriteriaBawaan'));
    }

    public function create()
    {
        $urutan = (int) MataPelajaran::max('urutan') + 10;

        return view('mata_pelajaran.create', ['mataPelajaran' => null, 'urutan' => $urutan]);
    }

    public function store(MataPelajaranRequest $request)
    {
        $data = $this->data($request);
        MataPelajaran::create($data);

        return redirect()->route('mata-pelajaran.index')->with('simpan', "Mata pelajaran {$data['nama']} ditambahkan.");
    }

    public function edit(MataPelajaran $mataPelajaran)
    {
        return view('mata_pelajaran.edit', compact('mataPelajaran'));
    }

    public function update(MataPelajaranRequest $request, MataPelajaran $mataPelajaran)
    {
        $mataPelajaran->update($this->data($request, $mataPelajaran));

        return redirect()->route('mata-pelajaran.index')->with('edit', "Mata pelajaran {$mataPelajaran->nama} diubah.");
    }

    /** Nonaktif: tidak bisa dipilih untuk kelas baru. Kelas yang sudah memakainya tidak berubah. */
    public function aktif(Request $request, MataPelajaran $mataPelajaran)
    {
        $aktif = $request->boolean('aktif');
        $mataPelajaran->update(['aktif' => $aktif]);

        return back()->with('status_master', $aktif
            ? 'Mata pelajaran diaktifkan lagi.'
            : 'Mata pelajaran dinonaktifkan. Kelas yang sudah memakainya tidak berubah.');
    }

    public function destroy(Request $request, MataPelajaran $mataPelajaran)
    {
        $jumlah = $mataPelajaran->mapel()->count();
        if ($jumlah > 0) {
            $pesan = "{$mataPelajaran->nama} tidak bisa dihapus karena dipakai di $jumlah kelas. "
                .'Kalau tidak diajarkan lagi, nonaktifkan saja dari halaman ubahnya.';

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['message' => $pesan], 422)
                : back()->with('gagal', $pesan);
        }

        $mataPelajaran->delete();

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->route('mata-pelajaran.index')->with('simpan', 'Mata pelajaran dihapus.');
    }

    /** Isian form, dengan kode dan urutan bawaan kalau dikosongkan. */
    private function data(MataPelajaranRequest $request, ?MataPelajaran $kecuali = null): array
    {
        $data = $request->validated();

        if (empty($data['kode'])) {
            $terpakai = MataPelajaran::when($kecuali, fn ($q) => $q->whereKeyNot($kecuali->id))
                ->pluck('kode')->mapWithKeys(fn ($k) => [strtoupper($k) => true])->all();
            $data['kode'] = KatalogMapel::kodeUnik(KatalogMapel::tebak($data['nama'])[0], $terpakai);
        }
        if (! isset($data['urutan'])) {
            $data['urutan'] = $kecuali?->urutan ?? KatalogMapel::urutan($data['kode']);
        }

        return $data;
    }
}
