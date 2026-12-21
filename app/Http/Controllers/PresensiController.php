<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Services\PresensiHarian;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Presensi harian (modul presensi): daftar kelas dengan status hari ini,
 * isi presensi satu kelas satu hari, rekap bulanan, dan guru piket (admin).
 * Admin semua kelas, wali kelas kelasnya, guru piket semua kelas.
 */
class PresensiController extends Controller
{
    public function __construct(private readonly PresensiHarian $presensi)
    {
    }

    public function index(Request $request)
    {
        $akun = $this->akun();
        $tanggal = $this->tanggal($request);
        $kelas = $this->presensi->kelasUntuk($akun);
        $ringkasan = $this->presensi->ringkasanHari($kelas, $tanggal);
        $admin = $akun instanceof User;
        $guru = $admin ? Guru::aktif()->orderBy('nama_guru')->get() : collect();
        $piket = $admin ? $this->presensi->piket() : collect();

        return view('presensi.index', compact('kelas', 'ringkasan', 'tanggal', 'admin', 'guru', 'piket'));
    }

    public function isi(Request $request, Kelas $kelas)
    {
        $this->bolehIsi($kelas);
        $tanggal = $this->tanggal($request);
        $daftar = $this->presensi->daftar($kelas, $tanggal);
        $larangan = $this->presensi->cekTanggal($kelas, $tanggal);
        $kelas->loadMissing('tingkat', 'kurikulum');

        return view('presensi.isi', compact('kelas', 'tanggal', 'daftar', 'larangan'));
    }

    public function simpan(Request $request, Kelas $kelas)
    {
        $this->bolehIsi($kelas);
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'status' => 'required|array',
            'status.*' => ['required', Rule::in(array_keys(Presensi::STATUS))],
            'keterangan' => 'array',
            'keterangan.*' => 'nullable|string|max:200',
        ], [
            'tanggal.*' => 'Tanggal presensi tidak dikenal.',
            'status.required' => 'Belum ada siswa yang diisi.',
            'status.*.in' => 'Status presensi harus hadir, sakit, izin atau alpa.',
            'keterangan.*.max' => 'Keterangan paling banyak 200 karakter.',
        ]);

        $tanggal = CarbonImmutable::createFromFormat('!Y-m-d', $data['tanggal']);
        $hasil = $this->presensi->simpan($kelas, $tanggal, $data['status'], $data['keterangan'] ?? [], $this->namaAkun());

        $pesan = "Presensi {$hasil['disimpan']} siswa tanggal {$tanggal->format('d-m-Y')} disimpan.";
        if ($hasil['dilewati'] > 0) {
            $pesan .= " {$hasil['dilewati']} siswa dilewati karena rapotnya sudah dikunci atau tanggal itu tercatat di semester lain.";
        }

        return redirect()->route('presensi.isi', [$kelas, 'tanggal' => $tanggal->toDateString()])->with('success', $pesan);
    }

    public function hapus(Request $request, Kelas $kelas)
    {
        $this->bolehIsi($kelas);
        $data = $request->validate(['tanggal' => 'required|date_format:Y-m-d'], ['tanggal.*' => 'Tanggal presensi tidak dikenal.']);
        $tanggal = CarbonImmutable::createFromFormat('!Y-m-d', $data['tanggal']);
        $jumlah = $this->presensi->hapus($kelas, $tanggal);

        return redirect()->route('presensi.isi', [$kelas, 'tanggal' => $tanggal->toDateString()])
            ->with('success', "Presensi {$jumlah} siswa tanggal {$tanggal->format('d-m-Y')} dihapus.");
    }

    public function rekap(Request $request, Kelas $kelas)
    {
        $this->bolehIsi($kelas);
        $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan'))
            ? CarbonImmutable::createFromFormat('!Y-m', $request->query('bulan'))
            : WaktuSekolah::hariIni()->startOfMonth();
        $rekap = $this->presensi->rekapBulan($kelas, $bulan);
        $kelas->loadMissing('tingkat');

        return view('presensi.rekap', $rekap + compact('kelas', 'bulan'));
    }

    /** Presensi siswa yang login di semester berjalan. */
    public function siswa(\App\Services\RapotService $rapot)
    {
        $siswa = Auth::guard('siswa')->user();
        $idKuri = $rapot->kurikulumSekarang($siswa);
        $jumlah = $idKuri === null ? null : ($this->presensi->jumlah($idKuri, [$siswa->id_siswa])[(string) $siswa->id_siswa] ?? null);
        $tidakHadir = $idKuri === null ? collect() : Presensi::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $idKuri)
            ->where('status', '!=', Presensi::HADIR)->orderByDesc('tanggal')->get();

        return view('presensi.siswa', compact('siswa', 'jumlah', 'tidakHadir'));
    }

    /** Guru piket boleh mengisi presensi semua kelas. Hanya admin. */
    public function piket(Request $request)
    {
        $data = $request->validate([
            'piket' => 'array',
            'piket.*' => [SekolahAktif::existsAktif('guru', 'id_guru')],
        ], ['piket.*.exists' => 'Guru piket tidak dikenal atau sudah nonaktif.']);

        $this->presensi->simpanPiket(SekolahAktif::get(), $data['piket'] ?? []);

        return redirect()->route('presensi.index')->with('success', 'Guru piket disimpan.');
    }

    private function akun(): ?Authenticatable
    {
        return Auth::guard('user')->user() ?? Auth::guard('guru')->user();
    }

    private function namaAkun(): ?string
    {
        $akun = $this->akun();

        return $akun instanceof Guru ? $akun->nama_guru : $akun?->name;
    }

    private function bolehIsi(Kelas $kelas): void
    {
        abort_unless($kelas->aktif && $kelas->id_kuri !== null, 404);
        abort_unless($this->presensi->bolehIsi($this->akun(), $kelas), 403, 'Kamu tidak bisa mengisi presensi kelas ini.');
    }

    private function tanggal(Request $request): CarbonImmutable
    {
        $isi = (string) $request->query('tanggal', '');
        $tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $isi) ? CarbonImmutable::createFromFormat('!Y-m-d', $isi) : false;

        return $tanggal && $tanggal->format('Y-m-d') === $isi ? $tanggal : WaktuSekolah::hariIni();
    }
}
