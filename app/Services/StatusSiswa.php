<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat siswa lulus atau keluar, dan membatalkannya.
 *
 * Siswa tetap menyimpan kelas terakhirnya (id_kelas), tapi tidak lagi ikut
 * di semester berjalan:
 * - Rapot semester berjalan yang sudah ada isinya (nilai atau catatan wali)
 *   dikunci, dengan alasan "Lulus" atau "Keluar". Admin tetap bisa membuka
 *   kuncinya untuk koreksi.
 * - Semester berjalan yang masih kosong (misalnya siswa kelas akhir setelah
 *   tutup semester) dihapus dari riwayatnya, bersama baris nilai dan rapot
 *   kosongnya, supaya tidak muncul sebagai rapot kosong. Kalau itu satu-satunya
 *   semester siswa, barisnya tetap disimpan dan dikunci.
 *
 * Wali kelas yang boleh membuka rapot siswa lulus atau keluar adalah wali di
 * semester terakhirnya (label riwayat yang dibekukan saat dikunci).
 */
class StatusSiswa
{
    public function __construct(private readonly KunciRapot $kunci = new KunciRapot())
    {
    }

    /**
     * Tandai siswa lulus atau keluar.
     */
    public function keluarkan(Siswa $siswa, string $status, Carbon|string $tanggal, ?string $keterangan, ?string $oleh): void
    {
        if (! in_array($status, [Siswa::LULUS, Siswa::KELUAR], true)) {
            throw ValidationException::withMessages(['status' => 'Pilih lulus atau keluar.']);
        }
        if (! $siswa->isAktif()) {
            throw ValidationException::withMessages(['status' => 'Siswa ini sudah tercatat '.strtolower($siswa->namaStatus()).'.']);
        }

        DB::transaction(function () use ($siswa, $status, $tanggal, $keterangan, $oleh) {
            $this->tutupSemesterBerjalan($siswa, $status === Siswa::LULUS ? 'Lulus' : 'Keluar', $oleh);

            $siswa->status = $status;
            $siswa->tanggal_keluar = $tanggal;
            $siswa->keterangan_keluar = $keterangan === null || trim($keterangan) === '' ? null : trim($keterangan);
            $siswa->save();
        });
    }

    /**
     * Batalkan lulus atau keluar: siswa aktif lagi di kelas terakhirnya, di
     * semester kelas itu sekarang. Rapot yang sudah dikunci tetap dikunci.
     */
    public function aktifkan(Siswa $siswa): void
    {
        if ($siswa->isAktif()) {
            return;
        }

        DB::transaction(function () use ($siswa) {
            $siswa->status = Siswa::AKTIF;
            $siswa->tanggal_keluar = null;
            $siswa->keterangan_keluar = null;
            $siswa->save();

            RiwayatKelas::catatSekarang($siswa);
        });
    }

    /**
     * Isi semester berjalan siswa: jumlah nilai terisi dan apakah sudah ada
     * catatan wali atau absensi. Untuk peringatan di form.
     *
     * @return array{id_kuri: ?string, nilai_terisi: int, ada_catatan: bool}
     */
    public function isiSemesterBerjalan(Siswa $siswa): array
    {
        $idKuri = Kelas::whereKey($siswa->id_kelas)->value('id_kuri');

        return [
            'id_kuri' => $idKuri,
            'nilai_terisi' => $idKuri === null ? 0 : $this->nilaiTerisi($siswa->id_siswa, $idKuri),
            'ada_catatan' => $idKuri !== null && $this->adaCatatan($siswa->id_siswa, $idKuri),
        ];
    }

    private function tutupSemesterBerjalan(Siswa $siswa, string $alasan, ?string $oleh): void
    {
        $idKuri = Kelas::whereKey($siswa->id_kelas)->value('id_kuri');
        if ($idKuri === null) {
            return;
        }

        $riwayat = RiwayatKelas::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $idKuri)->first()
            ?? RiwayatKelas::catatSekarang($siswa);
        if ($riwayat === null) {
            return;
        }

        $kosong = ! $riwayat->terkunci()
            && $this->nilaiTerisi($siswa->id_siswa, $idKuri) === 0
            && ! $this->adaCatatan($siswa->id_siswa, $idKuri);
        $adaSemesterLain = RiwayatKelas::where('id_siswa', $siswa->id_siswa)->where('id_kuri', '!=', $idKuri)->exists();

        if ($kosong && $adaSemesterLain) {
            // Belum pernah dijalani: hapus semester ini dari riwayat siswa,
            // bersama baris nilai dan rapot yang semuanya masih kosong.
            Nilai::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $idKuri)->whereNull('nilai')->delete();
            Rapot::where('id_siswa', $siswa->id_siswa)->where('id_kuri', $idKuri)->get()
                ->filter(fn (Rapot $rapot) => $this->rapotKosong($rapot))
                ->each->delete();
            $riwayat->delete();

            return;
        }

        $riwayat->status = RiwayatKelas::SELESAI;
        if ($riwayat->terkunci()) {
            // Sudah dikunci sebelumnya: cukup ditandai selesai.
            $riwayat->save();

            return;
        }
        $this->kunci->kunci($riwayat, $oleh, $alasan);
    }

    private function nilaiTerisi(string $idSiswa, string $idKuri): int
    {
        return Nilai::where('id_siswa', $idSiswa)->where('id_kuri', $idKuri)->whereNotNull('nilai')->count();
    }

    private function adaCatatan(string $idSiswa, string $idKuri): bool
    {
        return Rapot::where('id_siswa', $idSiswa)->where('id_kuri', $idKuri)->get()
            ->contains(fn (Rapot $rapot) => ! $this->rapotKosong($rapot));
    }

    private function rapotKosong(Rapot $rapot): bool
    {
        return ($rapot->keterangan === null || trim((string) $rapot->keterangan) === '')
            && $rapot->sakit === null && $rapot->izin === null && $rapot->alpa === null
            && ($rapot->n_tik === null || trim((string) $rapot->n_tik) === '')
            && $rapot->kkm === null;
    }
}
