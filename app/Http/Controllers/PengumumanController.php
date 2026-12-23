<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Pengumuman;
use App\Services\NotifikasiOrtu;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pengumuman sekolah (modul pengumuman). Admin menulis, mengubah dan
 * menghapus; guru dan siswa membaca yang ditujukan ke mereka di papan
 * pengumuman dan dashboard.
 */
class PengumumanController extends Controller
{
    public function index()
    {
        $pengumuman = Pengumuman::with('kelas.tingkat')->urut()->paginate(20);

        return view('pengumuman.index', compact('pengumuman'));
    }

    public function create()
    {
        return view('pengumuman.create', ['pengumuman' => null, 'kelas' => $this->pilihanKelas()]);
    }

    public function store(Request $request, NotifikasiOrtu $notifikasi)
    {
        $data = $this->validasi($request);
        $pengumuman = Pengumuman::create($data + ['oleh' => Auth::guard('user')->user()?->name]);
        $jumlah = $notifikasi->pengumumanTerbit($pengumuman);

        return redirect()->route('pengumuman.index')->with('success', "Pengumuman \"{$data['judul']}\" disimpan."
            .($jumlah > 0 ? " $jumlah akun orang tua akan diberi tahu." : ''));
    }

    public function edit(Pengumuman $pengumuman)
    {
        return view('pengumuman.edit', ['pengumuman' => $pengumuman, 'kelas' => $this->pilihanKelas($pengumuman->id_kelas)]);
    }

    public function update(Request $request, Pengumuman $pengumuman, NotifikasiOrtu $notifikasi)
    {
        $pengumuman->update($this->validasi($request, $pengumuman));
        $notifikasi->pengumumanDiubah($pengumuman, $pengumuman->wasChanged(['untuk_ortu', 'id_kelas', 'tampil_mulai']));

        return redirect()->route('pengumuman.index')->with('success', "Pengumuman \"{$pengumuman->judul}\" diubah.");
    }

    public function destroy(Pengumuman $pengumuman, NotifikasiOrtu $notifikasi)
    {
        $notifikasi->pengumumanDihapus($pengumuman);
        $pengumuman->delete();

        return redirect()->route('pengumuman.index')->with('success', "Pengumuman \"{$pengumuman->judul}\" dihapus.");
    }

    /** Papan pengumuman guru dan siswa. */
    public function papan()
    {
        $akun = $this->pembaca();
        $pengumuman = Pengumuman::untukDibaca($akun);
        $agenda = Pengumuman::agenda($akun, 10);

        return view('pengumuman.papan', compact('pengumuman', 'agenda'));
    }

    public function baca(Pengumuman $pengumuman)
    {
        abort_unless(Pengumuman::untuk($this->pembaca())->tampil()->whereKey($pengumuman->getKey())->exists(), 404);

        return view('pengumuman.baca', compact('pengumuman'));
    }

    private function pembaca()
    {
        return Auth::guard('guru')->user() ?? Auth::guard('siswa')->user();
    }

    private function pilihanKelas(?string $terpilih = null)
    {
        return Kelas::untukPilihan($terpilih)->with('tingkat')->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
    }

    private function validasi(Request $request, ?Pengumuman $pengumuman = null): array
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'isi' => 'required|string|max:5000',
            'sasaran' => 'required|array|min:1',
            'sasaran.*' => 'in:'.implode(',', array_keys(Pengumuman::SASARAN)),
            'id_kelas' => ['nullable', SekolahAktif::existsAktif('kelas', 'id_kelas', $pengumuman?->id_kelas)],
            'tampil_mulai' => 'required|date_format:Y-m-d',
            'tampil_sampai' => 'nullable|date_format:Y-m-d|after_or_equal:tampil_mulai',
            'tanggal_kegiatan' => 'nullable|date_format:Y-m-d',
            'penting' => 'boolean',
        ], [
            'judul.required' => 'Judul wajib diisi.',
            'judul.max' => 'Judul paling banyak 150 karakter.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
            'isi.max' => 'Isi pengumuman paling banyak 5000 karakter.',
            'sasaran.required' => 'Pilih minimal satu sasaran: guru, siswa atau orang tua.',
            'sasaran.min' => 'Pilih minimal satu sasaran: guru, siswa atau orang tua.',
            'sasaran.*.in' => 'Sasaran pengumuman tidak dikenal.',
            'id_kelas.exists' => 'Kelas tidak dikenal atau sudah nonaktif.',
            'tampil_mulai.required' => 'Tanggal mulai tampil wajib diisi.',
            'tampil_mulai.date_format' => 'Tanggal mulai tampil tidak dikenal.',
            'tampil_sampai.date_format' => 'Tanggal selesai tampil tidak dikenal.',
            'tampil_sampai.after_or_equal' => 'Tanggal selesai tampil tidak boleh sebelum tanggal mulai.',
            'tanggal_kegiatan.date_format' => 'Tanggal kegiatan tidak dikenal.',
        ]);

        $hasil = [
            'judul' => trim($data['judul']),
            'isi' => trim($data['isi']),
            'id_kelas' => $data['id_kelas'] ?? null,
            'tampil_mulai' => $data['tampil_mulai'],
            'tampil_sampai' => $data['tampil_sampai'] ?? null,
            'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
            'penting' => (bool) ($data['penting'] ?? false),
        ];
        foreach (array_keys(Pengumuman::SASARAN) as $kolom) {
            $hasil[$kolom] = in_array($kolom, $data['sasaran'], true);
        }

        return $hasil;
    }
}
