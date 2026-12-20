<?php

namespace App\Services;

use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\NilaiTp;
use App\Models\TujuanPembelajaran;
use App\Support\Penilaian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Rincian penilaian satu mapel: tujuan pembelajaran, nilai sumatif tiap
 * tujuan pembelajaran, sumatif akhir semester, nilai akhir dan deskripsi
 * capaian.
 *
 * Mapel tanpa tujuan pembelajaran di semester itu memakai cara lama: guru
 * mengisi nilai akhir langsung. Dengan tujuan pembelajaran, nilai akhir
 * (detnilai.nilai) dihitung dari rata-rata nilai tujuan pembelajaran dan
 * sumatif akhir semester dengan bobot sekolah (Penilaian::nilaiAkhir).
 */
class RincianNilai
{
    /** Tujuan pembelajaran satu mapel di satu semester, paling banyak ini. */
    public const MAKS_TUJUAN = 12;

    /** @return Collection<int, TujuanPembelajaran> */
    public function tujuan(Mapel $mapel, ?string $idKuri): Collection
    {
        return TujuanPembelajaran::untuk($mapel->id_mapel, $idKuri)->get();
    }

    /**
     * Nilai tujuan pembelajaran per siswa: [id_siswa][id_tp] => nilai.
     *
     * @param  Collection<int, TujuanPembelajaran>  $tujuan
     * @return array<string, array<int, int|null>>
     */
    public function nilaiTp(Collection $tujuan, iterable $idSiswa): array
    {
        if ($tujuan->isEmpty()) {
            return [];
        }

        $hasil = [];
        NilaiTp::whereIn('id_tp', $tujuan->pluck('id'))->whereIn('id_siswa', collect($idSiswa)->values())
            ->toBase()->get(['id_tp', 'id_siswa', 'nilai'])
            ->each(function ($baris) use (&$hasil) {
                $hasil[(string) $baris->id_siswa][(int) $baris->id_tp] = $baris->nilai === null ? null : (int) $baris->nilai;
            });

        return $hasil;
    }

    /** Rata-rata nilai yang terisi, null kalau tidak ada. */
    public static function rata(iterable $nilai): ?float
    {
        $terisi = collect($nilai)->reject(fn ($n) => $n === null || $n === '');

        return $terisi->isEmpty() ? null : $terisi->avg();
    }

    /**
     * Deskripsi capaian dari nilai tiap tujuan pembelajaran (urut tujuan):
     * yang tertinggi sebagai penguasaan (sangat baik di atas batas predikat A,
     * baik kalau mencapai kriteria), yang terendah sebagai yang perlu bantuan
     * (di bawah kriteria) atau peningkatan. Null kalau belum ada nilai.
     *
     * @param  array<int, array{0: string, 1: int|null}>  $tujuanNilai  [deskripsi tujuan, nilai]
     */
    public static function deskripsiOtomatis(array $tujuanNilai, int $kriteria, Penilaian $penilaian): ?string
    {
        $terisi = collect($tujuanNilai)->filter(fn ($tn) => $tn[1] !== null)->values();
        if ($terisi->isEmpty()) {
            return null;
        }

        // Nilai sama: tujuan yang lebih awal dipilih.
        $tinggi = $terisi->reduce(fn ($pilih, $tn) => $pilih === null || $tn[1] > $pilih[1] ? $tn : $pilih);
        $rendah = $terisi->reduce(fn ($pilih, $tn) => $pilih === null || $tn[1] < $pilih[1] ? $tn : $pilih);
        $teks = fn (array $tn) => Str::lcfirst(rtrim(trim($tn[0]), '.'));

        $kalimat = [];
        if ($tinggi[1] >= $penilaian->batasPredikat()['A']) {
            $kalimat[] = 'Menunjukkan penguasaan yang sangat baik dalam '.$teks($tinggi).'.';
        } elseif ($tinggi[1] >= $kriteria) {
            $kalimat[] = 'Menunjukkan penguasaan yang baik dalam '.$teks($tinggi).'.';
        }

        if ($rendah[1] < $kriteria) {
            $kalimat[] = 'Perlu bantuan dalam '.$teks($rendah).'.';
        } elseif ($terisi->count() > 1 && $rendah !== $tinggi) {
            $kalimat[] = 'Perlu peningkatan dalam '.$teks($rendah).'.';
        }

        return $kalimat === [] ? null : implode(' ', $kalimat);
    }

    /**
     * Deskripsi otomatis tiap mapel untuk satu siswa di satu semester, dalam
     * satu query: [id_mapel => deskripsi]. Mapel tanpa tujuan pembelajaran
     * atau tanpa nilai tidak ada di hasil.
     *
     * @param  array<string, int>  $kriteriaMapel  id_mapel => kriteria
     * @return array<string, string>
     */
    public function deskripsiSiswa(string $idSiswa, ?string $idKuri, array $kriteriaMapel, Penilaian $penilaian): array
    {
        $baris = TujuanPembelajaran::query()
            ->leftJoin('nilai_tp', function ($join) use ($idSiswa) {
                $join->on('nilai_tp.id_tp', '=', 'tujuan_pembelajaran.id')->where('nilai_tp.id_siswa', '=', $idSiswa);
            })
            ->where('tujuan_pembelajaran.id_kuri', $idKuri)
            ->whereIn('tujuan_pembelajaran.id_mapel', array_keys($kriteriaMapel))
            ->orderBy('tujuan_pembelajaran.urutan')->orderBy('tujuan_pembelajaran.id')
            ->toBase()
            ->get(['tujuan_pembelajaran.id_mapel', 'tujuan_pembelajaran.deskripsi', 'nilai_tp.nilai'])
            ->groupBy('id_mapel');

        $hasil = [];
        foreach ($baris as $idMapel => $tujuan) {
            $deskripsi = self::deskripsiOtomatis(
                $tujuan->map(fn ($t) => [$t->deskripsi, $t->nilai === null ? null : (int) $t->nilai])->all(),
                $kriteriaMapel[$idMapel] ?? $penilaian->kriteria(),
                $penilaian,
            );
            if ($deskripsi !== null) {
                $hasil[(string) $idMapel] = $deskripsi;
            }
        }

        return $hasil;
    }

    /**
     * Simpan rincian satu siswa di mapel bertujuan pembelajaran: nilai tiap
     * tujuan, sumatif akhir semester, nilai akhir hasil hitung, dan deskripsi
     * (kosong atau sama dengan yang otomatis: disimpan kosong, supaya tetap
     * otomatis mengikuti nilai). Mengembalikan nilai akhir.
     *
     * @param  Collection<int, TujuanPembelajaran>  $tujuan
     * @param  array<int|string, mixed>  $nilaiTujuan  id_tp => nilai
     */
    public function simpanSiswa(Mapel $mapel, ?string $idKuri, string $idSiswa, Collection $tujuan, array $nilaiTujuan, mixed $sas, ?string $deskripsi, Penilaian $penilaian, int $kriteria): ?int
    {
        $nilai = [];
        foreach ($tujuan as $tp) {
            $angka = $nilaiTujuan[$tp->id] ?? null;
            $angka = $angka === null || $angka === '' ? null : (int) $angka;
            NilaiTp::updateOrCreate(['id_tp' => $tp->id, 'id_siswa' => $idSiswa], ['nilai' => $angka]);
            $nilai[] = [$tp->deskripsi, $angka];
        }

        $sas = $sas === null || $sas === '' ? null : (int) $sas;
        $akhir = $penilaian->nilaiAkhir(self::rata(array_column($nilai, 1)), $sas);
        $otomatis = self::deskripsiOtomatis($nilai, $kriteria, $penilaian);

        Nilai::updateOrCreate(
            ['id_siswa' => $idSiswa, 'id_mapel' => $mapel->id_mapel, 'id_kuri' => $idKuri],
            ['id_kelas' => $mapel->id_kelas, 'nilai' => $akhir, 'nilai_sas' => $sas, 'deskripsi' => self::deskripsiDisimpan($deskripsi, $otomatis)],
        );

        return $akhir;
    }

    /** Deskripsi yang disimpan: null kalau kosong atau sama dengan yang otomatis. */
    public static function deskripsiDisimpan(?string $deskripsi, ?string $otomatis): ?string
    {
        $deskripsi = trim((string) $deskripsi);
        if ($deskripsi === '' || ($otomatis !== null && preg_replace('/\s+/', ' ', $deskripsi) === $otomatis)) {
            return null;
        }

        return $deskripsi;
    }

    /**
     * Hitung ulang nilai akhir semua siswa mapel ini setelah tujuan
     * pembelajaran berubah (ditambah atau dihapus). Siswa yang rapotnya
     * dikunci dilewati, begitu juga siswa yang belum punya nilai tujuan
     * pembelajaran dan sumatif akhir semester (nilai akhir yang diisi langsung
     * sebelum ada tujuan pembelajaran tetap). Tanpa tujuan pembelajaran lagi,
     * nilai akhir yang terakhir tetap.
     *
     * @param  iterable<string>  $idSiswa  siswa yang boleh diubah
     */
    public function hitungUlang(Mapel $mapel, ?string $idKuri, iterable $idSiswa, Penilaian $penilaian): void
    {
        $tujuan = $this->tujuan($mapel, $idKuri);
        if ($tujuan->isEmpty()) {
            return;
        }
        $idSiswa = collect($idSiswa)->map(fn ($id) => (string) $id)->values();
        $nilaiTp = $this->nilaiTp($tujuan, $idSiswa);

        DB::transaction(function () use ($mapel, $idKuri, $idSiswa, $tujuan, $nilaiTp, $penilaian) {
            Nilai::where('id_mapel', $mapel->id_mapel)->where('id_kuri', $idKuri)->whereIn('id_siswa', $idSiswa)->get()
                ->each(function (Nilai $baris) use ($tujuan, $nilaiTp, $penilaian) {
                    $nilaiSiswa = $nilaiTp[(string) $baris->id_siswa] ?? [];
                    $rata = self::rata($tujuan->map(fn ($tp) => $nilaiSiswa[$tp->id] ?? null));
                    if ($rata === null && $baris->nilai_sas === null) {
                        // Belum ada nilai rincian: nilai akhir yang diisi langsung tetap.
                        return;
                    }
                    $baris->nilai = $penilaian->nilaiAkhir($rata, $baris->nilai_sas);
                    $baris->save();
                });
        });
    }
}
