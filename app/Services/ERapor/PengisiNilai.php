<?php

namespace App\Services\ERapor;

use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Siswa;
use App\Models\TujuanPembelajaran;
use App\Services\RincianNilai;
use App\Support\Penilaian;
use Illuminate\Support\Collection;

/**
 * Mencocokkan format nilai e-Rapor dengan nilai satu mapel di satu semester,
 * lalu mengisinya. Siswa dicocokkan dengan NISN, tujuan pembelajaran dengan
 * teksnya atau pilihan guru. Data siakad tidak diubah.
 */
class PengisiNilai
{
    /** e-Rapor menerima nilai 1 sampai 100. */
    private const NILAI_MIN = 1;

    /** e-Rapor membatasi teks TP 100 huruf, jadi teks panjang bisa terpotong di sana. */
    private const PANJANG_TERPOTONG = 90;

    public function __construct(private readonly RincianNilai $rincian)
    {
    }

    /**
     * Tebakan pasangan TP: kode TP di file => id tujuan pembelajaran siakad.
     * Teks harus sama (huruf besar dan tanda baca diabaikan), atau teks file
     * adalah awal teks siakad yang terpotong. Yang meragukan dibiarkan kosong.
     *
     * @return array<string, int|null>
     */
    public function tebakTp(FormatNilai $format, Mapel $mapel, string $idKuri): array
    {
        $tujuan = $this->rincian->tujuan($mapel, $idKuri)
            ->mapWithKeys(fn (TujuanPembelajaran $tp) => [(int) $tp->id => FormatNilai::normal($tp->deskripsi)]);
        $hasil = [];
        foreach ($format->tp as $kode => $tp) {
            $teks = FormatNilai::normal($tp['teks']);
            $calon = $teks === '' ? collect() : $tujuan->filter(fn (string $t) => $t === $teks);
            if ($calon->isEmpty() && mb_strlen($tp['teks']) >= self::PANJANG_TERPOTONG) {
                $calon = $tujuan->filter(fn (string $t) => str_starts_with($t, $teks));
            }
            $id = $calon->count() === 1 ? $calon->keys()->first() : null;
            $hasil[$kode] = in_array($id, $hasil, true) ? null : $id;
        }

        return $hasil;
    }

    /**
     * Isian tiap baris siswa di file, tanpa menulis apa pun.
     *
     * @param  array<string, int|null>  $pasangan  kode TP di file => id tujuan pembelajaran
     * @return array{baris: list<array{baris: int, nisn: string, nama: string, cocok: bool, nilai: ?int, tanda: array<string, string>, catatan: list<string>}>, tidakAda: list<string>}
     */
    public function rencana(FormatNilai $format, Mapel $mapel, string $idKuri, array $pasangan): array
    {
        $nilai = Nilai::where('id_mapel', $mapel->id_mapel)->where('id_kuri', $idKuri)->get()
            ->keyBy(fn (Nilai $n) => (string) $n->id_siswa);
        $siswa = Siswa::whereIn('id_siswa', $nilai->keys())->orderBy('nama')->get(['id_siswa', 'nisn', 'nama']);
        $perNisn = $siswa->keyBy(fn (Siswa $s) => (string) $s->nisn);

        $pasangan = array_filter(array_intersect_key($pasangan, $format->tp));
        $tujuan = $this->rincian->tujuan($mapel, $idKuri);
        $nilaiTp = $this->rincian->nilaiTp($tujuan, $siswa->pluck('id_siswa'));
        $jumlahNisn = array_count_values(array_column($format->siswa, 'nisn'));
        $kriteriaSekarang = Penilaian::untuk()->kriteriaMapel($mapel->mataPelajaran?->kriteria);

        $baris = [];
        foreach ($format->siswa as $b) {
            /** @var Siswa|null $s */
            $s = $jumlahNisn[$b['nisn']] === 1 ? $perNisn->get($b['nisn']) : null;
            if ($s === null) {
                $catatan = $jumlahNisn[$b['nisn']] > 1
                    ? 'NISN ini ada di lebih dari satu baris file, jadi tidak diisi.'
                    : 'NISN tidak ditemukan di siakad untuk mapel dan semester ini, jadi tidak diisi.';
                $baris[] = $b + ['cocok' => false, 'nilai' => null, 'tanda' => [], 'catatan' => [$catatan]];
                continue;
            }

            $catatan = [];
            if ($b['nama'] !== '' && FormatNilai::normal($b['nama']) !== FormatNilai::normal($s->nama)) {
                $catatan[] = 'Nama di siakad: '.$s->nama.'. Pastikan siswanya sama.';
            }

            $n = $nilai[(string) $s->id_siswa];
            $angka = $n->nilai === null ? null : (int) $n->nilai;
            if ($angka === null) {
                $catatan[] = 'Nilai akhir di siakad masih kosong.';
            } elseif ($angka < self::NILAI_MIN) {
                $catatan[] = 'Nilai 0 tidak diterima e-Rapor (1 sampai 100), jadi tidak diisi.';
                $angka = null;
            }

            $tanda = [];
            if ($format->tp !== []) {
                $perTp = array_filter(
                    array_map(fn (int $id) => $nilaiTp[(string) $s->id_siswa][$id] ?? null, $pasangan),
                    fn (?int $x) => $x !== null,
                );
                $tanda = self::tanda($perTp, (int) ($n->snapshot_kriteria ?? $kriteriaSekarang), $angka);
                if ($tanda === []) {
                    $catatan[] = 'Belum ada nilai TP yang cocok. Isi T dan R sendiri di file.';
                } elseif (! in_array('R', $tanda, true) && $angka !== 100) {
                    $catatan[] = 'Belum ada TP bertanda R. e-Rapor meminta paling sedikit satu kalau nilainya di bawah 100; pilih sendiri di file.';
                } elseif (! in_array('T', $tanda, true)) {
                    $catatan[] = 'Semua TP bertanda R. Periksa apakah sudah sesuai.';
                }
            }

            $baris[] = $b + ['cocok' => true, 'nilai' => $angka, 'tanda' => $tanda, 'catatan' => $catatan];
        }

        return [
            'baris' => $baris,
            'tidakAda' => $this->tidakAdaDiFile($siswa, $nilai, $jumlahNisn),
        ];
    }

    /**
     * T untuk TP yang mencapai kriteria, R untuk yang di bawahnya. Kalau semua
     * mencapai kriteria dan nilai rapornya di bawah 100, TP terendah menjadi R
     * karena e-Rapor meminta paling sedikit satu. Kalau nilai semua TP sama,
     * tidak ada yang terendah dan guru yang memilih.
     *
     * @param  array<string, int>  $nilaiTp  kode TP => nilai
     * @return array<string, 'T'|'R'>
     */
    public static function tanda(array $nilaiTp, int $kriteria, ?int $nilaiRapor): array
    {
        $tanda = array_map(fn (int $n) => $n >= $kriteria ? 'T' : 'R', $nilaiTp);
        if ($tanda === [] || $nilaiRapor === 100 || in_array('R', $tanda, true)) {
            return $tanda;
        }

        $rendah = min($nilaiTp);
        if ($rendah < max($nilaiTp)) {
            foreach ($nilaiTp as $kode => $n) {
                if ($n === $rendah) {
                    $tanda[$kode] = 'R';
                }
            }
        }

        return $tanda;
    }

    /** Tulis rencana ke file. Sel yang tidak punya isian dibiarkan seperti semula. */
    public function isi(FormatNilai $format, array $rencana): void
    {
        foreach ($rencana['baris'] as $b) {
            if ($b['nilai'] !== null) {
                $format->isiNilai($b['baris'], $b['nilai']);
            }
            foreach ($b['tanda'] as $kode => $tanda) {
                $format->isiTanda($b['baris'], $kode, $tanda);
            }
        }
    }

    /** @return list<string> nama siswa yang punya nilai di siakad tetapi tidak ada di file */
    private function tidakAdaDiFile(Collection $siswa, Collection $nilai, array $jumlahNisn): array
    {
        return $siswa
            ->filter(fn (Siswa $s) => ! isset($jumlahNisn[(string) $s->nisn]) && $nilai[(string) $s->id_siswa]->nilai !== null)
            ->pluck('nama')->values()->all();
    }
}
