<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\JenisTagihan;
use App\Models\Kelas;
use App\Models\PembayaranSiswa;
use App\Models\RincianPembayaran;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Support\Rupiah;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan keuangan siswa (modul keuangan):
 *
 * - Tagihan diterbitkan per jenis untuk sekumpulan siswa aktif. Tagihan
 *   bulanan dibuat per bulan ("SPP Januari 2027"). Siswa yang sudah punya
 *   tagihan jenis itu untuk bulan yang sama (atau nama yang sama untuk jenis
 *   sekali) dilewati, jadi menerbitkan ulang tidak membuat tagihan ganda.
 * - Pembayaran dicatat untuk satu siswa dan boleh membayar beberapa tagihan
 *   sekaligus, sebagian atau penuh, tapi tidak lebih dari sisanya.
 * - Nomor kuitansi urut per sekolah per tahun tanggal bayar: KW-2027-00001.
 * - Pembayaran yang salah dibatalkan dengan alasan; nomornya tidak dipakai
 *   lagi dan sisa tagihannya kembali.
 * - Tagihan yang sudah ada pembayarannya tidak bisa dibatalkan, dan
 *   potongan tidak boleh membuat yang harus dibayar kurang dari yang sudah
 *   dibayar.
 */
class KeuanganSiswa
{
    public const MAKS_BULAN = 12;

    /** Guru bendahara sekolah itu (id_guru), dari sekolah.pengaturan['keuangan']['bendahara']. */
    public function bendahara(?Sekolah $sekolah = null): Collection
    {
        $sekolah ??= SekolahAktif::get();

        return collect($sekolah?->pengaturan['keuangan']['bendahara'] ?? [])->map(fn ($id) => (string) $id)->values();
    }

    /** @param  iterable<string>  $idGuru */
    public function simpanBendahara(Sekolah $sekolah, iterable $idGuru): void
    {
        $pengaturan = $sekolah->pengaturan ?? [];
        $pengaturan['keuangan']['bendahara'] = collect($idGuru)->map(fn ($id) => (string) $id)->unique()->values()->all();
        $sekolah->forceFill(['pengaturan' => $pengaturan])->save();
    }

    /** Guru aktif ini ditunjuk sebagai bendahara. */
    public function guruBendahara(Guru $guru): bool
    {
        return $guru->aktif && $this->bendahara()->contains((string) $guru->getKey());
    }

    /**
     * Tagihan dan pembayaran yang dilihat siswa itu sendiri atau orang
     * tuanya: tanpa yang dibatalkan.
     *
     * @return array{tagihan: Collection, pembayaran: Collection, sisa: int}
     */
    public function untukKeluarga(Siswa $siswa): array
    {
        $tagihan = TagihanSiswa::berlaku()->where('id_siswa', $siswa->getKey())->urut()->get();

        return [
            'tagihan' => $tagihan->sortBy(fn (TagihanSiswa $t) => $t->sisa() > 0 ? 0 : 1, SORT_REGULAR)->values(),
            'pembayaran' => PembayaranSiswa::berlaku()->where('id_siswa', $siswa->getKey())->with('rincian.tagihan')
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'sisa' => $tagihan->sum(fn (TagihanSiswa $t) => $t->sisa()),
        ];
    }

    /** Kuitansi PDF satu pembayaran. */
    public function kuitansi(PembayaranSiswa $pembayaran)
    {
        $pembayaran->load('rincian.tagihan', 'siswa.kelas.tingkat');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('keuangan.kuitansi', [
            'p' => $pembayaran,
            'sekolah' => SekolahAktif::get(),
        ])->setPaper('a5', 'landscape')
            ->stream(\App\Support\NamaFilePdf::aman('Kuitansi '.$pembayaran->nomor.' '.$pembayaran->siswa?->nama.'.pdf'));
    }

    /**
     * @param  Collection<int, Siswa>  $siswa
     * @param  list<CarbonImmutable>  $bulan  tanggal 1 tiap bulan, untuk jenis bulanan
     * @return array{dibuat: int, dilewati: int, siswa: int}
     */
    public function terbitkan(JenisTagihan $jenis, Collection $siswa, int $nominal, array $bulan = [], ?string $nama = null,
        ?int $jatuhTempoHari = null, ?string $jatuhTempo = null, ?string $oleh = null): array
    {
        $siswa = $siswa->filter(fn (Siswa $s) => $s->isAktif())->values();
        $baris = [];

        if ($jenis->bulanan()) {
            foreach ($bulan as $b) {
                $tempo = $jatuhTempoHari ? $b->setDay(min($jatuhTempoHari, $b->daysInMonth)) : null;
                $baris[] = [
                    'nama' => $jenis->nama.' '.Rupiah::BULAN[$b->month].' '.$b->year,
                    'bulan' => $b->toDateString(),
                    'jatuh_tempo' => $tempo?->toDateString(),
                ];
            }
        } else {
            $baris[] = ['nama' => trim($nama ?: $jenis->nama), 'bulan' => null, 'jatuh_tempo' => $jatuhTempo];
        }

        return DB::transaction(function () use ($jenis, $siswa, $nominal, $baris, $oleh) {
            $sudahAda = TagihanSiswa::berlaku()
                ->where('jenis_tagihan_id', $jenis->getKey())
                ->whereIn('id_siswa', $siswa->modelKeys())
                ->get(['id_siswa', 'nama', 'bulan'])
                ->map(fn (TagihanSiswa $t) => $this->kunci($t->id_siswa, $jenis->bulanan() ? $t->bulan?->toDateString() : $t->nama))
                ->flip();

            $dibuat = 0;
            $dilewati = 0;
            foreach ($siswa as $s) {
                foreach ($baris as $b) {
                    if ($sudahAda->has($this->kunci($s->getKey(), $jenis->bulanan() ? $b['bulan'] : $b['nama']))) {
                        $dilewati++;

                        continue;
                    }
                    TagihanSiswa::create($b + [
                        'id_siswa' => $s->getKey(),
                        'jenis_tagihan_id' => $jenis->getKey(),
                        'id_kelas' => $s->id_kelas,
                        'nominal' => $nominal,
                        'oleh' => $oleh,
                    ]);
                    $dibuat++;
                }
            }

            return ['dibuat' => $dibuat, 'dilewati' => $dilewati, 'siswa' => $siswa->count()];
        });
    }

    private function kunci(string $idSiswa, ?string $nilai): string
    {
        return $idSiswa.'|'.mb_strtolower((string) $nilai);
    }

    /**
     * Catat pembayaran satu siswa.
     *
     * @param  array<int|string, int>  $jumlah  id tagihan => jumlah dibayar
     */
    public function bayar(Siswa $siswa, array $jumlah, string $tanggal, string $cara, ?string $catatan = null, ?string $oleh = null): PembayaranSiswa
    {
        $jumlah = array_filter(array_map('intval', $jumlah), fn (int $j) => $j > 0);
        if ($jumlah === []) {
            throw ValidationException::withMessages(['jumlah' => 'Isi jumlah yang dibayar untuk minimal satu tagihan.']);
        }

        return DB::transaction(function () use ($siswa, $jumlah, $tanggal, $cara, $catatan, $oleh) {
            $tagihan = TagihanSiswa::whereKey(array_keys($jumlah))->lockForUpdate()->get()->keyBy('id');

            $salah = [];
            foreach ($jumlah as $id => $j) {
                $t = $tagihan->get($id);
                if ($t === null || $t->id_siswa !== $siswa->getKey() || $t->batal()) {
                    $salah["jumlah.$id"] = 'Tagihan tidak dikenal atau sudah dibatalkan.';
                } elseif ($j > $t->sisa()) {
                    $salah["jumlah.$id"] = $t->sisa() === 0
                        ? "{$t->nama} sudah lunas."
                        : "Pembayaran {$t->nama} paling banyak ".Rupiah::format($t->sisa()).' (sisa tagihannya).';
                }
            }
            if ($salah !== []) {
                throw ValidationException::withMessages($salah);
            }

            $pembayaran = PembayaranSiswa::create([
                'nomor' => $this->nomorBaru(CarbonImmutable::parse($tanggal)),
                'id_siswa' => $siswa->getKey(),
                'tanggal' => $tanggal,
                'cara' => $cara,
                'total' => array_sum($jumlah),
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
                'oleh' => $oleh,
            ]);
            foreach ($jumlah as $id => $j) {
                RincianPembayaran::create(['pembayaran_id' => $pembayaran->getKey(), 'tagihan_siswa_id' => $id, 'jumlah' => $j]);
            }
            $this->hitungUlang(array_keys($jumlah));

            return $pembayaran;
        });
    }

    /** Nomor kuitansi berikutnya. Dipanggil di dalam transaksi. */
    private function nomorBaru(CarbonImmutable $tanggal): string
    {
        // Kunci baris sekolah supaya dua pembayaran bersamaan tidak mendapat nomor yang sama.
        Sekolah::whereKey(SekolahAktif::id())->lockForUpdate()->first();

        $awalan = 'KW-'.$tanggal->year.'-';
        $terakhir = PembayaranSiswa::where('nomor', 'like', $awalan.'%')->max('nomor');
        $urut = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        return $awalan.str_pad((string) $urut, 5, '0', STR_PAD_LEFT);
    }

    public function batalkanPembayaran(PembayaranSiswa $pembayaran, string $alasan, ?string $oleh = null): void
    {
        if ($pembayaran->batal()) {
            throw ValidationException::withMessages(['alasan' => "Pembayaran {$pembayaran->nomor} sudah dibatalkan."]);
        }

        DB::transaction(function () use ($pembayaran, $alasan, $oleh) {
            $pembayaran->forceFill([
                'dibatalkan_pada' => now(),
                'dibatalkan_oleh' => $oleh,
                'alasan_batal' => trim($alasan),
            ])->save();
            $this->hitungUlang($pembayaran->rincian()->pluck('tagihan_siswa_id')->all());
        });
    }

    public function batalkanTagihan(TagihanSiswa $tagihan, string $alasan): void
    {
        if ($tagihan->batal()) {
            throw ValidationException::withMessages(['alasan' => "{$tagihan->nama} sudah dibatalkan."]);
        }
        if ($tagihan->dibayar > 0) {
            throw ValidationException::withMessages(['alasan' => "{$tagihan->nama} sudah ada pembayarannya. Batalkan pembayarannya dulu, atau beri potongan."]);
        }

        $tagihan->forceFill(['dibatalkan_pada' => now(), 'alasan_batal' => trim($alasan)])->save();
    }

    public function ubahPotongan(TagihanSiswa $tagihan, int $potongan, ?string $keterangan): void
    {
        if ($tagihan->batal()) {
            throw ValidationException::withMessages(['potongan' => "{$tagihan->nama} sudah dibatalkan."]);
        }
        if ($potongan > $tagihan->nominal) {
            throw ValidationException::withMessages(['potongan' => 'Potongan tidak boleh lebih dari nominal tagihan ('.Rupiah::format($tagihan->nominal).').']);
        }
        if ($tagihan->nominal - $potongan < $tagihan->dibayar) {
            throw ValidationException::withMessages(['potongan' => 'Potongan paling banyak '.Rupiah::format($tagihan->nominal - $tagihan->dibayar).', karena sudah dibayar '.Rupiah::format($tagihan->dibayar).'.']);
        }

        $tagihan->forceFill([
            'potongan' => $potongan,
            'keterangan_potongan' => $potongan > 0 && $keterangan !== null && trim($keterangan) !== '' ? trim($keterangan) : null,
        ])->save();
    }

    /** Hitung ulang kolom dibayar dari pembayaran yang tidak dibatalkan. */
    public function hitungUlang(array $idTagihan): void
    {
        foreach (array_unique($idTagihan) as $id) {
            $dibayar = (int) RincianPembayaran::query()
                ->join('pembayaran_siswa', 'pembayaran_siswa.id', '=', 'pembayaran_rincian.pembayaran_id')
                ->whereNull('pembayaran_siswa.dibatalkan_pada')
                ->where('pembayaran_rincian.tagihan_siswa_id', $id)
                ->sum('pembayaran_rincian.jumlah');
            TagihanSiswa::whereKey($id)->update(['dibayar' => $dibayar]);
        }
    }

    /**
     * Jumlah per kelas siswa sekarang (siswa aktif) dari tagihan yang tidak
     * dibatalkan: ditagih, dibayar, sisa, sisa yang lewat jatuh tempo, dan
     * siswa yang masih punya sisa. Kunci: id_kelas.
     *
     * @return Collection<string, object>
     */
    public function rekapPerKelas(): Collection
    {
        return $this->rekap()
            ->where('siswa.status', Siswa::AKTIF)
            ->groupBy('siswa.id_kelas')
            ->selectRaw('siswa.id_kelas as kunci')
            ->get()
            ->keyBy('kunci');
    }

    /** Rekap per siswa (kunci id_siswa), untuk satu kelas atau siswa tertentu. */
    public function rekapPerSiswa(?Kelas $kelas = null, ?array $idSiswa = null): Collection
    {
        return $this->rekap()
            ->when($kelas, fn ($q) => $q->where('siswa.id_kelas', $kelas->getKey())->where('siswa.status', Siswa::AKTIF))
            ->when($idSiswa !== null, fn ($q) => $q->whereIn('siswa.id_siswa', $idSiswa))
            ->groupBy('siswa.id_siswa')
            ->selectRaw('siswa.id_siswa as kunci')
            ->get()
            ->keyBy('kunci');
    }

    /** Siswa lulus atau keluar yang masih punya sisa tagihan. */
    public function rekapAlumni(): object
    {
        return $this->rekap()
            ->where('siswa.status', '!=', Siswa::AKTIF)
            ->first();
    }

    private function rekap()
    {
        $sisa = '(tagihan_siswa.nominal - tagihan_siswa.potongan - tagihan_siswa.dibayar)';

        return TagihanSiswa::query()
            ->join('siswa', 'siswa.id_siswa', '=', 'tagihan_siswa.id_siswa')
            ->whereNull('tagihan_siswa.dibatalkan_pada')
            ->selectRaw('COALESCE(SUM(tagihan_siswa.nominal - tagihan_siswa.potongan), 0) as ditagih')
            ->selectRaw('COALESCE(SUM(tagihan_siswa.dibayar), 0) as dibayar')
            ->selectRaw("COALESCE(SUM($sisa), 0) as sisa")
            ->selectRaw("COALESCE(SUM(CASE WHEN tagihan_siswa.jatuh_tempo < ? THEN $sisa ELSE 0 END), 0) as lewat", [WaktuSekolah::hariIni()->toDateString()])
            ->selectRaw("COUNT(DISTINCT CASE WHEN $sisa > 0 THEN tagihan_siswa.id_siswa END) as menunggak");
    }
}
