<?php

namespace App\Services;

use App\Models\AnggotaEkskul;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\Kurikulum;
use App\Models\LogKunciRapot;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\NilaiKokurikuler;
use App\Models\Rapot;
use App\Models\RiwayatKelas;
use App\Models\Siswa;
use App\Support\Penilaian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kunci rapot per siswa per semester, buka kunci oleh admin, dan tutup
 * semester untuk seluruh sekolah.
 *
 * Saat dikunci: label kelas, tingkat, wali dan semester di riwayat_kelas
 * dibekukan, nama mapel, NIP guru dan kriteria mapel disalin ke
 * detnilai.snapshot_*, dan kriteria bawaan sekolah disalin ke rapot.kkm. Setelah itu nilai dan catatan wali tidak bisa
 * diubah sampai admin membuka kuncinya.
 */
class KunciRapot
{
    /**
     * Semester yang sedang dipakai kelas (seharusnya hanya satu untuk seluruh
     * sekolah).
     *
     * @return Collection<int, string>
     */
    public function semesterAktif(): Collection
    {
        return Kelas::whereNotNull('id_kuri')->distinct()->orderBy('id_kuri')->pluck('id_kuri');
    }

    public function terkunci(string $idSiswa, ?string $idKuri): bool
    {
        return $idKuri !== null && RiwayatKelas::where('id_siswa', $idSiswa)
            ->where('id_kuri', $idKuri)
            ->whereNotNull('dikunci_at')
            ->exists();
    }

    /**
     * ID siswa yang rapotnya di semester ini sudah dikunci.
     *
     * @param  iterable<string>  $idSiswa
     * @return Collection<int, string>
     */
    public function siswaTerkunci(?string $idKuri, iterable $idSiswa): Collection
    {
        $idSiswa = collect($idSiswa)->values();
        if ($idKuri === null || $idSiswa->isEmpty()) {
            return collect();
        }

        $terkunci = RiwayatKelas::where('id_kuri', $idKuri)
            ->whereIn('id_siswa', $idSiswa)
            ->whereNotNull('dikunci_at')
            ->pluck('id_siswa')
            ->map(fn ($n) => mb_strtolower(rtrim((string) $n)))
            ->flip();

        // Dibandingkan seperti MySQL (tidak membedakan huruf besar/kecil).
        return $idSiswa->filter(fn ($n) => $terkunci->has(mb_strtolower(rtrim((string) $n))))->values();
    }

    /**
     * Kunci satu rapot. False kalau sudah terkunci.
     */
    public function kunci(RiwayatKelas $riwayat, ?string $oleh, ?string $alasan = null): bool
    {
        if ($riwayat->terkunci()) {
            return false;
        }

        DB::transaction(function () use ($riwayat, $oleh, $alasan) {
            $riwayat->bekukanLabel();
            $riwayat->dikunci_at = now();
            $riwayat->dikunci_oleh = $oleh;
            $riwayat->dibuka_at = null;
            $riwayat->save();

            $this->bekukanNilai($riwayat);

            LogKunciRapot::create([
                'id_siswa' => $riwayat->id_siswa, 'id_kuri' => $riwayat->id_kuri,
                'aksi' => LogKunciRapot::KUNCI, 'alasan' => $alasan, 'oleh' => $oleh,
            ]);
        });

        return true;
    }

    /**
     * Buka kunci satu rapot supaya bisa dikoreksi. Label dan salinan nama
     * mapel tetap; kriteria tetap yang lama.
     */
    public function buka(RiwayatKelas $riwayat, ?string $oleh, string $alasan): void
    {
        if (! $riwayat->terkunci()) {
            return;
        }

        DB::transaction(function () use ($riwayat, $oleh, $alasan) {
            $riwayat->dikunci_at = null;
            $riwayat->dikunci_oleh = null;
            $riwayat->dibuka_at = now();
            $riwayat->save();

            LogKunciRapot::create([
                'id_siswa' => $riwayat->id_siswa, 'id_kuri' => $riwayat->id_kuri,
                'aksi' => LogKunciRapot::BUKA, 'alasan' => $alasan, 'oleh' => $oleh,
            ]);
        });
    }

    /**
     * Salin nama mapel, NIP guru, kriteria mapel dan deskripsi capaian
     * otomatis ke baris nilai, dan
     * kriteria bawaan sekolah ke baris rapot itu. Yang sudah tersalin tidak
     * diubah. updated_at tidak ikut berubah.
     */
    public function bekukanNilai(RiwayatKelas $riwayat): void
    {
        $baris = Nilai::where('id_siswa', $riwayat->id_siswa)->where('id_kuri', $riwayat->id_kuri);
        // Aturan penilaian sekolah siswa itu: siakad:kunci-rapot jalan tanpa sekolah aktif.
        $penilaian = Penilaian::untukId($riwayat->sekolah_id);

        $idMapel = (clone $baris)->where(fn ($q) => $q->whereNull('snapshot_nama_mapel')->orWhereNull('snapshot_kriteria'))
            ->whereNotNull('id_mapel')->distinct()->pluck('id_mapel');
        foreach (Mapel::with('guru', 'mataPelajaran')->whereIn('id_mapel', $idMapel)->get() as $mapel) {
            $mapelIni = (clone $baris)->where('id_mapel', $mapel->id_mapel);
            // NIP guru yang tercatat (bukan ID internal), untuk riwayat.
            (clone $mapelIni)->whereNull('snapshot_nama_mapel')
                ->toBase()
                ->update(['snapshot_nama_mapel' => $mapel->nama_mapel, 'snapshot_nip_guru' => $mapel->guru?->nip]);
            (clone $mapelIni)->whereNull('snapshot_kriteria')
                ->toBase()
                ->update(['snapshot_kriteria' => $penilaian->kriteriaMapel($mapel->mataPelajaran?->kriteria)]);
        }

        // Deskripsi capaian otomatis dibekukan juga, supaya tujuan pembelajaran
        // yang diubah kemudian tidak mengubah rapor lama.
        $kriteria = (clone $baris)->whereNull('deskripsi')->whereNotNull('id_mapel')->toBase()
            ->pluck('snapshot_kriteria', 'id_mapel')->map(fn ($k) => (int) $k)->all();
        if ($kriteria !== []) {
            foreach (app(RincianNilai::class)->deskripsiSiswa($riwayat->id_siswa, $riwayat->id_kuri, $kriteria, $penilaian) as $idMapel => $deskripsi) {
                (clone $baris)->where('id_mapel', $idMapel)->whereNull('deskripsi')->toBase()->update(['deskripsi' => $deskripsi]);
            }
        }

        // Nama dan deskripsi otomatis kokurikuler juga.
        NilaiKokurikuler::with('kegiatan')->where('id_siswa', $riwayat->id_siswa)->where('id_kuri', $riwayat->id_kuri)
            ->where(fn ($q) => $q->whereNull('snapshot_nama')->orWhereNull('deskripsi'))->get()
            ->each(fn (NilaiKokurikuler $nilai) => $nilai->update([
                'snapshot_nama' => $nilai->snapshot_nama ?? $nilai->kegiatan?->nama,
                'deskripsi' => $nilai->deskripsi ?? Kokurikuler::deskripsiOtomatis(
                    array_intersect_key($nilai->capaian ?? [], array_flip($nilai->kegiatan?->dimensi ?? [])),
                ),
            ]));

        // Nama kegiatan ekstrakurikuler juga, supaya nama baru tidak mengubah rapor lama.
        AnggotaEkskul::where('id_siswa', $riwayat->id_siswa)->where('id_kuri', $riwayat->id_kuri)->whereNull('snapshot_nama')->get()
            ->each(fn (AnggotaEkskul $anggota) => $anggota->update(['snapshot_nama' => Ekstrakurikuler::withoutGlobalScopes()->whereKey($anggota->id_ekskul)->value('nama')]));

        $kunciRapot = ['id_siswa' => $riwayat->id_siswa, 'id_kuri' => $riwayat->id_kuri, 'id_kelas' => $riwayat->id_kelas];
        $adaRapot = Rapot::where($kunciRapot)->exists();
        if (! $adaRapot && ! (clone $baris)->where('id_kelas', $riwayat->id_kelas)->exists()) {
            // Tidak ada nilai dan catatan: tidak perlu baris rapot hanya untuk kriteria.
            return;
        }
        if (! $adaRapot) {
            Rapot::create($kunciRapot);
        }

        Rapot::where($kunciRapot)->whereNull('kkm')->toBase()->update(['kkm' => $penilaian->kriteria()]);
    }

    /**
     * Pesan kesalahan kalau semester tujuan tidak boleh dipakai, null kalau
     * boleh. Semester tujuan harus kurikulum yang belum punya nilai, supaya
     * nilai semester lama tidak tertimpa.
     */
    public function cekTujuan(?string $asal, ?string $tujuan): ?string
    {
        if ($tujuan === null || $tujuan === '' || ! Kurikulum::whereKey($tujuan)->exists()) {
            return 'Pilih semester tujuan.';
        }
        if (mb_strtolower($tujuan) === mb_strtolower((string) $asal)) {
            return 'Semester tujuan harus berbeda dari semester yang ditutup.';
        }
        if (Nilai::where('id_kuri', $tujuan)->whereNotNull('nilai')->exists()
            || RiwayatKelas::where('id_kuri', $tujuan)->whereNotNull('dikunci_at')->exists()) {
            return 'Semester tujuan sudah pernah dipakai dan punya nilai. Buat kurikulum baru di menu Kurikulum untuk semester berikutnya.';
        }

        return null;
    }

    /**
     * Tutup semester: kunci semua rapot semester asal, lalu pindahkan semua
     * kelas semester asal ke semester tujuan. Siswa tetap di kelasnya; riwayat
     * semester tujuan dicatat otomatis (lihat Kelas::booted).
     *
     * @return array{kelas: int, dikunci: int}
     */
    public function tutupSemester(?string $asal, ?string $tujuan, ?string $oleh): array
    {
        if ($asal === null || ! $this->semesterAktif()->contains($asal)) {
            throw ValidationException::withMessages(['asal' => 'Pilih semester yang sedang berjalan.']);
        }
        if ($pesan = $this->cekTujuan($asal, $tujuan)) {
            throw ValidationException::withMessages(['tujuan' => $pesan]);
        }

        return DB::transaction(function () use ($asal, $tujuan, $oleh) {
            $kelas = Kelas::where('id_kuri', $asal)->get();

            // Pastikan semua siswa tercatat di semester asal sebelum dikunci.
            Siswa::aktif()->whereIn('id_kelas', $kelas->pluck('id_kelas'))->get()
                ->each(fn (Siswa $siswa) => RiwayatKelas::catatSekarang($siswa));

            $dikunci = 0;
            RiwayatKelas::where('id_kuri', $asal)->whereNull('dikunci_at')->get()
                ->each(function (RiwayatKelas $riwayat) use ($oleh, &$dikunci) {
                    $dikunci += $this->kunci($riwayat, $oleh, 'Tutup semester') ? 1 : 0;
                });

            foreach ($kelas as $satu) {
                $satu->id_kuri = $tujuan;
                $satu->save();
            }

            return ['kelas' => $kelas->count(), 'dikunci' => $dikunci];
        });
    }
}
