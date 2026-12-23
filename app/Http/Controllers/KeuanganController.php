<?php

namespace App\Http\Controllers;

use App\Models\JenisTagihan;
use App\Models\Kelas;
use App\Models\LogAkses;
use App\Models\PembayaranSiswa;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Services\KeuanganSiswa;
use App\Services\LaporanPenerimaan;
use App\Services\PengingatWhatsApp;
use App\Support\Rupiah;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Keuangan siswa (modul keuangan) untuk admin: ringkasan tunggakan per
 * kelas, penerbitan tagihan, kartu keuangan satu siswa (tagihan, potongan,
 * pembayaran), kuitansi PDF dan laporan penerimaan. Aturannya di
 * App\Services\KeuanganSiswa.
 */
class KeuanganController extends Controller
{
    public function __construct(private readonly KeuanganSiswa $keuangan)
    {
    }

    public function index(Request $request)
    {
        $kelas = Kelas::aktif()->with('tingkat')->withCount(['siswa' => fn ($q) => $q->aktif()])->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
        $rekap = $this->keuangan->rekapPerKelas();
        $alumni = $this->keuangan->rekapAlumni();

        $cari = trim((string) $request->query('cari', ''));
        $hasilCari = $cari === '' ? null : Siswa::with('kelas.tingkat')
            ->where(fn ($q) => $q->where('nama', 'like', '%'.$cari.'%')->orWhere('nisn', $cari)->orWhere('nis', $cari))
            ->orderBy('nama')->limit(20)->get();

        $hariIni = WaktuSekolah::hariIni();
        $bulanIni = PembayaranSiswa::berlaku()
            ->whereDate('tanggal', '>=', $hariIni->startOfMonth()->toDateString())
            ->whereDate('tanggal', '<=', $hariIni->toDateString())
            ->sum('total');

        return view('keuangan.index', [
            'kelas' => $kelas,
            'rekap' => $rekap,
            'alumni' => $alumni,
            'cari' => $cari,
            'hasilCari' => $hasilCari,
            'total' => (object) [
                'sisa' => (int) $rekap->sum('sisa') + (int) $alumni->sisa,
                'lewat' => (int) $rekap->sum('lewat') + (int) $alumni->lewat,
                'menunggak' => (int) $rekap->sum('menunggak') + (int) $alumni->menunggak,
                'bulanIni' => (int) $bulanIni,
            ],
            'adaJenis' => JenisTagihan::exists(),
        ]);
    }

    /** Tunggakan tiap siswa aktif satu kelas. */
    public function kelas(Kelas $kelas, PengingatWhatsApp $pengingat)
    {
        $siswa = $kelas->siswa()->aktif()->orderBy('nama')->get();

        return view('keuangan.kelas', [
            'kelas' => $kelas->load('tingkat'),
            'siswa' => $siswa,
            'rekap' => $this->keuangan->rekapPerSiswa($kelas),
            'wa' => $pengingat->status($siswa),
        ]);
    }

    /** Kartu keuangan satu siswa: tagihan, form pembayaran dan riwayat pembayaran. */
    public function siswa(Siswa $siswa, PengingatWhatsApp $pengingat)
    {
        $tagihan = TagihanSiswa::where('id_siswa', $siswa->getKey())->with('kelas.tingkat')->urut()->get();
        $pembayaran = PembayaranSiswa::where('id_siswa', $siswa->getKey())->with('rincian.tagihan')
            ->orderByDesc('tanggal')->orderByDesc('id')->get();

        return view('keuangan.siswa', [
            'siswa' => $siswa->load('kelas.tingkat'),
            'tagihan' => $tagihan,
            'terbuka' => $tagihan->filter(fn (TagihanSiswa $t) => $t->sisa() > 0)->values(),
            'pembayaran' => $pembayaran,
            'hariIni' => WaktuSekolah::hariIni()->toDateString(),
            'wa' => $pengingat->status(collect([$siswa]))->get($siswa->getKey()),
        ]);
    }

    /**
     * Buka WhatsApp di perangkat admin atau bendahara dengan pesan pengingat
     * tagihan yang sudah terisi. Pesannya baru terkirim setelah dia menekan
     * kirim di WhatsApp.
     */
    public function whatsapp(Siswa $siswa, PengingatWhatsApp $pengingat)
    {
        $tautan = $pengingat->tautan($siswa);
        if ($tautan === null) {
            return redirect()->route('keuangan.siswa', $siswa)
                ->withErrors(['whatsapp' => 'Pengingat tidak bisa dibuat: siswa ini tidak punya tagihan yang harus dibayar, atau nomor HP orang tuanya kosong atau salah.']);
        }
        LogAkses::catat(LogAkses::PENGINGAT_WA, $siswa);

        return redirect()->away($tautan);
    }

    public function bayar(Request $request, Siswa $siswa)
    {
        $data = $request->validate([
            'jumlah' => 'required|array',
            'jumlah.*' => 'nullable|string|max:20',
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:'.WaktuSekolah::hariIni()->toDateString(),
            'cara' => ['required', Rule::in(array_keys(PembayaranSiswa::CARA))],
            'catatan' => 'nullable|string|max:255',
        ], [
            'jumlah.required' => 'Isi jumlah yang dibayar untuk minimal satu tagihan.',
            'tanggal.required' => 'Tanggal bayar wajib diisi.',
            'tanggal.date_format' => 'Tanggal bayar tidak dikenal.',
            'tanggal.before_or_equal' => 'Tanggal bayar tidak boleh setelah hari ini.',
            'cara.required' => 'Pilih cara bayar.',
            'cara.in' => 'Cara bayar tidak dikenal.',
            'catatan.max' => 'Catatan paling banyak 255 karakter.',
        ]);

        $jumlah = [];
        $salah = [];
        foreach ($data['jumlah'] as $id => $isian) {
            if ($isian === null || trim($isian) === '') {
                continue;
            }
            $angka = Rupiah::baca($isian);
            if ($angka === null) {
                $salah["jumlah.$id"] = "Jumlah \"$isian\" bukan angka rupiah bulat. Tulis seperti 150.000, tanpa sen.";
            } elseif ($angka > 0) {
                $jumlah[$id] = $angka;
            }
        }
        if ($salah !== []) {
            throw ValidationException::withMessages($salah);
        }

        $pembayaran = $this->keuangan->bayar($siswa, $jumlah, $data['tanggal'], $data['cara'], $data['catatan'] ?? null, $this->oleh());

        return redirect()->route('keuangan.siswa', $siswa)
            ->with('success', "Pembayaran {$pembayaran->rupiah()} dicatat dengan kuitansi {$pembayaran->nomor}.")
            ->with('kuitansi', $pembayaran->getKey());
    }

    public function potongan(Request $request, TagihanSiswa $tagihanSiswa)
    {
        $tagihan = $tagihanSiswa;
        $data = $request->validate([
            'potongan' => 'nullable|string|max:20',
            'keterangan_potongan' => 'nullable|string|max:150',
        ], ['keterangan_potongan.max' => 'Keterangan potongan paling banyak 150 karakter.']);

        $potongan = ($data['potongan'] ?? '') === '' ? 0 : Rupiah::baca($data['potongan']);
        if ($potongan === null) {
            throw ValidationException::withMessages(['potongan' => 'Potongan bukan angka rupiah bulat. Tulis seperti 25.000, tanpa sen.']);
        }
        $this->keuangan->ubahPotongan($tagihan, $potongan, $data['keterangan_potongan'] ?? null);

        return redirect()->route('keuangan.siswa', $tagihan->id_siswa)
            ->with('success', $potongan > 0
                ? "Potongan {$tagihan->nama} jadi ".Rupiah::format($potongan).'.'
                : "Potongan {$tagihan->nama} dihapus.");
    }

    public function batalTagihan(Request $request, TagihanSiswa $tagihanSiswa)
    {
        $tagihan = $tagihanSiswa;
        $data = $request->validate(['alasan' => 'required|string|max:150'], [
            'alasan.required' => 'Tulis alasan membatalkan tagihan.',
            'alasan.max' => 'Alasan paling banyak 150 karakter.',
        ]);
        $this->keuangan->batalkanTagihan($tagihan, $data['alasan']);

        return redirect()->route('keuangan.siswa', $tagihan->id_siswa)->with('success', "{$tagihan->nama} dibatalkan.");
    }

    public function batalPembayaran(Request $request, PembayaranSiswa $pembayaran)
    {
        $data = $request->validate(['alasan' => 'required|string|max:150'], [
            'alasan.required' => 'Tulis alasan membatalkan pembayaran.',
            'alasan.max' => 'Alasan paling banyak 150 karakter.',
        ]);
        $this->keuangan->batalkanPembayaran($pembayaran, $data['alasan'], $this->oleh());

        return redirect()->route('keuangan.siswa', $pembayaran->id_siswa)
            ->with('success', "Pembayaran {$pembayaran->nomor} dibatalkan. Sisa tagihannya kembali seperti sebelum dibayar.");
    }

    public function kuitansi(PembayaranSiswa $pembayaran)
    {
        LogAkses::catat(LogAkses::CETAK_KUITANSI, $pembayaran->siswa, $pembayaran->nomor);

        return $this->keuangan->kuitansi($pembayaran);
    }

    /** Tagihan dan pembayaran siswa yang login. */
    public function saya()
    {
        $siswa = Auth::guard('siswa')->user();

        return view('keuangan.saya', $this->keuangan->untukKeluarga($siswa) + [
            'siswa' => $siswa,
            'kuitansi' => fn (PembayaranSiswa $p) => route('keuangan.kuitansi_saya', $p),
        ]);
    }

    public function kuitansiSaya(PembayaranSiswa $pembayaran)
    {
        abort_unless($pembayaran->id_siswa === Auth::guard('siswa')->id() && ! $pembayaran->batal(), 404);

        return $this->keuangan->kuitansi($pembayaran);
    }

    /** Guru yang boleh membuka keuangan selain admin (hanya admin yang mengatur). */
    public function bendahara(Request $request)
    {
        abort_unless(\App\Support\ModulSekolah::nyala('keuangan') || \App\Support\ModulSekolah::nyala('tabungan'), 404);
        $data = $request->validate([
            'bendahara' => 'array',
            'bendahara.*' => SekolahAktif::existsAktif('guru', 'id_guru'),
        ], ['bendahara.*.exists' => 'Guru tidak dikenal atau sudah nonaktif.']);
        $this->keuangan->simpanBendahara(SekolahAktif::get(), $data['bendahara'] ?? []);

        return back()->with('success', 'Bendahara disimpan.');
    }

    /** Laporan penerimaan: pembayaran di antara dua tanggal, dengan jumlah per cara bayar. */
    public function pembayaran(Request $request, LaporanPenerimaan $laporan)
    {
        [$dari, $sampai] = $this->rentang($request);
        $pembayaran = $laporan->pembayaran($dari, $sampai);
        $perCara = $laporan->perCara($pembayaran);

        return view('keuangan.pembayaran', [
            'pembayaran' => $pembayaran,
            'dari' => $dari,
            'sampai' => $sampai,
            'total' => $perCara->sum(),
            'perCara' => $perCara,
        ]);
    }

    /** Laporan penerimaan yang sama sebagai file Excel. */
    public function unduhPembayaran(Request $request, LaporanPenerimaan $laporan)
    {
        [$dari, $sampai] = $this->rentang($request);
        $path = tempnam(sys_get_temp_dir(), 'penerimaan');
        $laporan->excel($dari, $sampai, $path);

        return response()->download($path, "penerimaan-$dari-sampai-$sampai.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Rentang tanggal laporan (?dari=&sampai=). Bawaannya awal bulan ini
     * sampai hari ini; yang terbalik ditukar.
     *
     * @return array{0: string, 1: string}
     */
    private function rentang(Request $request): array
    {
        $hariIni = WaktuSekolah::hariIni();
        $data = $request->validate([
            'dari' => 'nullable|date_format:Y-m-d',
            'sampai' => 'nullable|date_format:Y-m-d',
        ]);
        $rentang = [
            $data['dari'] ?? $hariIni->startOfMonth()->toDateString(),
            $data['sampai'] ?? $hariIni->toDateString(),
        ];
        sort($rentang);

        return $rentang;
    }

    public function formTerbitkan()
    {
        $jenis = JenisTagihan::aktif()->orderBy('nama')->get();
        $kelas = Kelas::aktif()->with('tingkat')->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
        $siswa = Siswa::aktif()->whereIn('id_kelas', $kelas->modelKeys())->orderBy('nama')->get(['id_siswa', 'nama', 'nisn', 'id_kelas'])
            ->groupBy('id_kelas');
        $bulan = WaktuSekolah::hariIni()->startOfMonth();

        return view('keuangan.terbitkan', compact('jenis', 'kelas', 'siswa', 'bulan'));
    }

    public function terbitkan(Request $request)
    {
        $data = $request->validate([
            'jenis_tagihan_id' => ['required', SekolahAktif::exists('jenis_tagihan', 'id')->where('aktif', true)],
            'nominal' => 'required|string|max:20',
            'sasaran' => 'required|in:semua,kelas,siswa',
            'kelas' => 'required_if:sasaran,kelas|array',
            'kelas.*' => SekolahAktif::existsAktif('kelas', 'id_kelas'),
            'siswa' => 'required_if:sasaran,siswa|array',
            'siswa.*' => SekolahAktif::exists('siswa', 'id_siswa'),
            'bulan_mulai' => 'nullable|date_format:Y-m',
            'bulan_sampai' => 'nullable|date_format:Y-m',
            'jatuh_tempo_hari' => 'nullable|integer|min:1|max:31',
            'nama' => 'nullable|string|max:100',
            'jatuh_tempo' => 'nullable|date_format:Y-m-d',
        ], [
            'jenis_tagihan_id.required' => 'Pilih jenis tagihan.',
            'jenis_tagihan_id.exists' => 'Jenis tagihan tidak dikenal atau sudah nonaktif.',
            'nominal.required' => 'Nominal wajib diisi.',
            'sasaran.required' => 'Pilih untuk siapa tagihan ini.',
            'kelas.required_if' => 'Pilih minimal satu kelas.',
            'kelas.*.exists' => 'Kelas tidak dikenal atau sudah nonaktif.',
            'siswa.required_if' => 'Pilih minimal satu siswa.',
            'siswa.*.exists' => 'Siswa tidak dikenal.',
            'bulan_mulai.date_format' => 'Bulan mulai tidak dikenal.',
            'bulan_sampai.date_format' => 'Bulan sampai tidak dikenal.',
            'jatuh_tempo_hari.*' => 'Tanggal jatuh tempo tiap bulan diisi 1 sampai 31.',
            'nama.max' => 'Nama tagihan paling banyak 100 karakter.',
            'jatuh_tempo.date_format' => 'Tanggal jatuh tempo tidak dikenal.',
        ]);

        $jenis = JenisTagihan::findOrFail($data['jenis_tagihan_id']);
        $nominal = Rupiah::baca($data['nominal']);
        if ($nominal === null || $nominal < 1 || $nominal > 100000000) {
            throw ValidationException::withMessages(['nominal' => 'Nominal diisi angka rupiah bulat tanpa sen, 1 sampai 100.000.000.']);
        }

        $bulan = [];
        if ($jenis->bulanan()) {
            if (empty($data['bulan_mulai'])) {
                throw ValidationException::withMessages(['bulan_mulai' => 'Pilih bulan tagihan.']);
            }
            $mulai = CarbonImmutable::createFromFormat('!Y-m', $data['bulan_mulai']);
            $akhir = CarbonImmutable::createFromFormat('!Y-m', $data['bulan_sampai'] ?? $data['bulan_mulai']);
            if ($akhir->lt($mulai)) {
                throw ValidationException::withMessages(['bulan_sampai' => 'Bulan sampai tidak boleh sebelum bulan mulai.']);
            }
            for ($b = $mulai; $b->lte($akhir); $b = $b->addMonth()) {
                $bulan[] = $b;
            }
            if (count($bulan) > KeuanganSiswa::MAKS_BULAN) {
                throw ValidationException::withMessages(['bulan_sampai' => 'Paling banyak '.KeuanganSiswa::MAKS_BULAN.' bulan sekali terbit.']);
            }
        }

        $siswa = match ($data['sasaran']) {
            'semua' => Siswa::aktif()->whereIn('id_kelas', Kelas::aktif()->select('id_kelas'))->get(),
            'kelas' => Siswa::aktif()->whereIn('id_kelas', $data['kelas'])->get(),
            'siswa' => Siswa::aktif()->whereIn('id_siswa', $data['siswa'])->get(),
        };
        if ($siswa->isEmpty()) {
            throw ValidationException::withMessages(['sasaran' => 'Tidak ada siswa aktif yang dituju.']);
        }

        $hasil = $this->keuangan->terbitkan(
            $jenis, $siswa, $nominal, $bulan, $data['nama'] ?? null,
            isset($data['jatuh_tempo_hari']) ? (int) $data['jatuh_tempo_hari'] : null,
            $data['jatuh_tempo'] ?? null, $this->oleh(),
        );

        $pesan = "{$hasil['dibuat']} tagihan diterbitkan untuk {$hasil['siswa']} siswa.";
        if ($hasil['dilewati'] > 0) {
            $pesan .= " {$hasil['dilewati']} dilewati karena siswanya sudah punya tagihan yang sama.";
        }

        return redirect()->route('keuangan.index')->with('success', $pesan);
    }

    private function oleh(): ?string
    {
        return Auth::guard('user')->user()?->name ?? Auth::guard('guru')->user()?->nama_guru;
    }
}
