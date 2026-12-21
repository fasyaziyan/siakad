<?php

namespace App\Services;

use App\Support\WaktuSekolah;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Presensi;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\SekolahAktif;
use App\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Presensi harian satu kelas: siapa yang boleh mengisi, isi satu hari, dan
 * rekap sakit, izin dan alpa satu semester ke rapot.
 *
 * - Yang boleh mengisi: admin (semua kelas), wali kelas (kelasnya), dan guru
 *   piket yang dipilih admin (semua kelas).
 * - Tanggal tidak boleh di masa depan, dan tidak sebelum semester kelas itu
 *   dimulai (riwayat kelas tercatat), supaya presensi tidak masuk ke semester
 *   yang salah.
 * - Siswa yang rapotnya sudah dikunci dilewati.
 * - Setelah disimpan, jumlah sakit, izin dan alpa siswa di semester itu
 *   ditulis ke rapot. Rapor, leger, cek kelengkapan dan dashboard tetap
 *   membaca rapot seperti dulu.
 */
class PresensiHarian
{
    public function __construct(private readonly KunciRapot $kunci = new KunciRapot())
    {
    }

    /** Guru piket sekolah itu (id_guru), dari sekolah.pengaturan['presensi']['piket']. */
    public function piket(?Sekolah $sekolah = null): Collection
    {
        $sekolah ??= SekolahAktif::get();

        return collect($sekolah?->pengaturan['presensi']['piket'] ?? [])->map(fn ($id) => (string) $id)->values();
    }

    /** @param  iterable<string>  $idGuru */
    public function simpanPiket(Sekolah $sekolah, iterable $idGuru): void
    {
        $pengaturan = $sekolah->pengaturan ?? [];
        $pengaturan['presensi']['piket'] = collect($idGuru)->map(fn ($id) => (string) $id)->unique()->values()->all();
        $sekolah->forceFill(['pengaturan' => $pengaturan])->save();
    }

    public function guruPiket(Guru $guru): bool
    {
        return $guru->aktif && $this->piket()->contains((string) $guru->getKey());
    }

    /** Akun ini boleh mengisi presensi kelas ini. */
    public function bolehIsi(?Authenticatable $akun, Kelas $kelas): bool
    {
        if ($akun instanceof User) {
            return true;
        }
        if ($akun instanceof Guru) {
            return $akun->can('wali', $kelas) || $this->guruPiket($akun);
        }

        return false;
    }

    /** Guru ini wali kelas aktif atau guru piket (untuk menu). */
    public function guruBisaMengisi(Guru $guru): bool
    {
        return $this->guruPiket($guru) || Kelas::aktif()->where('id_wali', $guru->getKey())->exists();
    }

    /** Kelas aktif yang boleh diisi akun ini, urut tingkat dan nama. */
    public function kelasUntuk(?Authenticatable $akun): Collection
    {
        $query = Kelas::aktif()->with('tingkat', 'guru')->whereNotNull('id_kuri');
        if ($akun instanceof Guru && ! $this->guruPiket($akun)) {
            $query->where('id_wali', $akun->getKey());
        } elseif (! $akun instanceof User && ! $akun instanceof Guru) {
            return collect();
        }

        return $query->get()->sortBy(fn (Kelas $k) => [$k->tingkat?->nama_tingkat, $k->nama_kelas])->values();
    }

    /**
     * Hari pertama yang boleh diisi untuk kelas ini: tanggal semester kelas
     * itu mulai tercatat di riwayat kelas. Null kalau belum ada riwayat.
     */
    public function awalSemester(Kelas $kelas): ?CarbonImmutable
    {
        $awal = RiwayatKelas::where('id_kelas', $kelas->id_kelas)->where('id_kuri', $kelas->id_kuri)->min('created_at');

        return $awal === null ? null : CarbonImmutable::parse($awal)->startOfDay();
    }

    /**
     * Pesan kalau tanggal ini tidak boleh diisi untuk kelas ini, null kalau
     * boleh.
     */
    public function cekTanggal(Kelas $kelas, CarbonInterface $tanggal): ?string
    {
        if ($tanggal->startOfDay()->greaterThan(WaktuSekolah::hariIni())) {
            return 'Presensi belum bisa diisi untuk tanggal yang belum lewat.';
        }
        $awal = $this->awalSemester($kelas);
        if ($awal !== null && $tanggal->startOfDay()->lessThan($awal)) {
            return 'Tanggal ini sebelum semester kelas ini dimulai ('.$awal->format('d-m-Y').').';
        }

        return null;
    }

    /**
     * Siswa aktif kelas ini dengan presensinya di tanggal itu (null kalau
     * belum diisi) dan apakah rapotnya terkunci.
     *
     * @return Collection<int, object{siswa: Siswa, presensi: ?Presensi, terkunci: bool, semesterLain: bool}>
     */
    public function daftar(Kelas $kelas, CarbonInterface $tanggal): Collection
    {
        $siswa = Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->orderBy('nama')->get();
        $presensi = Presensi::whereIn('id_siswa', $siswa->modelKeys())
            ->whereDate('tanggal', $tanggal->toDateString())
            ->get()->keyBy(fn (Presensi $p) => (string) $p->id_siswa);
        $terkunci = $this->kunci->siswaTerkunci($kelas->id_kuri, $siswa->modelKeys())->map(fn ($id) => (string) $id)->flip();

        return $siswa->map(function (Siswa $s) use ($presensi, $terkunci, $kelas) {
            $p = $presensi->get((string) $s->id_siswa);

            return (object) [
                'siswa' => $s,
                'presensi' => $p,
                'terkunci' => $terkunci->has((string) $s->id_siswa),
                // Sudah tercatat di semester lain (misalnya sebelum tutup semester).
                'semesterLain' => $p !== null && (string) $p->id_kuri !== (string) $kelas->id_kuri,
            ];
        });
    }

    /**
     * Simpan presensi satu kelas di satu tanggal.
     *
     * @param  array<string, string>  $status  id_siswa => H, S, I atau A
     * @param  array<string, ?string>  $keterangan  id_siswa => keterangan
     * @return array{disimpan: int, dilewati: int}
     */
    public function simpan(Kelas $kelas, CarbonInterface $tanggal, array $status, array $keterangan, ?string $oleh): array
    {
        if ($pesan = $this->cekTanggal($kelas, $tanggal)) {
            throw ValidationException::withMessages(['tanggal' => $pesan]);
        }

        $disimpan = 0;
        $dilewati = 0;
        $diubah = [];

        DB::transaction(function () use ($kelas, $tanggal, $status, $keterangan, $oleh, &$disimpan, &$dilewati, &$diubah) {
            foreach ($this->daftar($kelas, $tanggal) as $baris) {
                $id = (string) $baris->siswa->id_siswa;
                if (! array_key_exists($id, $status)) {
                    continue;
                }
                if ($baris->terkunci || $baris->semesterLain) {
                    $dilewati++;

                    continue;
                }

                $isi = [
                    'status' => $status[$id],
                    'keterangan' => ($k = trim((string) ($keterangan[$id] ?? ''))) === '' ? null : $k,
                ];
                if ($baris->presensi === null) {
                    Presensi::create($isi + [
                        'id_siswa' => $id,
                        'id_kelas' => $kelas->id_kelas,
                        'id_kuri' => $kelas->id_kuri,
                        'tanggal' => $tanggal->toDateString(),
                        'oleh' => $oleh,
                    ]);
                } else {
                    $baris->presensi->fill($isi);
                    if ($baris->presensi->isDirty()) {
                        $baris->presensi->oleh = $oleh;
                        $baris->presensi->save();
                    }
                }
                $diubah[] = $id;
                $disimpan++;
            }

            $this->rekapKeRapot($kelas, $diubah);
        });

        // Orang tua siswa yang alpa diberi tahu (modul notifikasi).
        app(NotifikasiOrtu::class)->presensiDisimpan($kelas, $tanggal, array_intersect_key($status, array_flip($diubah)));

        return ['disimpan' => $disimpan, 'dilewati' => $dilewati];
    }

    /**
     * Hapus presensi satu kelas di satu tanggal, misalnya hari libur yang
     * terisi. Siswa dengan rapot terkunci tidak ikut dihapus.
     */
    public function hapus(Kelas $kelas, CarbonInterface $tanggal): int
    {
        return DB::transaction(function () use ($kelas, $tanggal) {
            $baris = $this->daftar($kelas, $tanggal)
                ->filter(fn ($b) => $b->presensi !== null && ! $b->terkunci && ! $b->semesterLain);
            Presensi::whereKey($baris->map(fn ($b) => $b->presensi->getKey())->all())->delete();
            $idSiswa = $baris->map(fn ($b) => (string) $b->siswa->id_siswa)->all();
            $this->rekapKeRapot($kelas, $idSiswa);
            app(NotifikasiOrtu::class)->presensiDihapus($kelas, $tanggal, $idSiswa);

            return $baris->count();
        });
    }

    /**
     * Tulis jumlah sakit, izin dan alpa semester kelas ini ke rapot siswa.
     *
     * @param  array<int, string>  $idSiswa
     */
    public function rekapKeRapot(Kelas $kelas, array $idSiswa): void
    {
        if ($idSiswa === [] || $kelas->id_kuri === null) {
            return;
        }

        $jumlah = $this->jumlah($kelas->id_kuri, $idSiswa);
        foreach ($idSiswa as $id) {
            Rapot::updateOrCreate(
                ['id_siswa' => $id, 'id_kelas' => $kelas->id_kelas, 'id_kuri' => $kelas->id_kuri],
                $jumlah[$id] ?? ['sakit' => 0, 'izin' => 0, 'alpa' => 0],
            );
        }
    }

    /**
     * Jumlah sakit, izin, alpa dan hadir per siswa di satu semester.
     *
     * @param  iterable<string>  $idSiswa
     * @return array<string, array{sakit: int, izin: int, alpa: int, hadir: int}>
     */
    public function jumlah(string $idKuri, iterable $idSiswa): array
    {
        $hasil = [];
        foreach (collect($idSiswa)->map(fn ($id) => (string) $id) as $id) {
            $hasil[$id] = ['sakit' => 0, 'izin' => 0, 'alpa' => 0, 'hadir' => 0];
        }
        if ($hasil === []) {
            return [];
        }

        $kolom = Presensi::KOLOM_RAPOT + [Presensi::HADIR => 'hadir'];
        Presensi::where('id_kuri', $idKuri)->whereIn('id_siswa', array_keys($hasil))
            ->groupBy('id_siswa', 'status')
            ->toBase()
            ->get(['id_siswa', 'status', DB::raw('COUNT(*) as jumlah')])
            ->each(function ($b) use (&$hasil, $kolom) {
                $id = (string) $b->id_siswa;
                if (isset($hasil[$id], $kolom[$b->status])) {
                    $hasil[$id][$kolom[$b->status]] = (int) $b->jumlah;
                }
            });

        return $hasil;
    }

    /**
     * Rekap satu bulan: tanggal yang sudah diisi dan status tiap siswa per
     * tanggal, dengan jumlah per status di bulan itu.
     *
     * @return array{tanggal: Collection<int, CarbonImmutable>, baris: Collection<int, object>}
     */
    public function rekapBulan(Kelas $kelas, CarbonInterface $bulan): array
    {
        $awal = CarbonImmutable::parse($bulan)->startOfMonth();
        $akhir = $awal->endOfMonth();
        $siswa = Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->orderBy('nama')->get();

        $presensi = Presensi::whereIn('id_siswa', $siswa->modelKeys())
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal')
            ->get();

        $tanggal = $presensi->map(fn (Presensi $p) => CarbonImmutable::parse($p->tanggal)->startOfDay())
            ->unique(fn ($t) => $t->toDateString())->sort()->values();
        $perSiswa = $presensi->groupBy(fn (Presensi $p) => (string) $p->id_siswa);

        $baris = $siswa->map(function (Siswa $s) use ($perSiswa) {
            $milik = $perSiswa->get((string) $s->id_siswa, collect());

            return (object) [
                'siswa' => $s,
                'status' => $milik->mapWithKeys(fn (Presensi $p) => [$p->tanggal->toDateString() => $p])->all(),
                'jumlah' => collect(Presensi::STATUS)->map(fn ($nama, $kode) => $milik->where('status', $kode)->count())->all(),
            ];
        });

        return ['tanggal' => $tanggal, 'baris' => $baris];
    }

    /**
     * Ringkasan hari ini untuk kelas-kelas ini: kelas yang sudah diisi dan
     * jumlah tidak hadir.
     *
     * @param  Collection<int, Kelas>  $kelas
     * @return array<string, array{terisi: int, siswa: int, tidak_hadir: int}>
     */
    public function ringkasanHari(Collection $kelas, CarbonInterface $tanggal): array
    {
        $hasil = [];
        if ($kelas->isEmpty()) {
            return $hasil;
        }

        $siswa = Siswa::aktif()->whereIn('id_kelas', $kelas->modelKeys())->toBase()
            ->groupBy('id_kelas')->get(['id_kelas', DB::raw('COUNT(*) as jumlah')])
            ->mapWithKeys(fn ($b) => [(string) $b->id_kelas => (int) $b->jumlah]);
        $isi = Presensi::whereIn('id_kelas', $kelas->modelKeys())->whereDate('tanggal', $tanggal->toDateString())
            ->toBase()->groupBy('id_kelas')
            ->get(['id_kelas', DB::raw('COUNT(*) as terisi'), DB::raw("SUM(CASE WHEN status <> 'H' THEN 1 ELSE 0 END) as tidak_hadir")])
            ->keyBy(fn ($b) => (string) $b->id_kelas);

        foreach ($kelas as $k) {
            $id = (string) $k->id_kelas;
            $hasil[$id] = [
                'terisi' => (int) ($isi[$id]->terisi ?? 0),
                'siswa' => $siswa[$id] ?? 0,
                'tidak_hadir' => (int) ($isi[$id]->tidak_hadir ?? 0),
            ];
        }

        return $hasil;
    }
}
