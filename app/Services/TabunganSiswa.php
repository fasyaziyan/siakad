<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TabunganSiswa as Transaksi;
use App\Support\Rupiah;
use App\Support\SekolahAktif;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan tabungan siswa (modul tabungan):
 *
 * - Saldo = setoran dikurangi penarikan yang tidak dibatalkan.
 * - Penarikan tidak boleh lebih dari saldo.
 * - Nomor bukti urut per sekolah per tahun tanggal transaksi: TB-2027-00001.
 * - Transaksi yang salah dibatalkan dengan alasan. Setoran tidak bisa
 *   dibatalkan kalau saldonya sudah terpakai untuk penarikan (saldo jadi minus).
 */
class TabunganSiswa
{
    public function saldo(Siswa $siswa): int
    {
        return (int) ($this->saldoPer([$siswa->getKey()])->get($siswa->getKey()) ?? 0);
    }

    /**
     * Saldo per siswa (kunci id_siswa).
     *
     * @param  list<string>|null  $idSiswa  null: semua siswa
     * @return Collection<string, int>
     */
    public function saldoPer(?array $idSiswa = null): Collection
    {
        return Transaksi::berlaku()
            ->when($idSiswa !== null, fn ($q) => $q->whereIn('id_siswa', $idSiswa))
            ->groupBy('id_siswa')
            ->selectRaw("id_siswa, COALESCE(SUM(CASE WHEN jenis = 'setor' THEN jumlah ELSE -jumlah END), 0) as saldo")
            ->pluck('saldo', 'id_siswa')
            ->map(fn ($s) => (int) $s);
    }

    /** Saldo semua siswa aktif per kelas sekarang (kunci id_kelas). */
    public function saldoPerKelas(): Collection
    {
        return Transaksi::berlaku()
            ->join('siswa', 'siswa.id_siswa', '=', 'tabungan_siswa.id_siswa')
            ->where('siswa.status', Siswa::AKTIF)
            ->groupBy('siswa.id_kelas')
            ->selectRaw("siswa.id_kelas as kunci, COALESCE(SUM(CASE WHEN tabungan_siswa.jenis = 'setor' THEN tabungan_siswa.jumlah ELSE -tabungan_siswa.jumlah END), 0) as saldo")
            ->pluck('saldo', 'kunci')
            ->map(fn ($s) => (int) $s);
    }

    public function catat(Siswa $siswa, string $jenis, int $jumlah, string $tanggal, ?string $catatan = null, ?string $oleh = null): Transaksi
    {
        if ($jumlah < 1) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah diisi angka rupiah lebih dari 0.']);
        }

        return DB::transaction(function () use ($siswa, $jenis, $jumlah, $tanggal, $catatan, $oleh) {
            // Kunci baris sekolah: nomor bukti dan saldo tidak boleh dibaca dua transaksi bersamaan.
            Sekolah::whereKey(SekolahAktif::id())->lockForUpdate()->first();

            if ($jenis === Transaksi::TARIK && $jumlah > ($saldo = $this->saldo($siswa))) {
                throw ValidationException::withMessages(['jumlah' => 'Penarikan paling banyak '.Rupiah::format($saldo).' (saldo tabungan).']);
            }

            $awalan = 'TB-'.CarbonImmutable::parse($tanggal)->year.'-';
            $terakhir = Transaksi::where('nomor', 'like', $awalan.'%')->max('nomor');
            $urut = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

            return Transaksi::create([
                'nomor' => $awalan.str_pad((string) $urut, 5, '0', STR_PAD_LEFT),
                'id_siswa' => $siswa->getKey(),
                'tanggal' => $tanggal,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'oleh' => $oleh,
            ]);
        });
    }

    public function batalkan(Transaksi $transaksi, string $alasan, ?string $oleh = null): void
    {
        if ($transaksi->batal()) {
            throw ValidationException::withMessages(['alasan' => "Transaksi {$transaksi->nomor} sudah dibatalkan."]);
        }

        DB::transaction(function () use ($transaksi, $alasan, $oleh) {
            Sekolah::whereKey(SekolahAktif::id())->lockForUpdate()->first();

            if ($transaksi->setor() && $this->saldo($transaksi->siswa) < $transaksi->jumlah) {
                throw ValidationException::withMessages(['alasan' => "Setoran {$transaksi->nomor} sudah terpakai untuk penarikan. Batalkan penarikannya dulu."]);
            }

            $transaksi->forceFill([
                'dibatalkan_pada' => now(),
                'dibatalkan_oleh' => $oleh,
                'alasan_batal' => trim($alasan),
            ])->save();
        });
    }

    /** Riwayat yang dilihat siswa sendiri atau orang tuanya (tanpa yang dibatalkan). */
    public function riwayat(Siswa $siswa, ?int $batas = null): Collection
    {
        return Transaksi::berlaku()->where('id_siswa', $siswa->getKey())
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->when($batas, fn ($q) => $q->limit($batas))
            ->get();
    }

    /** Bukti transaksi PDF. */
    public function bukti(Transaksi $transaksi)
    {
        $transaksi->load('siswa.kelas.tingkat');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('tabungan.bukti', [
            't' => $transaksi,
            'sekolah' => SekolahAktif::get(),
            'saldo' => $this->saldoSampai($transaksi),
        ])->setPaper('a5', 'landscape')
            ->stream(\App\Support\NamaFilePdf::aman('Bukti tabungan '.$transaksi->nomor.' '.$transaksi->siswa?->nama.'.pdf'));
    }

    /** Saldo setelah transaksi ini (urut tanggal lalu id), untuk bukti. */
    public function saldoSampai(Transaksi $transaksi): int
    {
        return (int) Transaksi::berlaku()->where('id_siswa', $transaksi->id_siswa)
            ->where(fn ($q) => $q->whereDate('tanggal', '<', $transaksi->tanggal->toDateString())
                ->orWhere(fn ($q) => $q->whereDate('tanggal', $transaksi->tanggal->toDateString())->where('id', '<=', $transaksi->id)))
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis = 'setor' THEN jumlah ELSE -jumlah END), 0) as saldo")
            ->value('saldo');
    }

    /** Saldo siswa aktif satu kelas, urut nama. */
    public function kelas(Kelas $kelas): Collection
    {
        $siswa = $kelas->siswa()->aktif()->orderBy('nama')->get();
        $saldo = $this->saldoPer($siswa->modelKeys());

        return $siswa->map(fn (Siswa $s) => (object) ['siswa' => $s, 'saldo' => $saldo->get($s->getKey(), 0)]);
    }
}
