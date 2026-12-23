<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Kurikulum;
use App\Models\Mapel;
use App\Models\NilaiKokurikuler;
use App\Models\Nilai;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Support\NamaFilePdf;
use App\Support\PengaturanRapor;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use App\Support\BarisExcel;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rapor satu kelas di satu semester: daftar siswanya, kelengkapan isian
 * rapor tiap siswa, cetak semua rapor dalam satu PDF, dan leger nilai.
 */
class RaporKelas
{
    public function __construct(private readonly RapotService $rapot)
    {
    }

    /**
     * Siswa kelas itu di semester itu: dari riwayat kelas, ditambah siswa
     * aktif di kelas kalau semester itu semester kelas sekarang. Urut nama.
     *
     * @return Collection<int, Siswa>
     */
    public function siswa(Kelas $kelas, string $idKuri): Collection
    {
        $id = RiwayatKelas::where('id_kelas', $kelas->id_kelas)->where('id_kuri', $idKuri)->pluck('id_siswa');
        if ($kelas->id_kuri === $idKuri) {
            $id = $id->merge(Siswa::aktif()->where('id_kelas', $kelas->id_kelas)->pluck('id_siswa'));
        }

        return Siswa::whereIn('id_siswa', $id->unique()->values())->orderBy('nama')->get();
    }

    /**
     * Kelengkapan rapor tiap siswa: jumlah nilai akhir yang terisi dari
     * jumlah mata pelajarannya, lalu ketidakhadiran, catatan wali dan
     * kokurikuler kalau komponennya dipakai sekolah.
     *
     * @return Collection<int, object{siswa: Siswa, terisi: int, mapel: int, kurang: list<string>, lengkap: bool}>
     */
    public function kelengkapan(Kelas $kelas, string $idKuri, ?Collection $siswa = null): Collection
    {
        $siswa ??= $this->siswa($kelas, $idKuri);
        $idSiswa = $siswa->pluck('id_siswa')->all();
        $rapor = PengaturanRapor::untuk();

        $nilai = Nilai::where('id_kelas', $kelas->id_kelas)->where('id_kuri', $idKuri)->whereIn('id_siswa', $idSiswa)
            ->selectRaw('id_siswa, COUNT(*) AS baris, SUM(CASE WHEN nilai IS NULL THEN 0 ELSE 1 END) AS terisi')
            ->groupBy('id_siswa')->toBase()->get()->keyBy('id_siswa');
        // Semester sekarang: mapel aktif kelas, walaupun baris nilainya belum dibuat.
        $jumlahMapel = $kelas->id_kuri === $idKuri ? Mapel::aktif()->where('id_kelas', $kelas->id_kelas)->count() : 0;

        $catatan = Rapot::where('id_kelas', $kelas->id_kelas)->where('id_kuri', $idKuri)->whereIn('id_siswa', $idSiswa)
            ->get()->keyBy('id_siswa');

        $kegiatan = $rapor->pakai('kokurikuler')
            ? Kokurikuler::where('id_kuri', $idKuri)->whereHas('kelas', fn ($q) => $q->where('kelas.id_kelas', $kelas->id_kelas))->pluck('id')
            : collect();
        $nilaiKokurikuler = $kegiatan->isEmpty() ? collect() : NilaiKokurikuler::whereIn('id_kokurikuler', $kegiatan)->whereIn('id_siswa', $idSiswa)
            ->selectRaw('id_siswa, COUNT(*) AS jumlah')->groupBy('id_siswa')->toBase()->pluck('jumlah', 'id_siswa');

        return $siswa->map(function (Siswa $s) use ($nilai, $jumlahMapel, $catatan, $rapor, $kegiatan, $nilaiKokurikuler) {
            $baris = $nilai->get($s->id_siswa);
            $terisi = (int) ($baris->terisi ?? 0);
            $mapel = max($jumlahMapel, (int) ($baris->baris ?? 0));
            $c = $catatan->get($s->id_siswa);

            $kurang = [];
            if ($mapel === 0) {
                $kurang[] = 'Belum ada mata pelajaran';
            } elseif ($terisi < $mapel) {
                $kurang[] = 'Nilai '.($mapel - $terisi).' mapel';
            }
            if ($rapor->pakai('presensi') && ($c === null || $c->sakit === null || $c->izin === null || $c->alpa === null)) {
                $kurang[] = 'Ketidakhadiran';
            }
            if ($rapor->pakai('catatan_wali') && trim((string) $c?->keterangan) === '') {
                $kurang[] = 'Catatan wali';
            }
            if ($kegiatan->isNotEmpty() && (int) ($nilaiKokurikuler[$s->id_siswa] ?? 0) < $kegiatan->count()) {
                $kurang[] = 'Kokurikuler';
            }

            return (object) [
                'siswa' => $s,
                'terisi' => $terisi,
                'mapel' => $mapel,
                'kurang' => $kurang,
                'lengkap' => $kurang === [],
            ];
        })->values();
    }

    /**
     * Siswa yang rapornya belum lengkap, dengan nama mapel yang nilainya
     * belum terisi dan siapa yang mengisi tiap bagian.
     *
     * @return Collection<int, object{siswa: Siswa, bagian: list<array{0: string, 1: string}>}>
     */
    public function rincianKurang(Kelas $kelas, string $idKuri): Collection
    {
        $belum = $this->kelengkapan($kelas, $idKuri)->where('lengkap', false)->values();
        $nilai = Nilai::where('id_kelas', $kelas->id_kelas)->where('id_kuri', $idKuri)
            ->whereIn('id_siswa', $belum->map(fn ($b) => $b->siswa->id_siswa))->get()->groupBy('id_siswa');
        $mapel = Mapel::with('guru')->whereIn('id_mapel', $nilai->flatten(1)->pluck('id_mapel')->unique())->get()->keyBy('id_mapel');
        // Mapel yang baris nilainya belum dibuat hanya diketahui untuk semester sekarang.
        $mapelKelas = $kelas->id_kuri === $idKuri ? Mapel::aktif()->with('guru')->where('id_kelas', $kelas->id_kelas)->orderBy('nama_mapel')->get() : collect();
        $wali = 'Wali kelas'.($kelas->guru ? ', '.$kelas->guru->nama_guru : '');

        return $belum->map(function ($b) use ($nilai, $mapel, $mapelKelas, $wali) {
            $baris = collect($nilai->get($b->siswa->id_siswa));
            $mapelKosong = $baris->whereNull('nilai')->map(fn (Nilai $n) => $mapel->get($n->id_mapel))->filter()
                ->merge($mapelKelas->whereNotIn('id_mapel', $baris->pluck('id_mapel')))
                ->unique('id_mapel');

            $bagian = [];
            foreach ($b->kurang as $kurang) {
                if (str_starts_with($kurang, 'Nilai ') && $mapelKosong->isNotEmpty()) {
                    foreach ($mapelKosong as $satu) {
                        $bagian[] = ['Nilai '.$satu->nama_mapel, $satu->guru?->nama_guru ?? 'Guru mapel'];
                    }

                    continue;
                }
                $bagian[] = match ($kurang) {
                    'Belum ada mata pelajaran' => [$kurang, 'Admin, di Penugasan Mengajar'],
                    'Ketidakhadiran', 'Catatan wali' => [$kurang, $wali],
                    'Kokurikuler' => [$kurang, 'Koordinator kokurikuler'],
                    default => [$kurang, 'Guru mapel'],
                };
            }

            return (object) ['siswa' => $b->siswa, 'bagian' => $bagian];
        });
    }

    /**
     * Semua rapor kelas itu dalam satu PDF, satu siswa per halaman baru.
     *
     * @param  Collection<int, Siswa>  $siswa
     */
    public function cetak(Kelas $kelas, string $idKuri, Collection $siswa): Response
    {
        $rapor = PengaturanRapor::untuk();
        $isi = $siswa->map(fn (Siswa $s) => $this->rapot->semester($s, $idKuri)->toView() + ['siswa' => $s]);
        $kurikulum = Kurikulum::find($idKuri);

        $pdf = Pdf::loadView('rapot.cetak_kelas', ['semua' => $isi, 'rapor' => $rapor])->setPaper($rapor->ukuranPdf());
        $judul = 'Rapor_'.($kelas->tingkat?->nama_tingkat).'-'.$kelas->nama_kelas.'_'.$kurikulum?->tahun_ajaran.'_'.$kurikulum?->semester;

        return $pdf->stream(NamaFilePdf::aman($judul.'.pdf'));
    }

    /**
     * Leger nilai kelas ke file Excel di $path: satu baris per siswa, satu
     * kolom nilai akhir per mata pelajaran, rata-rata, lalu ketidakhadiran.
     *
     * @param  Collection<int, Siswa>  $siswa
     */
    public function leger(Kelas $kelas, string $idKuri, Collection $siswa, string $path): void
    {
        $data = $siswa->map(fn (Siswa $s) => [$s, $this->rapot->semester($s, $idKuri)]);

        // Kolom mapel urut seperti di rapor, gabungan semua siswa.
        $mapel = [];
        foreach ($data as [, $rapot]) {
            foreach ($rapot->nilai as $baris) {
                $mapel[$baris->nama_mapel] = true;
            }
        }
        $mapel = array_keys($mapel);
        $presensi = PengaturanRapor::untuk()->pakai('presensi');
        $kurikulum = Kurikulum::find($idKuri);

        $tebal = new Style(fontBold: true);
        $judul = new Style(fontBold: true, backgroundColor: 'D9EAD3');

        $writer = new Writer();
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Leger');
        $sheet->setColumnWidth(5, 1);
        $sheet->setColumnWidth(14, 2);
        $sheet->setColumnWidth(30, 3);

        $writer->addRow(BarisExcel::dari(['LEGER NILAI'], $tebal));
        $writer->addRow(BarisExcel::dari(['Kelas', ($kelas->tingkat?->nama_tingkat).' - '.$kelas->nama_kelas]));
        $writer->addRow(BarisExcel::dari(['Semester', trim($kurikulum?->tahun_ajaran.' '.$kurikulum?->semester)]));
        $writer->addRow(BarisExcel::dari([]));

        $kepala = array_merge(['No', 'NISN', 'Nama'], $mapel, ['Jumlah', 'Rata-rata'], $presensi ? ['Sakit', 'Izin', 'Tanpa Keterangan'] : []);
        $writer->addRow(BarisExcel::dari($kepala, $judul));

        foreach ($data as $i => [$s, $rapot]) {
            $nilaiMapel = $rapot->nilai->mapWithKeys(fn ($b) => [$b->nama_mapel => $b->nilai]);
            $terisi = $rapot->nilai->whereNotNull('nilai');
            $baris = [$i + 1, (string) $s->nisn, $s->nama];
            foreach ($mapel as $nama) {
                $nilai = $nilaiMapel[$nama] ?? null;
                $baris[] = $nilai === null ? '' : (int) $nilai;
            }
            $baris[] = $terisi->isEmpty() ? '' : (int) $terisi->sum('nilai');
            $baris[] = $terisi->isEmpty() ? '' : round($terisi->avg('nilai'), 2);
            if ($presensi) {
                $baris[] = (int) ($rapot->catatan?->sakit ?? 0);
                $baris[] = (int) ($rapot->catatan?->izin ?? 0);
                $baris[] = (int) ($rapot->catatan?->alpa ?? 0);
            }
            $writer->addRow(BarisExcel::dari($baris));
        }

        $writer->close();
    }
}
