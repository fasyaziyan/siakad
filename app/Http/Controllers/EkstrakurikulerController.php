<?php

namespace App\Http\Controllers;

use App\Models\AnggotaEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Services\KunciRapot;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Ekstrakurikuler: daftar kegiatan dan pembinanya (admin), lalu anggota
 * semester berjalan dengan predikat dan keterangan untuk rapor (admin, atau
 * guru pembina selama jadwal input nilai aktif).
 *
 * Semester anggota adalah semester kelas siswa saat ditambahkan; halaman
 * anggota hanya menampilkan siswa aktif di semester kelasnya sekarang.
 */
class EkstrakurikulerController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');
        $ekskul = Ekstrakurikuler::filterAktif($status)->with('pembina')->orderByDesc('wajib')->orderBy('nama')->get();
        $jumlah = $this->jumlahAnggota($ekskul->pluck('id'));

        return view('ekstrakurikuler.index', compact('ekskul', 'status', 'jumlah'));
    }

    /** Kegiatan yang dibina guru yang login. */
    public function saya()
    {
        $guru = Auth::guard('guru')->user();
        $ekskul = Ekstrakurikuler::aktif()->where('id_pembina', $guru->getKey())->orderBy('nama')->get();
        $jumlah = $this->jumlahAnggota($ekskul->pluck('id'));

        return view('ekstrakurikuler.saya', compact('ekskul', 'jumlah'));
    }

    public function create()
    {
        return view('ekstrakurikuler.create', ['ekstrakurikuler' => null, 'guru' => Guru::untukPilihan()->orderBy('nama_guru')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        Ekstrakurikuler::create($data);

        return redirect()->route('ekskul.index')->with('simpan', "Ekstrakurikuler {$data['nama']} ditambahkan.");
    }

    public function edit(Ekstrakurikuler $ekstrakurikuler)
    {
        $guru = Guru::untukPilihan($ekstrakurikuler->id_pembina)->orderBy('nama_guru')->get();

        return view('ekstrakurikuler.edit', compact('ekstrakurikuler', 'guru'));
    }

    public function update(Request $request, Ekstrakurikuler $ekstrakurikuler)
    {
        $ekstrakurikuler->update($this->validasi($request, $ekstrakurikuler));

        return redirect()->route('ekskul.index')->with('edit', "Ekstrakurikuler {$ekstrakurikuler->nama} diubah.");
    }

    public function aktif(Request $request, Ekstrakurikuler $ekstrakurikuler)
    {
        $aktif = $request->boolean('aktif');
        $ekstrakurikuler->update(['aktif' => $aktif]);

        return back()->with('status_master', $aktif
            ? 'Ekstrakurikuler diaktifkan lagi.'
            : 'Ekstrakurikuler dinonaktifkan. Nilai yang sudah ada tetap di rapor.');
    }

    public function destroy(Request $request, Ekstrakurikuler $ekstrakurikuler)
    {
        if ($ekstrakurikuler->anggota()->exists()) {
            $pesan = "{$ekstrakurikuler->nama} tidak bisa dihapus karena sudah punya anggota. Nonaktifkan saja kalau tidak ada lagi.";

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['message' => $pesan], 422)
                : back()->with('gagal', $pesan);
        }

        $ekstrakurikuler->delete();

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->route('ekskul.index')->with('simpan', 'Ekstrakurikuler dihapus.');
    }

    /** Anggota semester berjalan, dengan predikat dan keterangan. */
    public function anggota(Ekstrakurikuler $ekstrakurikuler, KunciRapot $kunci)
    {
        $this->bolehKelola($ekstrakurikuler);

        $anggota = $this->anggotaSekarang($ekstrakurikuler)->get();
        $terkunci = $this->terkunci($anggota, $kunci);
        $idAnggota = $anggota->pluck('id_siswa')->map(fn ($id) => (string) $id)->all();
        $calon = Siswa::aktif()->with('kelas.tingkat')->orderBy('id_kelas')->orderBy('nama')->get()
            ->reject(fn (Siswa $s) => in_array((string) $s->id_siswa, $idAnggota, true));
        $kelas = Kelas::aktif()->with('tingkat')->get()->sortBy(fn ($k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
        $bolehUbah = $this->bolehUbah();
        $admin = Auth::guard('user')->check();

        return view('ekstrakurikuler.anggota', compact('ekstrakurikuler', 'anggota', 'terkunci', 'calon', 'kelas', 'bolehUbah', 'admin'));
    }

    /** Tambah anggota: siswa yang dipilih dan/atau semua siswa aktif satu kelas. */
    public function tambahAnggota(Request $request, Ekstrakurikuler $ekstrakurikuler, KunciRapot $kunci)
    {
        $this->bolehKelola($ekstrakurikuler);
        abort_unless($this->bolehUbah(), 403, 'Jadwal input nilai sedang ditutup.');
        abort_unless($ekstrakurikuler->aktif, 422, 'Ekstrakurikuler ini nonaktif.');

        $data = $request->validate([
            'siswa' => 'nullable|array',
            'siswa.*' => ['string', SekolahAktif::exists('siswa', 'id_siswa')],
            'kelas' => ['nullable', 'string', SekolahAktif::exists('kelas', 'id_kelas')],
        ]);

        $siswa = Siswa::aktif()->where(function ($q) use ($data) {
            $q->whereIn('id_siswa', $data['siswa'] ?? [])
                ->when($data['kelas'] ?? null, fn ($q, $kelas) => $q->orWhere('id_kelas', $kelas));
        })->with('kelas')->get();

        $ditambah = 0;
        DB::transaction(function () use ($siswa, $ekstrakurikuler, $kunci, &$ditambah) {
            foreach ($siswa as $satu) {
                $idKuri = $satu->kelas?->id_kuri;
                if ($idKuri === null || $kunci->terkunci($satu->id_siswa, $idKuri)) {
                    continue;
                }
                $baris = AnggotaEkskul::firstOrCreate(['id_ekskul' => $ekstrakurikuler->id, 'id_siswa' => $satu->id_siswa, 'id_kuri' => $idKuri]);
                $ditambah += $baris->wasRecentlyCreated ? 1 : 0;
            }
        });

        return redirect()->route('ekskul.anggota', $ekstrakurikuler)->with('success', "$ditambah siswa ditambahkan.");
    }

    /** Simpan predikat dan keterangan, dan keluarkan anggota yang dicentang. */
    public function simpanAnggota(Request $request, Ekstrakurikuler $ekstrakurikuler, KunciRapot $kunci)
    {
        $this->bolehKelola($ekstrakurikuler);
        abort_unless($this->bolehUbah(), 403, 'Jadwal input nilai sedang ditutup.');

        $data = $request->validate([
            'predikat' => 'nullable|array',
            'predikat.*' => ['nullable', Rule::in(array_keys(Ekstrakurikuler::PREDIKAT))],
            'keterangan' => 'nullable|array',
            'keterangan.*' => 'nullable|string|max:500',
            'hapus' => 'nullable|array',
        ], [
            'predikat.*.in' => 'Pilih predikat yang tersedia.',
            'keterangan.*.max' => 'Keterangan paling panjang 500 huruf.',
        ]);

        $anggota = $this->anggotaSekarang($ekstrakurikuler)->get()->keyBy(fn ($a) => (string) $a->id);
        $terkunci = $this->terkunci($anggota, $kunci);
        $hapus = collect($data['hapus'] ?? [])->map(fn ($id) => (string) $id);

        DB::transaction(function () use ($anggota, $terkunci, $hapus, $data) {
            foreach ($anggota as $id => $baris) {
                if (in_array((string) $baris->id_siswa, $terkunci, true)) {
                    continue;
                }
                if ($hapus->contains($id)) {
                    $baris->delete();
                    continue;
                }
                if (array_key_exists($id, $data['predikat'] ?? []) || array_key_exists($id, $data['keterangan'] ?? [])) {
                    $keterangan = trim((string) ($data['keterangan'][$id] ?? ''));
                    $baris->update([
                        'predikat' => ($data['predikat'][$id] ?? null) ?: null,
                        'keterangan' => $keterangan === '' ? null : $keterangan,
                    ]);
                }
            }
        });

        return redirect()->route('ekskul.anggota', $ekstrakurikuler)->with('success', 'Nilai ekstrakurikuler disimpan.');
    }

    private function validasi(Request $request, ?Ekstrakurikuler $kecuali = null): array
    {
        $request->merge(['nama' => preg_replace('/\s+/', ' ', trim((string) $request->input('nama')))]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) use ($kecuali) {
                // Tanpa membedakan huruf besar/kecil, di semua database.
                $ada = Ekstrakurikuler::whereRaw('LOWER(nama) = ?', [mb_strtolower((string) $value)])
                    ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali->id))->exists();
                if ($ada) {
                    $fail('Ekstrakurikuler dengan nama ini sudah ada.');
                }
            }],
            // Guru nonaktif hanya boleh tetap dipilih kalau memang pembina sekarang.
            'id_pembina' => ['nullable', 'string', SekolahAktif::existsAktif('guru', 'id_guru', $kecuali?->id_pembina)],
            'wajib' => 'nullable|boolean',
        ], [
            'nama.required' => 'Nama ekstrakurikuler harus diisi.',
            'id_pembina.exists' => 'Pilih guru dari daftar.',
        ]);
        $data['wajib'] = $request->boolean('wajib');

        return $data;
    }

    /** Admin, atau guru pembina kegiatan ini. */
    private function bolehKelola(Ekstrakurikuler $ekskul): void
    {
        if (Auth::guard('user')->check()) {
            return;
        }
        abort_unless($ekskul->dibinaOleh(Auth::guard('guru')->user()), 403);
    }

    /** Admin kapan saja; guru pembina hanya saat jadwal input nilai aktif. */
    private function bolehUbah(): bool
    {
        return Auth::guard('user')->check() || Jadwal::where('status', 'Active')->exists();
    }

    /** Anggota yang semesternya sama dengan semester kelas siswa aktif itu sekarang. */
    private function anggotaSekarang(Ekstrakurikuler $ekskul)
    {
        return AnggotaEkskul::query()
            ->join('siswa', 'siswa.id_siswa', '=', 'anggota_ekskul.id_siswa')
            ->join('kelas', 'kelas.id_kelas', '=', 'siswa.id_kelas')
            ->leftJoin('tingkat', 'tingkat.id_tingkat', '=', 'kelas.id_tingkat')
            ->where('anggota_ekskul.id_ekskul', $ekskul->id)
            ->whereColumn('kelas.id_kuri', 'anggota_ekskul.id_kuri')
            ->where('siswa.status', Siswa::AKTIF)
            ->orderBy('tingkat.nama_tingkat')->orderBy('kelas.nama_kelas')->orderBy('siswa.nama')
            ->select('anggota_ekskul.*', 'siswa.nama', 'kelas.nama_kelas', 'tingkat.nama_tingkat');
    }

    /** @return array<int, string> siswa yang rapot semester itu sudah dikunci */
    private function terkunci(Collection $anggota, KunciRapot $kunci): array
    {
        return $anggota->groupBy('id_kuri')
            ->flatMap(fn ($baris, $idKuri) => $kunci->siswaTerkunci($idKuri, $baris->pluck('id_siswa')))
            ->map(fn ($id) => (string) $id)->values()->all();
    }

    /** @return array<int, int> id ekskul => jumlah anggota semester berjalan */
    private function jumlahAnggota(Collection $idEkskul): array
    {
        return AnggotaEkskul::query()
            ->join('siswa', 'siswa.id_siswa', '=', 'anggota_ekskul.id_siswa')
            ->join('kelas', 'kelas.id_kelas', '=', 'siswa.id_kelas')
            ->whereIn('anggota_ekskul.id_ekskul', $idEkskul)
            ->whereColumn('kelas.id_kuri', 'anggota_ekskul.id_kuri')
            ->where('siswa.status', Siswa::AKTIF)
            ->groupBy('anggota_ekskul.id_ekskul')
            ->selectRaw('anggota_ekskul.id_ekskul, COUNT(*) AS jumlah')
            ->toBase()->pluck('jumlah', 'id_ekskul')->map(fn ($n) => (int) $n)->all();
    }
}
