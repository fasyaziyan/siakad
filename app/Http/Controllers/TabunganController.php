<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LogAkses;
use App\Models\Siswa;
use App\Models\TabunganSiswa as Transaksi;
use App\Services\TabunganSiswa;
use App\Support\Rupiah;
use App\Support\WaktuSekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Tabungan siswa (modul tabungan): admin dan guru bendahara mencatat setoran
 * dan penarikan dengan bukti PDF; siswa melihat tabungannya sendiri. Aturan
 * di App\Services\TabunganSiswa.
 */
class TabunganController extends Controller
{
    public function __construct(private readonly TabunganSiswa $tabungan)
    {
    }

    public function index()
    {
        $kelas = Kelas::aktif()->with('tingkat')->withCount(['siswa' => fn ($q) => $q->aktif()])->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
        $saldo = $this->tabungan->saldoPerKelas();
        $hariIni = WaktuSekolah::hariIni();
        $bulanIni = Transaksi::berlaku()
            ->whereDate('tanggal', '>=', $hariIni->startOfMonth()->toDateString())
            ->whereDate('tanggal', '<=', $hariIni->toDateString())
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'setor' THEN jumlah ELSE 0 END), 0) as setor")
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'tarik' THEN jumlah ELSE 0 END), 0) as tarik")
            ->first();

        return view('tabungan.index', [
            'kelas' => $kelas,
            'saldo' => $saldo,
            'totalSaldo' => (int) $this->tabungan->saldoPer()->sum(),
            'setorBulanIni' => (int) $bulanIni->setor,
            'tarikBulanIni' => (int) $bulanIni->tarik,
            // Kalau modul keuangan mati, bendahara dipilih di halaman ini (hanya admin).
            'guru' => ! \App\Support\ModulSekolah::nyala('keuangan') && Auth::guard('user')->check()
                ? \App\Models\Guru::aktif()->orderBy('nama_guru')->get(['id_guru', 'nama_guru']) : null,
            'bendahara' => app(\App\Services\KeuanganSiswa::class)->bendahara(),
        ]);
    }

    public function kelas(Kelas $kelas)
    {
        return view('tabungan.kelas', ['kelas' => $kelas->load('tingkat'), 'baris' => $this->tabungan->kelas($kelas)]);
    }

    public function siswa(Siswa $siswa)
    {
        return view('tabungan.siswa', [
            'siswa' => $siswa->load('kelas.tingkat'),
            'saldo' => $this->tabungan->saldo($siswa),
            'transaksi' => Transaksi::where('id_siswa', $siswa->getKey())->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'hariIni' => WaktuSekolah::hariIni()->toDateString(),
        ]);
    }

    public function catat(Request $request, Siswa $siswa)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Transaksi::JENIS))],
            'jumlah' => 'required|string|max:20',
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.WaktuSekolah::hariIni()->toDateString(),
            'catatan' => 'nullable|string|max:255',
        ], [
            'jenis.required' => 'Pilih setor atau tarik.',
            'jenis.in' => 'Pilih setor atau tarik.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date_format' => 'Tanggal tidak dikenal.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
            'catatan.max' => 'Catatan paling banyak 255 karakter.',
        ]);
        $jumlah = Rupiah::baca($data['jumlah']);
        if ($jumlah === null || $jumlah < 1 || $jumlah > 100000000) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah diisi angka rupiah bulat tanpa sen, 1 sampai 100.000.000.']);
        }
        if ($data['jenis'] === Transaksi::SETOR && ! $siswa->isAktif()) {
            throw ValidationException::withMessages(['jenis' => 'Siswa yang sudah lulus atau keluar tidak bisa menabung lagi, hanya menarik saldonya.']);
        }

        $t = $this->tabungan->catat($siswa, $data['jenis'], $jumlah, $data['tanggal'], $data['catatan'] ?? null, $this->oleh());

        return redirect()->route('tabungan.siswa', $siswa)
            ->with('success', "{$t->namaJenis()} {$t->rupiah()} dicatat dengan bukti {$t->nomor}. Saldo sekarang ".Rupiah::format($this->tabungan->saldo($siswa)).'.')
            ->with('bukti', $t->getKey());
    }

    public function batal(Request $request, Transaksi $tabungan)
    {
        $data = $request->validate(['alasan' => 'required|string|max:150'], [
            'alasan.required' => 'Tulis alasan membatalkan transaksi.',
            'alasan.max' => 'Alasan paling banyak 150 karakter.',
        ]);
        $this->tabungan->batalkan($tabungan, $data['alasan'], $this->oleh());

        return redirect()->route('tabungan.siswa', $tabungan->id_siswa)
            ->with('success', "Transaksi {$tabungan->nomor} dibatalkan.");
    }

    public function bukti(Transaksi $tabungan)
    {
        LogAkses::catat(LogAkses::CETAK_KUITANSI, $tabungan->siswa, $tabungan->nomor);

        return $this->tabungan->bukti($tabungan);
    }

    /** Tabungan siswa yang login. */
    public function saya()
    {
        $siswa = Auth::guard('siswa')->user();

        return view('tabungan.saya', [
            'siswa' => $siswa,
            'saldo' => $this->tabungan->saldo($siswa),
            'riwayat' => $this->tabungan->riwayat($siswa),
            'bukti' => fn (Transaksi $t) => route('tabungan.bukti_saya', $t),
        ]);
    }

    public function buktiSaya(Transaksi $tabungan)
    {
        abort_unless($tabungan->id_siswa === Auth::guard('siswa')->id() && ! $tabungan->batal(), 404);

        return $this->tabungan->bukti($tabungan);
    }

    private function oleh(): ?string
    {
        return Auth::guard('user')->user()?->name ?? Auth::guard('guru')->user()?->nama_guru;
    }
}
