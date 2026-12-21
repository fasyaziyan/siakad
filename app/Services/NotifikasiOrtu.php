<?php

namespace App\Services;

use App\Mail\NotifikasiOrtuMail;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\AksesLulus;
use App\Support\ModulSekolah;
use App\Support\SekolahAktif;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Notifikasi untuk orang tua (modul notifikasi, butuh modul ortu).
 *
 * Kejadian di sekolah (misalnya rapor terbit) membuat satu baris
 * notifikasi per akun orang tua anak itu, dengan kunci supaya kejadian yang
 * sama tidak tercatat dua kali. Baris itu tampil di halaman orang tua, dan
 * kalau orang tua memakai email, siakad:kirim-notifikasi mengirimkannya
 * lewat email. Tidak ada queue worker: semuanya lewat tabel notifikasi dan
 * jadwal tiap menit.
 */
class NotifikasiOrtu
{
    public const JENIS = [
        'rapor' => 'Rapor terbit',
    ];

    /** Modul notifikasi dan modul akun orang tua sama-sama nyala. */
    public function aktif(?Sekolah $sekolah = null): bool
    {
        $modul = ModulSekolah::untuk($sekolah);

        return $modul->pakai('ortu') && $modul->pakai('notifikasi');
    }

    /**
     * Buat notifikasi untuk orang tua setiap siswa. $isi menerima siswa dan
     * mengembalikan ['kunci', 'judul', 'isi', 'tautan'] atau null untuk
     * melewati siswa itu. Akun orang tua yang nonaktif atau mematikan jenis
     * ini dilewati. Mengembalikan jumlah notifikasi baru.
     *
     * @param  iterable<Siswa>  $siswa
     * @param  Closure(Siswa): ?array{kunci: string, judul: string, isi: string, tautan: ?string}  $isi
     */
    public function kirim(Sekolah $sekolah, iterable $siswa, string $jenis, Closure $isi, ?CarbonInterface $tampil = null): int
    {
        if (! $this->aktif($sekolah)) {
            return 0;
        }

        return SekolahAktif::pakai($sekolah, function () use ($sekolah, $siswa, $jenis, $isi, $tampil) {
            $siswa = collect($siswa)->keyBy(fn (Siswa $s) => (string) $s->getKey());
            if ($siswa->isEmpty()) {
                return 0;
            }

            $tautan = DB::table('orang_tua_siswa')->whereIn('id_siswa', $siswa->keys()->all())->get(['id_orang_tua', 'id_siswa']);
            $ortu = OrangTua::whereIn('id', $tautan->pluck('id_orang_tua')->unique()->all())->where('aktif', true)->get()->keyBy('id');

            $baru = 0;
            foreach ($tautan as $t) {
                $akun = $ortu->get($t->id_orang_tua);
                $anak = $siswa->get((string) $t->id_siswa);
                if ($akun === null || $anak === null || ! $akun->mau($jenis)) {
                    continue;
                }
                $data = $isi($anak);
                if ($data === null) {
                    continue;
                }

                $notifikasi = Notifikasi::firstOrCreate(
                    ['id_orang_tua' => $akun->id, 'kunci' => $data['kunci']],
                    [
                        'sekolah_id' => $sekolah->getKey(),
                        'id_siswa' => $anak->getKey(),
                        'jenis' => $jenis,
                        'judul' => mb_substr($data['judul'], 0, 150),
                        'isi' => mb_substr($data['isi'], 0, 500),
                        'tautan' => $data['tautan'] ?? null,
                        'tampil_pada' => $tampil ?? now(),
                        'email_status' => $akun->pakaiEmail() ? Notifikasi::MENUNGGU : null,
                    ],
                );
                $baru += $notifikasi->wasRecentlyCreated ? 1 : 0;
            }

            return $baru;
        });
    }

    /**
     * Tarik notifikasi yang belum tampil (masih dalam jeda tunda_menit),
     * misalnya rapor yang penerbitannya dibatalkan. Yang sudah tampil atau
     * terkirim dibiarkan. Mengembalikan jumlah yang ditarik.
     *
     * @param  list<string>  $kunci
     */
    public function tarik(Sekolah $sekolah, array $kunci): int
    {
        if ($kunci === []) {
            return 0;
        }

        return Notifikasi::withoutGlobalScopes()->where('sekolah_id', $sekolah->getKey())
            ->whereIn('kunci', $kunci)->where('tampil_pada', '>', now())->delete();
    }

    /** Waktu tampil notifikasi kejadian yang masih bisa dibatalkan (rapor, alpa). */
    public function setelahJeda(): CarbonInterface
    {
        return now()->addMinutes(max(0, (int) config('siakad.notifikasi.tunda_menit', 15)));
    }

    public static function kunciRapor(string $idKuri, string $idSiswa): string
    {
        return 'rapor:'.$idKuri.':'.$idSiswa;
    }

    /** Rapor satu kelas satu semester baru diterbitkan. */
    public function raporTerbit(Kelas $kelas, string $idKuri): int
    {
        $sekolah = $kelas->sekolah ?? SekolahAktif::get();
        if ($sekolah === null || ! $this->aktif($sekolah)) {
            return 0;
        }
        $kurikulum = Kurikulum::find($idKuri);
        $semester = trim('semester '.strtolower((string) $kurikulum?->semester).' '.$kurikulum?->tahun_ajaran);
        $siswa = app(RaporKelas::class)->siswa($kelas, $idKuri)
            ->filter(fn (Siswa $s) => $s->isAktif() || AksesLulus::berlaku($s));

        return $this->kirim($sekolah, $siswa, 'rapor', fn (Siswa $s) => [
            'kunci' => self::kunciRapor($idKuri, (string) $s->getKey()),
            'judul' => 'Rapor '.$s->nama.' sudah terbit',
            'isi' => 'Rapor '.$semester.' untuk '.$s->nama.' sudah bisa dibuka dan dicetak di siakad.',
            'tautan' => route('ortu.rapor', [$s, $idKuri], false),
        ], $this->setelahJeda());
    }

    /** Penerbitan rapor dibatalkan: tarik notifikasinya kalau belum tampil. */
    public function raporDibatalkan(Kelas $kelas, string $idKuri): int
    {
        $sekolah = $kelas->sekolah ?? SekolahAktif::get();
        if ($sekolah === null) {
            return 0;
        }
        $kunci = app(RaporKelas::class)->siswa($kelas, $idKuri)
            ->map(fn (Siswa $s) => self::kunciRapor($idKuri, (string) $s->getKey()))->all();

        return $this->tarik($sekolah, $kunci);
    }

    /** Jumlah notifikasi yang belum dibaca orang tua ini. */
    public function belumDibaca(OrangTua $ortu): int
    {
        return $ortu->kotakNotifikasi()->belumDibaca()->count();
    }

    /**
     * Kirim email notifikasi yang menunggu, paling banyak $batas. Dipanggil
     * siakad:kirim-notifikasi tiap menit untuk semua sekolah.
     *
     * @return array{terkirim: int, gagal: int, dilewati: int}
     */
    public function kirimEmail(int $batas): array
    {
        $hasil = ['terkirim' => 0, 'gagal' => 0, 'dilewati' => 0];
        if ($batas < 1) {
            return $hasil;
        }

        $antrean = Notifikasi::withoutGlobalScopes()->with(['orangTua' => fn ($q) => $q->withoutGlobalScopes(), 'sekolah'])
            ->where('email_status', Notifikasi::MENUNGGU)->where('tampil_pada', '<=', now())
            ->orderBy('tampil_pada')->orderBy('id')->limit($batas)->get();

        foreach ($antrean as $n) {
            $ortu = $n->orangTua;
            if ($ortu === null || ! $ortu->aktif || ! $ortu->pakaiEmail() || $n->sekolah === null || ! $this->aktif($n->sekolah)) {
                $n->forceFill(['email_status' => null])->save();
                $hasil['dilewati']++;

                continue;
            }

            try {
                SekolahAktif::pakai($n->sekolah, fn () => Mail::to($ortu->email)->send(new NotifikasiOrtuMail($n, $n->sekolah)));
                $n->forceFill(['email_status' => Notifikasi::TERKIRIM, 'email_pada' => now(), 'email_coba' => $n->email_coba + 1])->save();
                $hasil['terkirim']++;
            } catch (Throwable $e) {
                report($e);
                $coba = $n->email_coba + 1;
                $n->forceFill([
                    'email_coba' => $coba,
                    'email_status' => $coba >= Notifikasi::BATAS_COBA ? Notifikasi::GAGAL : Notifikasi::MENUNGGU,
                ])->save();
                $hasil['gagal']++;
            }
        }

        return $hasil;
    }

    /** Ringkasan untuk halaman modul admin. */
    public function ringkasan(Sekolah $sekolah): array
    {
        return SekolahAktif::pakai($sekolah, fn () => [
            'ortu' => OrangTua::where('aktif', true)->count(),
            'email' => OrangTua::where('aktif', true)->whereNotNull('email_terkonfirmasi_pada')->count(),
            'gagal' => Notifikasi::where('email_status', Notifikasi::GAGAL)->where('tampil_pada', '>=', now()->subDays(7))->count(),
        ]);
    }

    /** @return Collection<int, Notifikasi> */
    public function kotak(OrangTua $ortu, int $jumlah = 30): Collection
    {
        return $ortu->kotakNotifikasi()->tampil()->orderByDesc('tampil_pada')->orderByDesc('id')->limit($jumlah)->get();
    }
}
