<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Nilai;
use App\Models\PenerbitanRapor;
use App\Models\RiwayatKelas;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\IdMaster;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Illuminate\Support\Collection;

/**
 * Urutan pekerjaan admin di akhir semester, dengan status tiap langkah yang
 * dihitung dari data sekolah: input nilai ditutup, rapor diperiksa dan
 * diterbitkan, semester berikutnya disiapkan, semester ditutup, lalu (setelah
 * semester Genap) kenaikan kelas dan kelulusan.
 *
 * Begitu semester Genap ditutup, semua kelas sudah berada di semester baru.
 * Kenaikan kelas semester yang baru ditutup itu dianggap menunggu sampai
 * semua siswa pindah, admin menandainya selesai, atau nilai semester baru
 * mulai diisi.
 */
class AkhirSemester
{
    public function __construct(private readonly KunciRapot $kunci, private readonly RaporKelas $raporKelas)
    {
    }

    /**
     * Semester yang sedang dipakai kelas, yang paling lama dulu. Seharusnya
     * hanya satu; kalau lebih, yang paling lama yang harus ditutup.
     *
     * @return Collection<int, Kurikulum>
     */
    public function semesterBerjalan(): Collection
    {
        return Kurikulum::whereIn('id_kuri', $this->kunci->semesterAktif())
            ->orderBy('tahun_ajaran')->orderBy('semester')->get();
    }

    public function inputTerbuka(): ?Jadwal
    {
        return Jadwal::buka()->orderByDesc('tanggal_selesai')->first();
    }

    /** Jadwal terakhir yang tanggalnya sudah lewat, untuk keterangan langkah 1. */
    public function jadwalTerakhir(): ?Jadwal
    {
        return Jadwal::where('tanggal_selesai', '<=', WaktuSekolah::sekarang()->format('Y-m-d H:i:s'))
            ->orderByDesc('tanggal_selesai')->first();
    }

    /** Tutup semua jadwal yang sedang membuka input nilai. */
    public function tutupInput(): int
    {
        return Jadwal::buka()->update(['status' => Jadwal::SELESAI]);
    }

    /**
     * Kelas di satu semester dengan kelengkapan rapor dan penerbitannya: kelas
     * aktif di semester itu dan kelas yang punya riwayat siswa di sana.
     *
     * @return Collection<int, object{kelas: Kelas, siswa: int, lengkap: int, terbit: ?PenerbitanRapor}>
     */
    public function kelas(string $idKuri): Collection
    {
        $terbit = PenerbitanRapor::where('id_kuri', $idKuri)->get()->keyBy('id_kelas');

        return Kelas::with('tingkat', 'guru')
            ->where(function ($q) use ($idKuri) {
                $q->where(fn ($q) => $q->aktif()->where('id_kuri', $idKuri))
                    ->orWhereIn('id_kelas', RiwayatKelas::where('id_kuri', $idKuri)->select('id_kelas'));
            })
            ->get()
            ->sortBy(fn (Kelas $k) => [$k->tingkat?->urutan() ?? 99, $k->tingkat?->nama_tingkat, $k->nama_kelas])
            ->values()
            ->map(function (Kelas $k) use ($idKuri, $terbit) {
                $isi = $this->raporKelas->kelengkapan($k, $idKuri);

                return (object) [
                    'kelas' => $k,
                    'siswa' => $isi->count(),
                    'lengkap' => $isi->where('lengkap', true)->count(),
                    'terbit' => $terbit->get($k->id_kelas),
                ];
            });
    }

    /**
     * Tahun ajaran dan semester sesudah semester ini, atau null kalau tahun
     * ajarannya tidak berbentuk 2026/2027.
     *
     * @return array{tahun_ajaran: string, semester: string}|null
     */
    public function berikutnya(Kurikulum $kurikulum): ?array
    {
        if (! preg_match('/^(\d{4})\/(\d{4})$/', trim($kurikulum->tahun_ajaran), $tahun)) {
            return null;
        }

        return match ($kurikulum->semester) {
            'Ganjil' => ['tahun_ajaran' => trim($kurikulum->tahun_ajaran), 'semester' => 'Genap'],
            'Genap' => ['tahun_ajaran' => ($tahun[1] + 1).'/'.($tahun[2] + 1), 'semester' => 'Ganjil'],
            default => null,
        };
    }

    /**
     * Semester yang boleh menjadi tujuan tutup semester (belum punya nilai),
     * dengan semester berikutnya menurut kalender paling atas.
     *
     * @return Collection<int, Kurikulum>
     */
    public function tujuan(Kurikulum $asal): Collection
    {
        $berikut = $this->berikutnya($asal);

        return Kurikulum::orderBy('tahun_ajaran')->orderBy('semester')->get()
            ->reject(fn (Kurikulum $k) => $this->kunci->cekTujuan($asal->id_kuri, $k->id_kuri) !== null)
            ->sortBy(fn (Kurikulum $k) => $this->sama($k, $berikut) ? 0 : 1)
            ->values();
    }

    /**
     * Ada semester tujuan yang siap dipakai: semester berikutnya menurut
     * kalender. Kalau itu tidak bisa ditentukan atau sudah punya nilai, cukup
     * ada semester kosong lain yang bisa dipilih.
     */
    public function sudahDisiapkan(Kurikulum $asal): bool
    {
        $tujuan = $this->tujuan($asal);
        $berikut = $this->berikutnya($asal);
        if ($tujuan->contains(fn (Kurikulum $k) => $this->sama($k, $berikut))) {
            return true;
        }

        return $tujuan->isNotEmpty() && ($berikut === null || Kurikulum::where($berikut)->exists());
    }

    /**
     * Buat semester berikutnya kalau belum ada. Null kalau tidak bisa
     * ditentukan atau semester itu sudah punya nilai.
     */
    public function siapkan(Kurikulum $asal): ?Kurikulum
    {
        $berikut = $this->berikutnya($asal);
        if ($berikut === null) {
            return null;
        }
        $ada = Kurikulum::where($berikut)->first();
        if ($ada !== null) {
            return $this->kunci->cekTujuan($asal->id_kuri, $ada->id_kuri) === null ? $ada : null;
        }

        $kurikulum = new Kurikulum;
        $kurikulum->id_kuri = IdMaster::baru('kurikulum', 'id_kuri', 'KRK-', 6);
        $kurikulum->tahun_ajaran = $berikut['tahun_ajaran'];
        $kurikulum->semester = $berikut['semester'];
        $kurikulum->save();

        return $kurikulum;
    }

    /**
     * Semester Genap yang baru ditutup dan kenaikan kelasnya belum selesai,
     * dengan jumlah siswa per kelas yang belum dipindahkan. Null kalau tidak
     * ada yang menunggu.
     *
     * @return object{lalu: Kurikulum, sekarang: Kurikulum, kelas: Collection<int, object{kelas: Kelas, belum: int, pindahan: int}>}|null
     */
    public function kenaikanMenunggu(): ?object
    {
        $berjalan = $this->semesterBerjalan();
        $sekarang = $berjalan->first();
        if ($berjalan->count() !== 1 || $sekarang->semester !== 'Ganjil'
            || $this->ditandaiSelesai() === $sekarang->id_kuri
            || Nilai::where('id_kuri', $sekarang->id_kuri)->whereNotNull('nilai')->exists()) {
            return null;
        }

        $lalu = Kurikulum::where('semester', 'Genap')
            ->where('tahun_ajaran', '<', $sekarang->tahun_ajaran)
            ->whereIn('id_kuri', RiwayatKelas::whereNotNull('dikunci_at')->select('id_kuri'))
            ->orderByDesc('tahun_ajaran')->first();
        // Hanya semester yang tepat sebelum semester ini.
        if ($lalu === null || ! $this->sama($sekarang, $this->berikutnya($lalu))) {
            return null;
        }

        $kelasLalu = RiwayatKelas::where('id_kuri', $lalu->id_kuri)->pluck('id_kelas', 'id_siswa');
        $siswa = Siswa::aktif()->whereNotNull('id_kelas')->get(['id_siswa', 'id_kelas'])->groupBy('id_kelas');
        $kelas = Kelas::aktif()->with('tingkat')->where('id_kuri', $sekarang->id_kuri)->get()
            // Tingkat tertinggi dulu, urutan mengerjakannya.
            ->sortBy(fn (Kelas $k) => [-($k->tingkat?->urutan() ?? 0), $k->tingkat?->nama_tingkat, $k->nama_kelas])->values()
            ->map(function (Kelas $k) use ($siswa, $kelasLalu) {
                [$belum, $pindahan] = collect($siswa->get($k->id_kelas))
                    ->partition(fn (Siswa $s) => $kelasLalu->get($s->id_siswa) === $k->id_kelas);

                return (object) ['kelas' => $k, 'belum' => $belum->count(), 'pindahan' => $pindahan->count()];
            });

        return $kelas->sum('belum') === 0 ? null : (object) ['lalu' => $lalu, 'sekarang' => $sekarang, 'kelas' => $kelas];
    }

    /** Admin menandai kenaikan kelas selesai (sisa siswa memang tinggal kelas). */
    public function tandaiKenaikanSelesai(Sekolah $sekolah, Kurikulum $sekarang): void
    {
        $pengaturan = $sekolah->pengaturan ?? [];
        $pengaturan['kenaikan_selesai'] = $sekarang->id_kuri;
        $sekolah->forceFill(['pengaturan' => $pengaturan])->save();
    }

    private function ditandaiSelesai(): ?string
    {
        return SekolahAktif::get()?->pengaturan['kenaikan_selesai'] ?? null;
    }

    /** @param  array{tahun_ajaran: string, semester: string}|null  $berikut */
    private function sama(Kurikulum $kurikulum, ?array $berikut): bool
    {
        return $berikut !== null
            && trim($kurikulum->tahun_ajaran) === $berikut['tahun_ajaran']
            && $kurikulum->semester === $berikut['semester'];
    }
}
