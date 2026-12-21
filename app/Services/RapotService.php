<?php

namespace App\Services;

use App\Models\AnggotaEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\NilaiKokurikuler;
use App\Models\PenerbitanRapor;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Scopes\SekolahScope;
use App\Models\Siswa;
use App\Support\NamaFilePdf;
use App\Support\ModulSekolah;
use App\Support\PengaturanRapor;
use App\Support\Penilaian;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Satu-satunya tempat logika rapot: baris nilai per mapel, total, rata-rata,
 * kriteria per mapel, predikat, dan cetak PDF. Dipakai oleh halaman rapot admin, wali kelas dan siswa.
 */
class RapotService
{
    public function __construct(private readonly KunciRapot $kunci = new KunciRapot())
    {
    }

    /**
     * Kurikulum kelas siswa sekarang. Null untuk siswa lulus atau keluar:
     * mereka tidak punya semester berjalan.
     */
    public function kurikulumSekarang(Siswa $siswa): ?string
    {
        if (! $siswa->isAktif()) {
            return null;
        }

        return Kelas::where('id_kelas', $siswa->id_kelas)->value('id_kuri');
    }

    /**
     * Semester terakhir siswa (urutan daftarSemester), null kalau tidak ada.
     */
    public function semesterTerakhir(Siswa $siswa): ?string
    {
        return $this->daftarSemester($siswa)->last()?->id_kuri;
    }

    /**
     * Kelas siswa di satu semester (kurikulum), dari riwayat_kelas.
     *
     * Kalau belum tercatat: semester sekarang dicatat dari kelas siswa
     * sekarang; semester lalu ditebak dari kelas di baris nilai dan rapotnya
     * tanpa menulis apa pun (untuk data sebelum `siakad:riwayat --jalankan`).
     * Null kalau siswa tidak punya jejak di semester itu.
     */
    public function riwayat(Siswa $siswa, ?string $idKuri): ?RiwayatKelas
    {
        if ($idKuri === null) {
            return null;
        }

        $riwayat = RiwayatKelas::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $idKuri)->first();
        if ($riwayat !== null) {
            return $riwayat;
        }

        if ($idKuri === $this->kurikulumSekarang($siswa)) {
            return RiwayatKelas::catatSekarang($siswa);
        }

        $idKelas = $this->tebakKelas($siswa->id_siswa, $idKuri);

        return $idKelas === null ? null : new RiwayatKelas([
            'id_siswa' => $siswa->id_siswa, 'id_kuri' => $idKuri, 'id_kelas' => $idKelas, 'status' => RiwayatKelas::SELESAI,
        ]);
    }

    /**
     * Semua semester siswa (yang tercatat di riwayat, yang punya nilai, dan
     * semester sekarang), urut tahun ajaran lalu semester.
     *
     * @return Collection<int, RiwayatKelas>
     */
    public function daftarSemester(Siswa $siswa): Collection
    {
        $tercatat = RiwayatKelas::with('kelas.tingkat', 'kelas.guru', 'kurikulum')
            ->where('id_siswa', $siswa->id_siswa)
            ->get()
            ->keyBy('id_kuri');

        $lainnya = Nilai::where('id_siswa', $siswa->id_siswa)->distinct()->pluck('id_kuri')
            ->push($this->kurikulumSekarang($siswa))
            ->filter()
            ->unique()
            ->reject(fn ($idKuri) => $tercatat->has($idKuri));

        foreach ($lainnya as $idKuri) {
            $idKelas = $idKuri === $this->kurikulumSekarang($siswa) ? $siswa->id_kelas : $this->tebakKelas($siswa->id_siswa, $idKuri);
            if ($idKelas !== null) {
                $tercatat[$idKuri] = new RiwayatKelas(['id_siswa' => $siswa->id_siswa, 'id_kuri' => $idKuri, 'id_kelas' => $idKelas]);
            }
        }

        $urutSemester = fn (?string $semester) => match (strtolower((string) $semester)) {
            'ganjil' => 1,
            'genap' => 2,
            default => 3,
        };

        return $tercatat->values()->sort(function (RiwayatKelas $a, RiwayatKelas $b) use ($urutSemester) {
            return [$a->tahunAjaran(), $urutSemester($a->namaSemester()), $a->id_kuri]
                <=> [$b->tahunAjaran(), $urutSemester($b->namaSemester()), $b->id_kuri];
        })->values();
    }

    /**
     * Semester yang rapor kelasnya sudah diterbitkan sekolah, urut seperti
     * daftarSemester. Inilah yang boleh dilihat siswa dan orang tua.
     *
     * @return Collection<int, RiwayatKelas>
     */
    public function semesterTerbit(Siswa $siswa): Collection
    {
        $terbit = PenerbitanRapor::query()->get(['id_kelas', 'id_kuri'])
            ->map(fn ($p) => $p->id_kelas.'|'.$p->id_kuri)->flip();

        return $this->daftarSemester($siswa)
            ->filter(fn (RiwayatKelas $r) => $terbit->has($r->id_kelas.'|'.$r->id_kuri))
            ->values();
    }

    /**
     * Rapot siswa di semester yang sedang berjalan.
     */
    public function kelasSekarang(Siswa $siswa): RapotData
    {
        $idKuri = $this->kurikulumSekarang($siswa);
        $riwayat = $this->riwayat($siswa, $idKuri);

        return $this->untuk($siswa, $riwayat, $idKuri, true);
    }

    /**
     * Rapot siswa di semester tertentu, dengan kelas siswa di semester itu.
     * Tanpa semester: semester sekarang. 404 kalau siswa tidak punya jejak di
     * semester itu.
     */
    public function semester(Siswa $siswa, ?string $idKuri): RapotData
    {
        if (! $siswa->isAktif()) {
            // Lulus atau keluar: semua semester sudah lewat. Tanpa pilihan,
            // yang dibuka semester terakhirnya.
            $idKuri ??= $this->semesterTerakhir($siswa);
            if ($idKuri === null) {
                return $this->untuk($siswa, null, null, false);
            }
            $riwayat = $this->riwayat($siswa, $idKuri);
            abort_if($riwayat === null, 404);

            return $this->untuk($siswa, $riwayat, $idKuri, false);
        }

        $sekarang = $this->kurikulumSekarang($siswa);
        if ($idKuri === null || $idKuri === $sekarang) {
            return $this->kelasSekarang($siswa);
        }

        $riwayat = $this->riwayat($siswa, $idKuri);
        abort_if($riwayat === null, 404);

        return $this->untuk($siswa, $riwayat, $idKuri, false);
    }

    /**
     * Sama dengan semester(); nama lama.
     */
    public function kurikulum(Siswa $siswa, string $idKuri): RapotData
    {
        return $this->semester($siswa, $idKuri);
    }

    /**
     * Pastikan baris detnilai (satu per mapel kelas) dan baris rapot siswa
     * ada untuk kurikulum sekarang, supaya halaman rapot menampilkan semua
     * mapel walaupun nilainya belum diisi. Tidak mengubah nilai yang sudah ada.
     */
    public function siapkanBaris(Siswa $siswa): void
    {
        if (! $siswa->isAktif()) {
            // Siswa lulus atau keluar tidak punya semester berjalan.
            return;
        }
        $idKuri = $this->kurikulumSekarang($siswa);
        if ($this->kunci->terkunci($siswa->id_siswa, $idKuri)) {
            // Rapot yang dikunci tidak boleh bertambah baris.
            return;
        }

        Nilai::siapkanBaris(
            [$siswa->id_siswa],
            // Mapel nonaktif tidak ditambahkan; nilainya yang sudah ada tetap tampil.
            Mapel::aktif()->where('id_kelas', $siswa->id_kelas)->pluck('id_mapel'),
            $idKuri,
            $siswa->id_kelas,
        );

        $this->siapkanBarisRapot($siswa, $idKuri);
    }

    /**
     * Pastikan baris rapot (catatan dan absensi) ada untuk kurikulum ini.
     */
    public function siapkanBarisRapot(Siswa $siswa, ?string $idKuri): void
    {
        Rapot::firstOrCreate(['id_siswa' => $siswa->id_siswa, 'id_kelas' => $siswa->id_kelas, 'id_kuri' => $idKuri]);
    }

    /**
     * Simpan catatan wali dan absensi di rapot kurikulum sekarang.
     */
    public function simpanCatatan(Siswa $siswa, array $catatan): void
    {
        abort_unless($siswa->isAktif(), 422, 'Siswa ini sudah lulus atau keluar.');
        $idKuri = $this->kurikulumSekarang($siswa);
        abort_if($this->kunci->terkunci($siswa->id_siswa, $idKuri), 422, 'Rapot semester ini sudah dikunci.');

        Rapot::updateOrCreate(
            ['id_siswa' => $siswa->id_siswa, 'id_kelas' => $siswa->id_kelas, 'id_kuri' => $idKuri],
            $this->saringPresensi(PengaturanRapor::untuk()->saringCatatan($catatan)),
        );
    }

    /**
     * Sekolah dengan presensi harian: angka sakit, izin dan alpa semester
     * berjalan dihitung dari presensi (App\Services\PresensiHarian), jadi
     * isian dari form catatan wali tidak dipakai.
     */
    private function saringPresensi(array $catatan): array
    {
        if (ModulSekolah::nyala('presensi')) {
            unset($catatan['sakit'], $catatan['izin'], $catatan['alpa']);
        }

        return $catatan;
    }

    /**
     * Koreksi nilai dan catatan rapot semester lalu oleh admin. Hanya untuk
     * rapot yang kuncinya sudah dibuka admin.
     *
     * @param  array<int|string, mixed>  $nilai  id baris detnilai => nilai
     * @param  array<string, mixed>  $catatan
     */
    public function koreksi(Siswa $siswa, RapotData $rapot, array $nilai, array $catatan): void
    {
        abort_unless($rapot->bolehDikoreksi(), 422, 'Buka kunci rapot ini dulu sebelum mengoreksi.');

        $idKelas = $rapot->riwayat?->id_kelas;
        $catatan = PengaturanRapor::untuk()->saringCatatan($catatan);
        $barisSah = $rapot->nilai->pluck('id_detnilai')->map(fn ($id) => (string) $id)->flip();

        DB::transaction(function () use ($siswa, $rapot, $nilai, $catatan, $idKelas, $barisSah) {
            foreach ($nilai as $id => $angka) {
                abort_unless($barisSah->has((string) $id), 422, 'Baris nilai bukan milik rapot ini.');
                Nilai::whereKey($id)->update(['nilai' => $angka === '' ? null : $angka]);
            }

            Rapot::updateOrCreate(
                ['id_siswa' => $siswa->id_siswa, 'id_kelas' => $idKelas, 'id_kuri' => $rapot->idKuri],
                $catatan,
            );
        });
    }

    /**
     * Aturan penilaian sekolah aktif (kriteria bawaan dan predikat).
     */
    public function penilaian(): Penilaian
    {
        return Penilaian::untuk();
    }

    /**
     * Stream PDF rapot. Judul file memakai kelas dan semester rapot itu.
     */
    public function cetak(Siswa $siswa, RapotData $rapot): Response
    {
        $label = $rapot->label;
        $judul = $label['tingkat'].'-'.$label['kelas'].'_'.$siswa->nama.'_'.$label['semester'];

        $data = $rapot->toView();
        $pdf = Pdf::loadView('rapot.cetak', $data + ['siswa' => $siswa, 'no' => 1])
            ->setPaper($data['rapor']->ukuranPdf());

        return $pdf->stream(NamaFilePdf::aman($judul.'.pdf'));
    }

    private function untuk(Siswa $siswa, ?RiwayatKelas $riwayat, ?string $idKuri, bool $sekarang): RapotData
    {
        $idKelas = $riwayat?->id_kelas ?? $siswa->id_kelas;
        $terkunci = $riwayat?->terkunci() ?? false;

        // Nilai dibaca dari baris detnilai siswa di kelas dan semester itu, jadi
        // tetap terbaca setelah siswa pindah kelas. Baris rapot (catatan wali)
        // ikut digabung kalau ada, seperti dulu.
        //
        // Rapot yang dikunci memakai nama mapel yang disalin saat dikunci, dan
        // tetap menampilkan nilai yang mapelnya sudah dihapus.
        $nilai = ($terkunci
            // Tanpa saringan sekolah di mapel: mapel yang sudah dihapus jadi NULL
            // di right join. Barisnya tetap milik siswa ini (saringan id_siswa di bawah).
            ? Mapel::withoutGlobalScope(SekolahScope::class)->rightJoin('detnilai', 'mapel.id_mapel', '=', 'detnilai.id_mapel')
                ->where(fn ($q) => $q->whereNotNull('mapel.id_mapel')->orWhereNotNull('detnilai.snapshot_nama_mapel'))
            : Mapel::join('detnilai', 'mapel.id_mapel', '=', 'detnilai.id_mapel'))
            ->leftJoin('rapot', function ($join) use ($idKelas, $idKuri) {
                $join->on('rapot.id_siswa', '=', 'detnilai.id_siswa')
                    ->where('rapot.id_kuri', '=', $idKuri)
                    ->where('rapot.id_kelas', '=', $idKelas);
            })
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'mapel.id_mata_pelajaran')
            ->where('detnilai.id_kelas', '=', $idKelas)
            ->where('detnilai.id_siswa', '=', $siswa->id_siswa)
            ->where('detnilai.id_kuri', '=', $idKuri)
            // Sama dengan select * (kolom rapot menimpa kolom bernama sama), plus
            // nama mapel dari salinan kalau ada dan id baris detnilai.
            ->select('mapel.*', 'detnilai.*', 'rapot.*')
            ->selectRaw('COALESCE(detnilai.snapshot_nama_mapel, mapel.nama_mapel) AS nama_mapel')
            ->selectRaw('detnilai.id AS id_detnilai')
            ->selectRaw('mata_pelajaran.kode AS kode_mapel')
            ->selectRaw('mata_pelajaran.kriteria AS kriteria_mapel')
            ->selectRaw('mata_pelajaran.kelompok AS kelompok_mapel')
            ->selectRaw('rapot.kkm AS kriteria_rapot')
            // Urutan rapor dari katalog mata pelajaran; mapel tanpa katalog di belakang.
            ->orderByRaw('CASE WHEN mata_pelajaran.urutan IS NULL THEN 1 ELSE 0 END')
            ->orderBy('mata_pelajaran.urutan')
            ->orderByRaw('COALESCE(detnilai.snapshot_nama_mapel, mapel.nama_mapel)')
            ->orderBy('detnilai.id')
            ->get();

        // Kriteria tiap mapel: yang disalin saat dikunci (rapot lama: satu KKM
        // di rapot.kkm), atau kriteria mata pelajaran / bawaan sekolah sekarang.
        $penilaian = $this->penilaian();
        foreach ($nilai as $baris) {
            $baris->kriteria = $terkunci && ($baris->snapshot_kriteria ?? $baris->kriteria_rapot) !== null
                ? (int) ($baris->snapshot_kriteria ?? $baris->kriteria_rapot)
                : $penilaian->kriteriaMapel($baris->kriteria_mapel);
            $baris->predikat = $penilaian->predikat($baris->nilai);
        }

        // Deskripsi capaian: yang ditulis guru (atau disalin saat dikunci), atau
        // dibuat otomatis dari tujuan pembelajaran tertinggi dan terendah.
        $tanpaDeskripsi = $nilai->filter(fn ($b) => $b->deskripsi === null && $b->id_mapel !== null)
            ->mapWithKeys(fn ($b) => [(string) $b->id_mapel => $b->kriteria])->all();
        $otomatis = $tanpaDeskripsi === [] ? [] : app(RincianNilai::class)->deskripsiSiswa($siswa->id_siswa, $idKuri, $tanpaDeskripsi, $penilaian);
        foreach ($nilai as $baris) {
            $baris->deskripsi_capaian = $baris->deskripsi ?? ($otomatis[(string) $baris->id_mapel] ?? null);
        }

        $total = $nilai->sum('nilai');
        $rataRata = $nilai->isEmpty() ? 0 : $total / $nilai->count();

        $catatan = Rapot::where('id_siswa', $siswa->id_siswa)
            ->where('id_kelas', $idKelas)
            ->where('id_kuri', $idKuri)
            ->first();

        return new RapotData($nilai, $total, $rataRata, $penilaian, $catatan, $this->label($siswa, $riwayat), $idKuri, $sekarang, $riwayat,
            $this->ekskul($siswa, $idKuri), $this->kokurikuler($siswa, $idKuri), PengaturanRapor::untuk(),
            PenerbitanRapor::untuk($idKelas, $idKuri));
    }

    /**
     * Ekstrakurikuler siswa di semester itu: nama (yang disalin saat dikunci,
     * atau nama kegiatan sekarang), predikat dan keterangan.
     *
     * @return Collection<int, object{nama: string, predikat: ?string, keterangan: ?string}>
     */
    private function ekskul(Siswa $siswa, ?string $idKuri): Collection
    {
        if ($idKuri === null) {
            return collect();
        }

        return AnggotaEkskul::query()
            ->join('ekstrakurikuler', 'ekstrakurikuler.id', '=', 'anggota_ekskul.id_ekskul')
            ->where('anggota_ekskul.id_siswa', $siswa->id_siswa)
            ->where('anggota_ekskul.id_kuri', $idKuri)
            ->orderByDesc('ekstrakurikuler.wajib')->orderBy('ekstrakurikuler.nama')
            ->toBase()
            ->get(['anggota_ekskul.snapshot_nama', 'ekstrakurikuler.nama', 'anggota_ekskul.predikat', 'anggota_ekskul.keterangan'])
            ->map(fn ($baris) => (object) [
                'nama' => $baris->snapshot_nama ?? $baris->nama,
                'predikat' => Ekstrakurikuler::PREDIKAT[$baris->predikat] ?? null,
                'keterangan' => $baris->keterangan,
            ]);
    }

    /**
     * Kokurikuler siswa di semester itu: nama kegiatan (yang disalin saat
     * dikunci, atau nama sekarang) dan deskripsi (tulisan koordinator atau
     * otomatis dari capaian dimensi kegiatan).
     *
     * @return Collection<int, object{nama: string, deskripsi: ?string}>
     */
    private function kokurikuler(Siswa $siswa, ?string $idKuri): Collection
    {
        if ($idKuri === null) {
            return collect();
        }

        return NilaiKokurikuler::with('kegiatan')
            ->where('id_siswa', $siswa->id_siswa)
            ->where('id_kuri', $idKuri)
            ->orderBy('id')
            ->get()
            ->map(fn (NilaiKokurikuler $nilai) => (object) [
                'nama' => $nilai->snapshot_nama ?? $nilai->kegiatan?->nama,
                'deskripsi' => $nilai->deskripsi ?? Kokurikuler::deskripsiOtomatis(
                    array_intersect_key($nilai->capaian ?? [], array_flip($nilai->kegiatan?->dimensi ?? [])),
                ),
            ]);
    }

    /**
     * Label header rapot: dari riwayat (beku untuk semester lalu), atau dari
     * kelas siswa sekarang kalau semester belum tercatat.
     *
     * @return array{tingkat: ?string, kelas: ?string, semester: ?string, tahun_ajaran: ?string, wali: ?string}
     */
    private function label(Siswa $siswa, ?RiwayatKelas $riwayat): array
    {
        if ($riwayat !== null) {
            return [
                'tingkat' => $riwayat->namaTingkat(),
                'kelas' => $riwayat->namaKelas(),
                'semester' => $riwayat->namaSemester(),
                'tahun_ajaran' => $riwayat->tahunAjaran(),
                'wali' => $riwayat->namaWali(),
            ];
        }

        $kelas = $siswa->kelas;

        return [
            'tingkat' => $kelas?->tingkat?->nama_tingkat,
            'kelas' => $kelas?->nama_kelas,
            'semester' => $kelas?->kurikulum?->semester,
            'tahun_ajaran' => $kelas?->kurikulum?->tahun_ajaran,
            'wali' => $kelas?->guru?->nama_guru,
        ];
    }

    /**
     * Kelas siswa di semester lalu yang belum tercatat di riwayat: kelas yang
     * paling banyak nilainya terisi, lalu yang paling banyak baris nilainya,
     * lalu kelas di baris rapot yang ada isinya.
     */
    private function tebakKelas(string $idSiswa, string $idKuri): ?string
    {
        $dariNilai = Nilai::where('id_siswa', $idSiswa)->where('id_kuri', $idKuri)
            ->whereNotNull('id_kelas')
            ->selectRaw('id_kelas, SUM(CASE WHEN nilai IS NULL THEN 0 ELSE 1 END) AS terisi, COUNT(*) AS baris')
            ->groupBy('id_kelas')
            ->orderByDesc('terisi')->orderByDesc('baris')->orderBy('id_kelas')
            ->toBase()
            ->first();
        if ($dariNilai !== null) {
            return $dariNilai->id_kelas;
        }

        return Rapot::where('id_siswa', $idSiswa)->where('id_kuri', $idKuri)
            ->where(function ($query) {
                $query->whereNotNull('keterangan')->where('keterangan', '!=', '')
                    ->orWhereNotNull('sakit')->orWhereNotNull('izin')->orWhereNotNull('alpa');
            })
            ->orderBy('id')
            ->value('id_kelas');
    }
}
