<?php

namespace App\Http\Controllers;

use App\Models\OrangTua;
use App\Models\PembayaranSiswa;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\Siswa;
use App\Models\TabunganSiswa as TransaksiTabungan;
use App\Services\KeuanganSiswa;
use App\Services\PresensiHarian;
use App\Services\RapotData;
use App\Services\RapotService;
use App\Services\TabunganSiswa;
use App\Support\AksesLulus;
use App\Support\ModulSekolah;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman orang tua (modul ortu): anak-anaknya, rapor yang sudah terbit,
 * presensi semester berjalan (kalau modul presensi nyala) dan pengumuman
 * untuk orang tua, dan tagihan anak (modul keuangan). Orang tua hanya bisa membuka anak yang tertaut ke
 * akunnya; anak lain membalas 404.
 *
 * Anak yang sudah lulus atau keluar tetap tampil selama masa akses rapor
 * sekolah (AksesLulus), tetapi hanya rapor yang sudah terbit yang bisa
 * dibuka dan dicetak.
 */
class OrtuController extends Controller
{
    public function index()
    {
        $ortu = $this->ortu();
        $anak = $ortu->anakAktif();
        $anakLulus = $ortu->anak()->where('siswa.status', '!=', Siswa::AKTIF)->get()
            ->filter(fn (Siswa $s) => AksesLulus::berlaku($s))->values();
        $modul = ModulSekolah::untuk();
        $pengumuman = $modul->pakai('pengumuman') ? Pengumuman::untukDibaca($ortu, 5) : null;
        $agenda = $modul->pakai('pengumuman') ? Pengumuman::agenda($ortu) : collect();

        return view('ortu.index', compact('ortu', 'anak', 'anakLulus', 'pengumuman', 'agenda'));
    }

    public function anak(RapotService $rapot, PresensiHarian $presensi, Siswa $siswa)
    {
        $this->milik($siswa, bolehLulus: true);
        $semester = $rapot->semesterTerbit($siswa)->reverse()->values();

        // Anak lulus atau keluar: hanya rapor, sampai masa aksesnya habis.
        if (! $siswa->isAktif()) {
            $aksesSampai = AksesLulus::sampai($siswa);

            return view('ortu.anak', compact('siswa', 'semester', 'aksesSampai') + [
                'jumlah' => null, 'tidakHadir' => collect(), 'keuangan' => null, 'tabungan' => null,
            ]);
        }
        $aksesSampai = null;

        $jumlah = null;
        $tidakHadir = collect();
        $idKuri = $rapot->kurikulumSekarang($siswa);
        if (ModulSekolah::nyala('presensi') && $idKuri !== null) {
            $jumlah = $presensi->jumlah($idKuri, [$siswa->id_siswa])[(string) $siswa->id_siswa];
            $tidakHadir = Presensi::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $idKuri)
                ->where('status', '!=', Presensi::HADIR)->orderByDesc('tanggal')->limit(20)->get();
        }
        $siswa->loadMissing('kelas.tingkat');
        $keuangan = ModulSekolah::nyala('keuangan') ? app(KeuanganSiswa::class)->untukKeluarga($siswa) + [
            'kuitansi' => fn (PembayaranSiswa $p) => route('ortu.kuitansi', [$siswa, $p]),
        ] : null;

        $tabungan = ModulSekolah::nyala('tabungan') ? [
            'saldo' => app(TabunganSiswa::class)->saldo($siswa),
            'riwayat' => app(TabunganSiswa::class)->riwayat($siswa, 20),
            'bukti' => fn (TransaksiTabungan $t) => route('ortu.bukti_tabungan', [$siswa, $t]),
        ] : null;

        return view('ortu.anak', compact('siswa', 'semester', 'jumlah', 'tidakHadir', 'keuangan', 'tabungan', 'aksesSampai'));
    }

    /** Kuitansi pembayaran anak ini (modul keuangan). */
    public function kuitansi(KeuanganSiswa $keuangan, Siswa $siswa, PembayaranSiswa $pembayaran)
    {
        $this->milik($siswa);
        abort_unless($pembayaran->id_siswa === $siswa->getKey() && ! $pembayaran->batal(), 404);

        return $keuangan->kuitansi($pembayaran);
    }

    public function rapor(RapotService $rapot, Siswa $siswa, string $idKuri)
    {
        $this->milik($siswa, bolehLulus: true);
        $data = $this->rapotTerbit($rapot, $siswa, $idKuri);

        return view('ortu.rapor', $data->toView() + compact('siswa'));
    }

    public function cetak(RapotService $rapot, Siswa $siswa, string $idKuri)
    {
        $this->milik($siswa, bolehLulus: true);

        return $rapot->cetak($siswa, $this->rapotTerbit($rapot, $siswa, $idKuri));
    }

    public function pengumuman(Pengumuman $pengumuman)
    {
        abort_unless(Pengumuman::untuk($this->ortu())->tampil()->whereKey($pengumuman->getKey())->exists(), 404);

        return view('ortu.pengumuman', compact('pengumuman'));
    }

    /** Bukti tabungan anak ini (modul tabungan). */
    public function buktiTabungan(TabunganSiswa $layanan, Siswa $siswa, TransaksiTabungan $tabungan)
    {
        $this->milik($siswa);
        abort_unless($tabungan->id_siswa === $siswa->getKey() && ! $tabungan->batal(), 404);

        return $layanan->bukti($tabungan);
    }

    private function ortu(): OrangTua
    {
        return Auth::guard('ortu')->user();
    }

    /**
     * Hanya anak yang tertaut ke akun ini dan masih bersekolah. Halaman rapor
     * juga menerima anak lulus atau keluar yang masa akses rapornya belum habis.
     */
    private function milik(Siswa $siswa, bool $bolehLulus = false): void
    {
        $bisa = $siswa->isAktif() || ($bolehLulus && AksesLulus::berlaku($siswa));
        abort_unless($bisa && $this->ortu()->anak()->whereKey($siswa->getKey())->exists(), 404);
    }

    /** Rapor yang belum diterbitkan sekolah tidak bisa dibuka orang tua. */
    private function rapotTerbit(RapotService $rapot, Siswa $siswa, string $idKuri): RapotData
    {
        $data = $rapot->semester($siswa, $idKuri);
        abort_unless($data->terbit(), 403, 'Rapor semester ini belum diterbitkan sekolah.');

        return $data;
    }
}
