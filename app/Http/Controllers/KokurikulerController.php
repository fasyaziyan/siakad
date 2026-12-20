<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Kurikulum;
use App\Models\NilaiKokurikuler;
use App\Models\Siswa;
use App\Services\KunciRapot;
use App\Support\SekolahAktif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Kokurikuler (pengganti P5): kegiatan per semester dengan koordinator,
 * kelas peserta dan dimensi yang dinilai (admin), lalu capaian tiap siswa
 * per dimensi dan deskripsinya (admin, atau guru koordinator selama jadwal
 * input nilai aktif).
 */
class KokurikulerController extends Controller
{
    public function index()
    {
        $kegiatan = Kokurikuler::with('koordinator', 'kurikulum', 'kelas.tingkat')->withCount('nilai')
            ->orderByDesc('id_kuri')->orderBy('nama')->get();

        return view('kokurikuler.index', compact('kegiatan'));
    }

    /** Kegiatan yang dikoordinasi guru yang login. */
    public function saya()
    {
        $guru = Auth::guard('guru')->user();
        $kegiatan = Kokurikuler::with('kurikulum')->withCount('nilai')->where('id_koordinator', $guru->getKey())
            ->orderByDesc('id_kuri')->orderBy('nama')->get();

        return view('kokurikuler.saya', compact('kegiatan'));
    }

    public function create()
    {
        return view('kokurikuler.create', $this->dataForm(null));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        DB::transaction(function () use ($data) {
            $kegiatan = Kokurikuler::create($data);
            $kegiatan->kelas()->sync($this->barisKelas($data['kelas']));
        });

        return redirect()->route('kokurikuler.index')->with('simpan', "Kegiatan kokurikuler {$data['nama']} ditambahkan.");
    }

    public function edit(Kokurikuler $kokurikuler)
    {
        return view('kokurikuler.edit', $this->dataForm($kokurikuler));
    }

    public function update(Request $request, Kokurikuler $kokurikuler)
    {
        $data = $this->validasi($request, $kokurikuler);
        DB::transaction(function () use ($kokurikuler, $data) {
            $kokurikuler->update($data);
            $kokurikuler->kelas()->sync($this->barisKelas($data['kelas']));
        });

        return redirect()->route('kokurikuler.index')->with('edit', "Kegiatan kokurikuler {$kokurikuler->nama} diubah.");
    }

    public function destroy(Request $request, Kokurikuler $kokurikuler)
    {
        if ($kokurikuler->nilai()->exists()) {
            $pesan = "{$kokurikuler->nama} tidak bisa dihapus karena sudah ada siswa yang dinilai.";

            return $request->expectsJson() || $request->ajax()
                ? response()->json(['message' => $pesan], 422)
                : back()->with('gagal', $pesan);
        }

        $kokurikuler->delete();

        return $request->expectsJson() || $request->ajax()
            ? response()->json(['message' => 'Data Berhasil Dihapus'])
            : redirect()->route('kokurikuler.index')->with('simpan', 'Kegiatan kokurikuler dihapus.');
    }

    /** Capaian peserta per dimensi dan deskripsinya. */
    public function nilai(Kokurikuler $kokurikuler, KunciRapot $kunci)
    {
        $this->bolehKelola($kokurikuler);

        $peserta = $this->peserta($kokurikuler);
        $nilai = NilaiKokurikuler::where('id_kokurikuler', $kokurikuler->id)->get()->keyBy(fn ($n) => (string) $n->id_siswa);
        $terkunci = $kunci->siswaTerkunci($kokurikuler->id_kuri, $peserta->pluck('id_siswa'))->map(fn ($id) => (string) $id)->all();
        $bolehUbah = $this->bolehUbah();
        $admin = Auth::guard('user')->check();

        return view('kokurikuler.nilai', compact('kokurikuler', 'peserta', 'nilai', 'terkunci', 'bolehUbah', 'admin'));
    }

    public function simpanNilai(Request $request, Kokurikuler $kokurikuler, KunciRapot $kunci)
    {
        $this->bolehKelola($kokurikuler);
        abort_unless($this->bolehUbah(), 403, 'Jadwal input nilai sedang ditutup.');

        $data = $request->validate([
            'capaian' => 'nullable|array',
            'capaian.*' => 'nullable|array',
            'capaian.*.*' => ['nullable', Rule::in(array_keys(Kokurikuler::CAPAIAN))],
            'deskripsi' => 'nullable|array',
            'deskripsi.*' => 'nullable|string|max:1000',
        ], [
            'capaian.*.*.in' => 'Pilih capaian yang tersedia.',
            'deskripsi.*.max' => 'Deskripsi paling panjang 1000 huruf.',
        ]);

        $peserta = $this->peserta($kokurikuler)->pluck('id_siswa')->map(fn ($id) => (string) $id);
        $terkunci = $kunci->siswaTerkunci($kokurikuler->id_kuri, $peserta)->map(fn ($id) => (string) $id)->all();
        $idSiswa = collect(array_keys($data['capaian'] ?? []))->merge(array_keys($data['deskripsi'] ?? []))
            ->map(fn ($id) => (string) $id)->unique();

        DB::transaction(function () use ($kokurikuler, $data, $peserta, $terkunci, $idSiswa) {
            foreach ($idSiswa as $id) {
                if (! $peserta->contains($id) || in_array($id, $terkunci, true)) {
                    continue;
                }
                // Hanya dimensi kegiatan ini.
                $capaian = collect($data['capaian'][$id] ?? [])->only($kokurikuler->dimensi)->filter()->all();
                $deskripsi = trim((string) ($data['deskripsi'][$id] ?? ''));
                $otomatis = Kokurikuler::deskripsiOtomatis($capaian);
                if ($capaian === [] && $deskripsi === '') {
                    NilaiKokurikuler::where('id_kokurikuler', $kokurikuler->id)->where('id_siswa', $id)->delete();
                    continue;
                }
                NilaiKokurikuler::updateOrCreate(
                    ['id_kokurikuler' => $kokurikuler->id, 'id_siswa' => $id],
                    [
                        'id_kuri' => $kokurikuler->id_kuri,
                        'capaian' => $capaian === [] ? null : $capaian,
                        // Kosong atau sama dengan yang otomatis: tetap otomatis.
                        'deskripsi' => $deskripsi === '' || preg_replace('/\s+/', ' ', $deskripsi) === $otomatis ? null : $deskripsi,
                    ],
                );
            }
        });

        return redirect()->route('kokurikuler.nilai', $kokurikuler)->with('success', 'Capaian kokurikuler disimpan.');
    }

    private function dataForm(?Kokurikuler $kokurikuler): array
    {
        $sekolah = SekolahAktif::get();

        return [
            'kokurikuler' => $kokurikuler,
            'guru' => Guru::untukPilihan($kokurikuler?->id_koordinator)->orderBy('nama_guru')->get(),
            'kurikulum' => Kurikulum::orderByDesc('tahun_ajaran')->orderByDesc('semester')->get(),
            // Semester yang sedang dipakai kelas, untuk pilihan bawaan.
            'kuriSekarang' => Kelas::aktif()->whereNotNull('id_kuri')->value('id_kuri'),
            'kelas' => Kelas::untukPilihan()->with('tingkat')->get()->sortBy(fn ($k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values(),
            'dimensi' => Kokurikuler::pilihanDimensi($sekolah),
            'madrasah' => (bool) $sekolah?->madrasah(),
        ];
    }

    private function validasi(Request $request, ?Kokurikuler $kecuali = null): array
    {
        $dimensi = array_keys(Kokurikuler::pilihanDimensi(SekolahAktif::get()));

        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'tema' => 'nullable|string|max:255',
            'id_kuri' => ['required', 'string', SekolahAktif::exists('kurikulum', 'id_kuri')],
            // Guru nonaktif hanya boleh tetap dipilih kalau memang koordinator sekarang.
            'id_koordinator' => ['nullable', 'string', SekolahAktif::existsAktif('guru', 'id_guru', $kecuali?->id_koordinator)],
            'kelas' => 'required|array|min:1',
            'kelas.*' => ['string', SekolahAktif::exists('kelas', 'id_kelas')],
            'dimensi' => 'required|array|min:1',
            'dimensi.*' => [Rule::in($dimensi)],
        ], [
            'nama.required' => 'Nama kegiatan harus diisi.',
            'id_kuri.required' => 'Pilih semester.',
            'kelas.required' => 'Pilih minimal satu kelas.',
            'dimensi.required' => 'Pilih minimal satu dimensi.',
            'dimensi.*.in' => 'Pilih dimensi dari daftar.',
            'id_koordinator.exists' => 'Pilih guru aktif dari daftar.',
        ]);

        if ($kecuali !== null && $kecuali->id_kuri !== $data['id_kuri'] && $kecuali->nilai()->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['id_kuri' => 'Semester tidak bisa diganti karena sudah ada siswa yang dinilai.']);
        }

        // Urutan dimensi mengikuti daftar, bukan urutan centang.
        $data['dimensi'] = array_values(array_intersect($dimensi, $data['dimensi']));

        return $data;
    }

    /** @return array<int, string> kelas peserta, tanpa dobel */
    private function barisKelas(array $kelas): array
    {
        return array_values(array_unique($kelas));
    }

    /** Siswa aktif di kelas kegiatan ini yang semesternya sama dengan kegiatan. */
    private function peserta(Kokurikuler $kokurikuler)
    {
        $kelas = $kokurikuler->kelas()->where('kelas.id_kuri', $kokurikuler->id_kuri)->pluck('kelas.id_kelas');

        return Siswa::aktif()->whereIn('id_kelas', $kelas)->with('kelas.tingkat')->orderBy('id_kelas')->orderBy('nama')->get();
    }

    private function bolehKelola(Kokurikuler $kokurikuler): void
    {
        if (Auth::guard('user')->check()) {
            return;
        }
        abort_unless($kokurikuler->dikoordinasiOleh(Auth::guard('guru')->user()), 403);
    }

    private function bolehUbah(): bool
    {
        return Auth::guard('user')->check() || Jadwal::where('status', 'Active')->exists();
    }
}
