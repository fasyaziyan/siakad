<?php

namespace App\Services;

use App\Models\PembayaranSiswa;
use App\Support\BarisExcel;
use App\Support\SekolahAktif;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Laporan penerimaan pembayaran siswa di antara dua tanggal, untuk halaman
 * Penerimaan dan unduhan Excel-nya.
 */
class LaporanPenerimaan
{
    /**
     * Semua pembayaran, termasuk yang dibatalkan, urut tanggal.
     *
     * @return Collection<int, PembayaranSiswa>
     */
    public function pembayaran(string $dari, string $sampai): Collection
    {
        return PembayaranSiswa::with('siswa.kelas.tingkat')
            ->whereDate('tanggal', '>=', $dari)->whereDate('tanggal', '<=', $sampai)
            ->orderBy('tanggal')->orderBy('id')->get();
    }

    /**
     * Jumlah yang diterima per cara bayar, tanpa pembayaran yang dibatalkan.
     *
     * @param  Collection<int, PembayaranSiswa>  $pembayaran
     * @return Collection<string, int>
     */
    public function perCara(Collection $pembayaran): Collection
    {
        return $pembayaran->reject(fn (PembayaranSiswa $p) => $p->batal())->groupBy('cara')->map->sum('total');
    }

    /**
     * Tulis laporan ke file Excel di $path. Jumlah pembayaran yang dibatalkan
     * dikosongkan, supaya kolom Jumlah bisa dijumlah langsung di Excel.
     */
    public function excel(string $dari, string $sampai, string $path): void
    {
        $pembayaran = $this->pembayaran($dari, $sampai)->load('rincian.tagihan');
        $perCara = $this->perCara($pembayaran);
        $tanggal = fn ($t) => Carbon::parse($t)->format('d-m-Y');

        $tebal = new Style(fontBold: true);
        $judul = new Style(fontBold: true, backgroundColor: 'D9EAD3');

        $writer = new Writer();
        $writer->openToFile($path);
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Penerimaan');
        foreach ([5, 12, 16, 14, 30, 12, 40, 28, 24, 14, 40] as $i => $lebar) {
            $sheet->setColumnWidth($lebar, $i + 1);
        }

        $writer->addRow(BarisExcel::dari(['LAPORAN PENERIMAAN'], $tebal));
        $writer->addRow(BarisExcel::dari([(string) SekolahAktif::get()?->nama]));
        $writer->addRow(BarisExcel::dari([$tanggal($dari).' sampai '.$tanggal($sampai)]));
        $writer->addRow(BarisExcel::dari([]));
        $writer->addRow(BarisExcel::dari(
            ['No', 'Tanggal', 'Kuitansi', 'NISN', 'Siswa', 'Kelas', 'Untuk', 'Cara bayar', 'Dicatat oleh', 'Jumlah', 'Keterangan'],
            $judul,
        ));

        foreach ($pembayaran as $i => $p) {
            $kelas = $p->siswa?->kelas;
            $writer->addRow(BarisExcel::dari([
                $i + 1,
                $tanggal($p->tanggal),
                $p->nomor,
                (string) $p->siswa?->nisn,
                (string) $p->siswa?->nama,
                trim($kelas?->tingkat?->nama_tingkat.' '.$kelas?->nama_kelas),
                $p->rincian->map(fn ($r) => $r->tagihan?->nama)->filter()->implode(', '),
                $p->namaCara(),
                (string) $p->oleh,
                $p->batal() ? '' : $p->total,
                $p->batal() ? 'Dibatalkan ('.$p->rupiah().'): '.$p->alasan_batal : (string) $p->catatan,
            ]));
        }

        $writer->addRow(BarisExcel::dari([]));
        foreach (PembayaranSiswa::CARA as $kunci => $nama) {
            $writer->addRow(BarisExcel::dari(['', '', '', '', '', '', '', $nama, '', (int) $perCara->get($kunci, 0)]));
        }
        $writer->addRow(BarisExcel::dari(['', '', '', '', '', '', '', 'Jumlah diterima', '', (int) $perCara->sum()], $tebal));

        $writer->close();
    }
}
