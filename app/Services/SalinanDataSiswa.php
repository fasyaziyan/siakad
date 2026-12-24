<?php

namespace App\Services;

use App\Models\AnggotaEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Kurikulum;
use App\Models\LogAkses;
use App\Models\LogKunciRapot;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\NilaiKokurikuler;
use App\Models\NilaiTp;
use App\Models\PembayaranSiswa;
use App\Models\PenerbitanRapor;
use App\Models\Presensi;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Models\TabunganSiswa as Tabungan;
use App\Models\TagihanSiswa;
use App\Models\TujuanPembelajaran;
use App\Support\BarisExcel;
use App\Support\FotoProfil;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use ZipArchive;

/**
 * Salinan data satu siswa dalam satu ZIP (Excel, foto dan BACA-DULU.txt),
 * untuk diserahkan sekolah saat siswa atau orang tuanya meminta (UU PDP).
 *
 * Password tidak ikut. Akun orang tua dan notifikasinya juga tidak: itu data
 * orang tua yang bersangkutan, dan peminta bisa jadi orang tua yang lain.
 * Nama petugas dan alamat IP di log akses diganti perannya saja.
 */
class SalinanDataSiswa
{
    /** Tabel dengan kolom id_siswa yang isinya ada di salinan. */
    public const TABEL = [
        'siswa', 'riwayat_kelas', 'detnilai', 'nilai_tp', 'rapot', 'log_kunci_rapot', 'anggota_ekskul',
        'nilai_kokurikuler', 'presensi', 'tagihan_siswa', 'pembayaran_siswa', 'tabungan_siswa',
    ];

    /** Tabel dengan kolom id_siswa yang sengaja tidak ikut. */
    public const TIDAK_IKUT = [
        'notifikasi' => 'data orang tua',
        'orang_tua_siswa' => 'data orang tua',
        'detail_kelas' => 'tabel lama, sama dengan riwayat kelas',
    ];

    /** @var Collection<string, string> */
    private Collection $semester;

    /** Buat ZIP sementara dan kembalikan path-nya. Pemanggil yang menghapusnya. */
    public function buat(Siswa $siswa): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum terpasang.');
        }

        $excel = tempnam(sys_get_temp_dir(), 'salinan');
        $tujuan = tempnam(sys_get_temp_dir(), 'salinan');

        try {
            $this->excel($siswa, $excel);

            $zip = new ZipArchive();
            if ($zip->open($tujuan, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException("Tidak bisa membuat {$tujuan}.");
            }
            $zip->addFile($excel, 'data-siswa.xlsx');
            if (($foto = FotoProfil::path('siswa', $siswa->foto)) !== null) {
                $zip->addFile($foto, 'foto.'.pathinfo($foto, PATHINFO_EXTENSION));
            }
            $zip->addFromString('BACA-DULU.txt', $this->bacaDulu($siswa, $foto !== null));
            if (! $zip->close()) {
                throw new RuntimeException("Tidak bisa menulis {$tujuan}.");
            }
        } catch (\Throwable $e) {
            @unlink($tujuan);

            throw $e;
        } finally {
            @unlink($excel);
        }

        return $tujuan;
    }

    /**
     * Lembar Excel: nama => [judul kolom, baris]. Lembar tanpa baris tidak ditulis.
     *
     * @return array<string, array{0: array<int, string>, 1: iterable<array<int, string|int|null>>}>
     */
    private function lembar(Siswa $siswa): array
    {
        $id = $siswa->getKey();
        $this->semester = Kurikulum::all()->mapWithKeys(fn (Kurikulum $k) => [$k->getKey() => trim($k->tahun_ajaran.' '.$k->semester)]);

        $riwayat = RiwayatKelas::with('kelas.tingkat', 'kelas.guru', 'kurikulum')->where('id_siswa', $id)->orderBy('id')->get();
        $kelas = Kelas::with('tingkat')->get()->keyBy(fn (Kelas $k) => $k->getKey());
        $namaKelas = fn ($idKelas) => trim($kelas->get($idKelas)?->tingkat?->nama_tingkat.' '.$kelas->get($idKelas)?->nama_kelas);
        $terbit = PenerbitanRapor::query()->get(['id_kelas', 'id_kuri'])->keyBy(fn ($p) => $p->id_kelas.'|'.$p->id_kuri);
        // Kelas siswa di semester itu dari riwayat, sama seperti rapornya.
        $kelasSemester = $riwayat->pluck('id_kelas', 'id_kuri');
        $sudahTerbit = fn ($idKuri, $idKelas) => $terbit->has(($kelasSemester->get($idKuri) ?? $idKelas).'|'.$idKuri) ? 'Ya' : 'Belum';

        $nilai = Nilai::where('id_siswa', $id)->orderBy('id_kuri')->orderBy('id_mapel')->get();
        $nilaiTp = NilaiTp::where('id_siswa', $id)->orderBy('id_tp')->get();
        $tujuan = TujuanPembelajaran::whereIn('id', $nilaiTp->pluck('id_tp'))->get()->keyBy('id');
        $mapel = Mapel::whereIn('id_mapel', $nilai->pluck('id_mapel')->merge($tujuan->pluck('id_mapel'))->unique())->pluck('nama_mapel', 'id_mapel');

        return [
            'Data diri' => [['Data', 'Isi'], $this->dataDiri($siswa, $namaKelas($siswa->id_kelas))],
            'Riwayat kelas' => [
                ['Semester', 'Kelas', 'Wali kelas'],
                $riwayat->map(fn (RiwayatKelas $r) => [
                    trim($r->tahunAjaran().' '.$r->namaSemester()), trim($r->namaTingkat().' '.$r->namaKelas()), $r->namaWali(),
                ]),
            ],
            'Nilai' => [
                ['Semester', 'Mata pelajaran', 'Sumatif akhir semester', 'Nilai akhir', 'Deskripsi', 'Rapor diterbitkan'],
                $nilai->map(fn (Nilai $n) => [
                    $this->semester($n->id_kuri), $n->snapshot_nama_mapel ?? $mapel->get($n->id_mapel),
                    $this->angka($n->nilai_sas), $this->angka($n->nilai), $n->deskripsi, $sudahTerbit($n->id_kuri, $n->id_kelas),
                ]),
            ],
            'Nilai tujuan' => [
                ['Semester', 'Mata pelajaran', 'Tujuan pembelajaran', 'Nilai'],
                $nilaiTp->map(fn (NilaiTp $n) => [
                    $this->semester($tujuan->get($n->id_tp)?->id_kuri), $mapel->get($tujuan->get($n->id_tp)?->id_mapel),
                    $tujuan->get($n->id_tp)?->deskripsi, $n->nilai,
                ]),
            ],
            'Rapor' => [
                ['Semester', 'Kelas', 'Sakit', 'Izin', 'Alpa', 'Catatan wali kelas', 'Rapor diterbitkan'],
                Rapot::where('id_siswa', $id)->orderBy('id')->get()->map(fn (Rapot $r) => [
                    $this->semester($r->id_kuri), $namaKelas($r->id_kelas), $this->angka($r->sakit), $this->angka($r->izin),
                    $this->angka($r->alpa), $r->keterangan, $sudahTerbit($r->id_kuri, $r->id_kelas),
                ]),
            ],
            'Kunci rapor' => [
                ['Waktu', 'Semester', 'Tindakan', 'Alasan'],
                LogKunciRapot::where('id_siswa', $id)->orderBy('id')->get()->map(fn (LogKunciRapot $l) => [
                    $this->waktu($l->created_at), $this->semester($l->id_kuri),
                    $l->aksi === LogKunciRapot::BUKA ? 'Kunci dibuka' : 'Dikunci', $l->alasan,
                ]),
            ],
            'Ekstrakurikuler' => [
                ['Semester', 'Kegiatan', 'Predikat', 'Keterangan'],
                AnggotaEkskul::with('ekstrakurikuler')->where('id_siswa', $id)->orderBy('id')->get()->map(fn (AnggotaEkskul $a) => [
                    $this->semester($a->id_kuri), $a->snapshot_nama ?? $a->ekstrakurikuler?->nama, $a->namaPredikat(), $a->keterangan,
                ]),
            ],
            'Kokurikuler' => [
                ['Semester', 'Kegiatan', 'Capaian', 'Deskripsi'],
                NilaiKokurikuler::with('kegiatan')->where('id_siswa', $id)->orderBy('id')->get()->map(fn (NilaiKokurikuler $n) => [
                    $this->semester($n->id_kuri), $n->snapshot_nama ?? $n->kegiatan?->nama,
                    collect($n->capaian)->filter()->map(fn ($c, $d) => Kokurikuler::namaDimensi($d).': '.(Kokurikuler::CAPAIAN[$c] ?? $c))->implode('; '),
                    $n->deskripsi,
                ]),
            ],
            'Presensi' => [
                ['Tanggal', 'Kelas', 'Status', 'Keterangan'],
                Presensi::where('id_siswa', $id)->orderBy('tanggal')->get()->map(fn (Presensi $p) => [
                    $this->tanggal($p->tanggal), $namaKelas($p->id_kelas), $p->namaStatus(), $p->keterangan,
                ]),
            ],
            'Tagihan' => [
                ['Tagihan', 'Jatuh tempo', 'Nominal', 'Potongan', 'Keterangan potongan', 'Dibayar', 'Sisa', 'Status', 'Alasan batal'],
                TagihanSiswa::where('id_siswa', $id)->urut()->get()->map(fn (TagihanSiswa $t) => [
                    $t->nama, $this->tanggal($t->jatuh_tempo), $t->nominal, $t->potongan, $t->keterangan_potongan,
                    $t->dibayar, $t->sisa(), $t->namaStatus(), $t->alasan_batal,
                ]),
            ],
            'Pembayaran' => [
                ['Tanggal', 'Kuitansi', 'Untuk', 'Cara bayar', 'Jumlah', 'Catatan', 'Dibatalkan'],
                PembayaranSiswa::with('rincian.tagihan')->where('id_siswa', $id)->orderBy('tanggal')->orderBy('id')->get()->map(fn (PembayaranSiswa $p) => [
                    $this->tanggal($p->tanggal), $p->nomor, $p->rincian->map(fn ($r) => $r->tagihan?->nama)->filter()->implode(', '),
                    $p->namaCara(), $p->total, $p->catatan, $p->batal() ? 'Ya: '.$p->alasan_batal : '',
                ]),
            ],
            'Tabungan' => [
                ['Tanggal', 'Nomor bukti', 'Jenis', 'Jumlah', 'Catatan', 'Dibatalkan'],
                Tabungan::where('id_siswa', $id)->orderBy('tanggal')->orderBy('id')->get()->map(fn (Tabungan $t) => [
                    $this->tanggal($t->tanggal), $t->nomor, $t->namaJenis(), $t->jumlah, $t->catatan, $t->batal() ? 'Ya: '.$t->alasan_batal : '',
                ]),
            ],
            'Riwayat akses' => [
                ['Waktu', 'Oleh', 'Tindakan', 'Keterangan'],
                LogAkses::where('subjek_tipe', 'siswa')->where('subjek_id', $id)->orderBy('id')->get()->map(fn (LogAkses $l) => [
                    $this->waktu($l->created_at), $l->dibantu_pengelola ? 'Penyedia aplikasi' : $l->namaPeran(), $l->namaAksi(), $l->keterangan,
                ]),
            ],
        ];
    }

    /** @return array<int, array{0: string, 1: ?string}> */
    private function dataDiri(Siswa $siswa, string $kelas): array
    {
        try {
            $nik = $siswa->nik;
        } catch (DecryptException) {
            $nik = '(tidak bisa didekripsi)';
        }

        return [
            ['Nama', $siswa->nama],
            ['NISN', $siswa->nisn],
            ['NIS', $siswa->nis],
            ['NIK', $nik],
            ['Jenis kelamin', $siswa->jenis_kelamin],
            ['Tempat lahir', $siswa->tempat_lahir],
            ['Tanggal lahir', $this->tanggal($siswa->tanggal_lahir)],
            ['Agama', $siswa->agama],
            ['Alamat', $siswa->alamat],
            ['Telepon', $siswa->telepon],
            ['Email', $siswa->email],
            ['Nama ayah', $siswa->nama_ayah],
            ['Nama ibu', $siswa->nama_ibu],
            ['Telepon orang tua', $siswa->telepon_ortu],
            ['Kelas', $kelas],
            ['Tanggal masuk', $this->tanggal($siswa->tanggal_masuk)],
            ['Status', $siswa->namaStatus()],
            ['Tanggal lulus atau keluar', $this->tanggal($siswa->tanggal_keluar)],
            ['Keterangan lulus atau keluar', $siswa->keterangan_keluar],
        ];
    }

    private function excel(Siswa $siswa, string $path): void
    {
        $judul = new Style(fontBold: true, backgroundColor: 'D9EAD3');
        $writer = new Writer();
        $writer->openToFile($path);

        $pertama = true;
        foreach ($this->lembar($siswa) as $nama => [$kolom, $baris]) {
            if (count($baris) === 0) {
                continue;
            }
            $sheet = $pertama ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $pertama = false;
            $sheet->setName($nama);
            foreach ($kolom as $i => $k) {
                $sheet->setColumnWidth(in_array($k, ['Isi', 'Deskripsi', 'Tujuan pembelajaran', 'Catatan wali kelas', 'Capaian', 'Untuk'], true) ? 50 : 24, $i + 1);
            }
            $writer->addRow(BarisExcel::dari($kolom, $judul));
            foreach ($baris as $b) {
                $writer->addRow(BarisExcel::dari($b));
            }
        }

        $writer->close();
    }

    private function bacaDulu(Siswa $siswa, bool $foto): string
    {
        return implode("\r\n", array_filter([
            "Salinan data {$siswa->nama}",
            'Dari '.(SekolahAktif::get()?->nama ?? 'sekolah').', dibuat '.WaktuSekolah::sekarang()->format('d-m-Y H:i'),
            '',
            'Isi:',
            '- data-siswa.xlsx: data diri, nilai, rapor, presensi, keuangan dan riwayat akses. Lembar yang datanya kosong tidak ada.',
            $foto ? '- foto: foto profil.' : null,
            '',
            'Tidak ikut: password, akun dan notifikasi orang tua, serta nama petugas yang membuka data.',
            'Riwayat akses hanya memuat catatan '.LogAkses::hari().' hari terakhir.',
            '',
            'File ini berisi data pribadi. Simpan di tempat yang aman.',
        ], fn ($b) => $b !== null))."\r\n";
    }

    private function semester(?string $idKuri): ?string
    {
        return $this->semester->get((string) $idKuri);
    }

    /** Angka dari database ditulis sebagai angka, yang kosong tetap kosong. */
    private function angka(mixed $nilai): int|float|string|null
    {
        return is_numeric($nilai) ? $nilai + 0 : $nilai;
    }

    private function tanggal(CarbonInterface|string|null $tanggal): ?string
    {
        if ($tanggal === null || $tanggal === '') {
            return null;
        }

        return ($tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal))->format('d-m-Y');
    }

    private function waktu(?CarbonInterface $waktu): ?string
    {
        return WaktuSekolah::tampil($waktu)?->format('d-m-Y H:i');
    }
}
