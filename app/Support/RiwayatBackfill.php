<?php

namespace App\Support;

use App\Models\RiwayatKelas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengisi riwayat_kelas dari data yang sudah ada, untuk perintah siakad:riwayat.
 *
 * Sumber kelas siswa per semester (kurikulum), berurutan:
 * 1. Semester berjalan: kelas siswa sekarang (siswa.id_kelas + kelas.id_kuri).
 * 2. Kelas di baris detnilai yang nilainya terisi.
 * 3. Kelas di baris detnilai yang nilainya masih kosong.
 * 4. Kelas di baris rapot yang ada isinya (catatan atau absensi).
 * Kalau satu langkah menunjuk lebih dari satu kelas, siswa itu dilaporkan
 * sebagai konflik dan tidak diisi. Baris rapot yang semua isinya kosong
 * (terbentuk saat halaman rapot dibuka) tidak dipakai sebagai sumber.
 *
 * Tidak mengubah atau menghapus data lain. Siswa yang sudah punya riwayat
 * di semester itu dilewati, jadi aman dijalankan berulang.
 */
class RiwayatBackfill
{
    /** @var Collection<int, array{id_siswa: string, id_kuri: string, id_kelas: string, status: string, sumber: string}> */
    public Collection $rencana;

    /** @var Collection<int, array{id_siswa: string, id_kuri: string, kelas: string, alasan: string}> */
    public Collection $konflik;

    /** @var Collection<int, array{id_siswa: string, id_kuri: string, id_kelas: string}> */
    public Collection $pindahTengahSemester;

    /** @var Collection<int, array{id_siswa: string, id_kuri: string, id_kelas: string}> */
    public Collection $barisRapotKosong;

    /** @var Collection<int, array{id_siswa: string, nama: string, id_kelas: string}> */
    public Collection $siswaTanpaSemester;

    public int $sudahAda = 0;

    public int $nilaiTanpaMapel = 0;

    /** @var array<string, int> Jumlah baris kelas, mapel dan kurikulum yang pernah diedit. */
    public array $pernahDiedit = [];

    public static function analisis(): self
    {
        $hasil = new self;
        $hasil->hitung();

        return $hasil;
    }

    private function hitung(): void
    {
        $this->rencana = collect();
        $this->konflik = collect();
        $this->pindahTengahSemester = collect();
        $this->barisRapotKosong = collect();

        $ada = DB::table('riwayat_kelas')->get(['id_siswa', 'id_kuri', 'id_kelas'])
            ->mapWithKeys(fn ($r) => [$this->kunci($r->id_siswa, $r->id_kuri) => $r->id_kelas]);

        $sekarang = DB::table('siswa')
            ->join('kelas', 'kelas.id_kelas', '=', 'siswa.id_kelas')
            ->whereNotNull('kelas.id_kuri')
            // Siswa lulus atau keluar tidak punya semester berjalan.
            ->when($this->adaStatusSiswa(), fn ($query) => $query->where('siswa.status', 'aktif'))
            ->get(['siswa.id_siswa', 'kelas.id_kuri', 'siswa.id_kelas'])
            ->keyBy(fn ($r) => $this->kunci($r->id_siswa, $r->id_kuri));

        $this->siswaTanpaSemester = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id_kelas', '=', 'siswa.id_kelas')
            ->whereNull('kelas.id_kuri')
            ->when($this->adaStatusSiswa(), fn ($query) => $query->where('siswa.status', 'aktif'))
            ->orderBy('siswa.nama')
            ->get(['siswa.id_siswa', 'siswa.nama', 'siswa.id_kelas'])
            ->map(fn ($r) => (array) $r);

        $nilai = DB::table('detnilai')
            ->whereNotNull('id_kuri')->whereNotNull('id_kelas')
            ->selectRaw('id_siswa, id_kuri, id_kelas, SUM(CASE WHEN nilai IS NULL THEN 0 ELSE 1 END) AS terisi')
            ->groupBy('id_siswa', 'id_kuri', 'id_kelas')
            ->get()
            ->groupBy(fn ($r) => $this->kunci($r->id_siswa, $r->id_kuri));

        $rapot = DB::table('rapot')
            ->whereNotNull('id_kuri')->whereNotNull('id_kelas')
            ->get(['id_siswa', 'id_kuri', 'id_kelas', 'keterangan', 'sakit', 'izin', 'alpa', 'n_tik', ...$this->kolomKkm()])
            ->map(function ($r) {
                // Baris yang menyimpan KKM rapot yang dikunci bukan baris kosong.
                $r->kosong = ($r->keterangan === null || trim($r->keterangan) === '')
                    && $r->sakit === null && $r->izin === null && $r->alpa === null
                    && ($r->n_tik === null || trim($r->n_tik) === '')
                    && ($r->kkm ?? null) === null;

                return $r;
            })
            ->groupBy(fn ($r) => $this->kunci($r->id_siswa, $r->id_kuri));

        // Nilai asli id_siswa dan id_kuri per kunci (kunci dibandingkan seperti MySQL).
        $asli = collect([$sekarang->values(), $nilai->flatten(1), $rapot->flatten(1)])
            ->flatten(1)
            ->mapWithKeys(fn ($r) => [$this->kunci($r->id_siswa, $r->id_kuri) => [$r->id_siswa, $r->id_kuri]]);

        foreach ($asli->keys()->sort()->values() as $kunci) {
            [$idSiswa, $idKuri] = $asli[$kunci];
            $barisNilai = $nilai->get($kunci, collect());
            $barisRapot = $rapot->get($kunci, collect());

            $pilihan = $this->pilihKelas($sekarang->get($kunci), $barisNilai, $barisRapot);
            $kelasDipakai = $ada->get($kunci) ?? ($pilihan['id_kelas'] ?? null);

            foreach ($barisRapot as $r) {
                if ($r->kosong && $this->kunciKelas($r->id_kelas) !== $this->kunciKelas($kelasDipakai)) {
                    $this->barisRapotKosong->push(['id_siswa' => $idSiswa, 'id_kuri' => $idKuri, 'id_kelas' => $r->id_kelas]);
                }
            }

            if ($ada->has($kunci)) {
                $this->sudahAda++;

                continue;
            }

            if (isset($pilihan['konflik'])) {
                $this->konflik->push(['id_siswa' => $idSiswa, 'id_kuri' => $idKuri, 'kelas' => $pilihan['konflik'], 'alasan' => $pilihan['alasan']]);

                continue;
            }

            if ($pilihan === null) {
                continue;
            }

            if ($pilihan['sekarang']) {
                $lain = $barisNilai->filter(fn ($r) => $r->terisi > 0 && $this->kunciKelas($r->id_kelas) !== $this->kunciKelas($pilihan['id_kelas']));
                foreach ($lain as $r) {
                    $this->pindahTengahSemester->push(['id_siswa' => $idSiswa, 'id_kuri' => $idKuri, 'id_kelas' => $r->id_kelas]);
                }
            }

            $this->rencana->push([
                'id_siswa' => $idSiswa,
                'id_kuri' => $idKuri,
                'id_kelas' => $pilihan['id_kelas'],
                'status' => $pilihan['sekarang'] ? RiwayatKelas::AKTIF : RiwayatKelas::SELESAI,
                'sumber' => $pilihan['sekarang'] ? 'migrasi' : 'migrasi_perkiraan',
            ]);
        }

        $this->nilaiTanpaMapel = DB::table('detnilai')->whereNull('id_mapel')->whereNotNull('nilai')->count();

        foreach (['kelas', 'mapel', 'kurikulum'] as $tabel) {
            $this->pernahDiedit[$tabel] = DB::table($tabel)
                ->whereNotNull('created_at')->whereNotNull('updated_at')
                ->whereColumn('updated_at', '>', 'created_at')
                ->count();
        }
    }

    /**
     * @return array{id_kelas: string, sekarang: bool}|array{konflik: string, alasan: string}|null
     */
    private function pilihKelas(?object $sekarang, Collection $barisNilai, Collection $barisRapot): ?array
    {
        if ($sekarang !== null) {
            return ['id_kelas' => $sekarang->id_kelas, 'sekarang' => true];
        }

        $langkah = [
            'nilai terisi di lebih dari satu kelas' => $barisNilai->filter(fn ($r) => $r->terisi > 0)->pluck('id_kelas'),
            'baris nilai kosong di lebih dari satu kelas' => $barisNilai->pluck('id_kelas'),
            'catatan rapot di lebih dari satu kelas' => $barisRapot->reject(fn ($r) => $r->kosong)->pluck('id_kelas'),
        ];

        foreach ($langkah as $alasan => $kelas) {
            $kelas = $kelas->unique(fn ($id) => $this->kunciKelas($id))->values();
            if ($kelas->count() === 1) {
                return ['id_kelas' => $kelas->first(), 'sekarang' => false];
            }
            if ($kelas->count() > 1) {
                return ['konflik' => $kelas->sort()->implode(', '), 'alasan' => $alasan];
            }
        }

        return null;
    }

    /**
     * Tulis rencana ke riwayat_kelas, per 200 baris dalam satu transaksi.
     * Semester lalu langsung diberi label dari data sekarang (perkiraan).
     *
     * @return int jumlah baris yang ditulis
     */
    public function jalankan(): int
    {
        $ditulis = 0;

        foreach ($this->rencana->chunk(200) as $bagian) {
            DB::transaction(function () use ($bagian, &$ditulis) {
                foreach ($bagian as $baris) {
                    $riwayat = RiwayatKelas::firstOrNew(['id_siswa' => $baris['id_siswa'], 'id_kuri' => $baris['id_kuri']]);
                    if ($riwayat->exists) {
                        continue;
                    }

                    $riwayat->fill($baris);
                    if ($baris['status'] === RiwayatKelas::SELESAI) {
                        $riwayat->bekukanLabel();
                    }
                    $riwayat->save();
                    $ditulis++;
                }
            });
        }

        return $ditulis;
    }

    /** Kolom siswa.status hanya ada setelah migration status siswa. */
    private function adaStatusSiswa(): bool
    {
        return Schema::hasColumn('siswa', 'status');
    }

    /** Kunci yang dibandingkan seperti MySQL: tanpa beda huruf besar/kecil dan spasi di akhir. */
    /** Kolom rapot.kkm hanya ada setelah migration kunci rapot. */
    private function kolomKkm(): array
    {
        return Schema::hasColumn('rapot', 'kkm') ? ['kkm'] : [];
    }

    private function kunci(string $idSiswa, string $idKuri): string
    {
        return $this->kunciKelas($idSiswa).'|'.$this->kunciKelas($idKuri);
    }

    private function kunciKelas(?string $id): string
    {
        return mb_strtolower(rtrim((string) $id));
    }
}
