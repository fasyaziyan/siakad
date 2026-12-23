<?php

namespace App\Services;

use App\Mail\NotifikasiOrtuMail;
use App\Models\Kelas;
use App\Models\Kurikulum;
use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\PushOrtu;
use App\Models\TagihanSiswa;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Support\AksesLulus;
use App\Support\ModulSekolah;
use App\Support\PengirimPush;
use App\Support\Rupiah;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Notifikasi untuk orang tua (modul notifikasi, butuh modul ortu).
 *
 * Kejadian di sekolah (rapor terbit, alpa, tagihan, pengumuman) membuat satu baris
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
        'alpa' => 'Anak alpa (tidak hadir tanpa keterangan)',
        'tagihan' => 'Tagihan baru dan jatuh tempo',
        'pengumuman' => 'Pengumuman sekolah',
    ];

    /** Pengingat tunggakan dikirim sekian hari setelah jatuh tempo. */
    public const HARI_LEWAT = [1, 7, 14, 30];

    /** Pengingat dikirim sekian hari sebelum jatuh tempo. */
    public const HARI_SEBELUM = 3;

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
            $punyaPush = PengirimPush::aktif()
                ? PushOrtu::whereIn('id_orang_tua', $ortu->keys()->all())->distinct()->pluck('id_orang_tua')->flip()
                : collect();

            $tampil = ($tampil ?? now())->copy()->utc()->toDateTimeString();
            $dibuat = now()->toDateTimeString();
            $baris = [];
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

                // Satu akun hanya sekali per kunci, walaupun anaknya beberapa.
                $baris[$akun->id.'|'.$data['kunci']] ??= [
                    'sekolah_id' => $sekolah->getKey(),
                    'id_orang_tua' => $akun->id,
                    'kunci' => $data['kunci'],
                    'id_siswa' => $anak->getKey(),
                    'jenis' => $jenis,
                    'judul' => mb_substr($data['judul'], 0, 150),
                    'isi' => mb_substr($data['isi'], 0, 500),
                    'tautan' => $data['tautan'] ?? null,
                    'tampil_pada' => $tampil,
                    'email_status' => $akun->pakaiEmail() ? Notifikasi::MENUNGGU : null,
                    'push_status' => $punyaPush->has($akun->id) ? Notifikasi::MENUNGGU : null,
                    'created_at' => $dibuat,
                    'updated_at' => $dibuat,
                ];
            }

            // Sekaligus per 200 baris: pengumuman untuk semua kelas bisa
            // sampai ke ratusan orang tua. Yang kuncinya sudah ada dilewati.
            $baru = 0;
            foreach (array_chunk(array_values($baris), 200) as $sebagian) {
                $baru += DB::table('notifikasi')->insertOrIgnore($sebagian);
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

    public static function kunciAlpa(string $idSiswa, CarbonInterface $tanggal): string
    {
        return 'alpa:'.$idSiswa.':'.$tanggal->toDateString();
    }

    /**
     * Presensi satu kelas satu tanggal disimpan. Siswa yang alpa: orang
     * tuanya diberi tahu setelah jeda. Siswa yang diubah dari alpa ke status
     * lain dalam jeda itu: notifikasinya ditarik. Presensi lebih lama dari
     * kemarin (diisi belakangan) tidak dikabarkan.
     *
     * @param  array<string, string>  $status  id_siswa => H, S, I atau A (yang disimpan saja)
     */
    public function presensiDisimpan(Kelas $kelas, CarbonInterface $tanggal, array $status): int
    {
        $sekolah = $kelas->sekolah ?? SekolahAktif::get();
        if ($sekolah === null || $status === []) {
            return 0;
        }

        $bukanAlpa = array_keys(array_filter($status, fn ($s) => $s !== Presensi::ALPA));
        $this->tarik($sekolah, array_map(fn ($id) => self::kunciAlpa((string) $id, $tanggal), $bukanAlpa));

        $alpa = array_keys(array_filter($status, fn ($s) => $s === Presensi::ALPA));
        if ($alpa === [] || ! $this->aktif($sekolah) || $tanggal->toDateString() < WaktuSekolah::hariIni($sekolah)->subDay()->toDateString()) {
            return 0;
        }

        $hari = CarbonImmutable::parse($tanggal->toDateString())->locale('id')->translatedFormat('l, j F Y');

        return SekolahAktif::pakai($sekolah, fn () => $this->kirim($sekolah, Siswa::whereIn('id_siswa', $alpa)->aktif()->get(), 'alpa', fn (Siswa $s) => [
            'kunci' => self::kunciAlpa((string) $s->getKey(), $tanggal),
            'judul' => $s->nama.' tercatat alpa',
            'isi' => $s->nama.' tercatat tidak hadir tanpa keterangan (alpa) pada '.$hari.'. Kalau ini keliru atau anak sedang sakit atau izin, hubungi wali kelasnya.',
            'tautan' => route('ortu.anak', $s, false),
        ], $this->setelahJeda()));
    }

    /** Presensi satu tanggal dihapus: tarik notifikasi alpa yang belum tampil. */
    public function presensiDihapus(Kelas $kelas, CarbonInterface $tanggal, array $idSiswa): int
    {
        $sekolah = $kelas->sekolah ?? SekolahAktif::get();
        if ($sekolah === null) {
            return 0;
        }

        return $this->tarik($sekolah, array_map(fn ($id) => self::kunciAlpa((string) $id, $tanggal), $idSiswa));
    }

    /**
     * Pengingat tagihan harian satu sekolah (modul keuangan). Satu
     * notifikasi per siswa per hari, berisi tagihan yang:
     * - baru terbit sejak kemarin dan sudah berlaku (bulannya sudah tiba),
     * - bulannya mulai hari ini (tanggal 1, tagihan bulanan yang diterbitkan
     *   jauh hari),
     * - jatuh tempo 3 hari lagi atau hari ini,
     * - lewat jatuh tempo 1, 7, 14 atau 30 hari.
     * Tagihan lunas, dibatalkan, atau tanpa sisa tidak diingatkan.
     */
    public function pengingatTagihan(Sekolah $sekolah, ?CarbonImmutable $hariIni = null): int
    {
        if (! $this->aktif($sekolah) || ! ModulSekolah::nyala('keuangan', $sekolah)) {
            return 0;
        }
        $hariIni ??= WaktuSekolah::hariIni($sekolah);
        $tanggal = $hariIni->toDateString();
        $awalBulan = $hariIni->startOfMonth()->toDateString();
        $kemarin = WaktuSekolah::sekarang($sekolah)->subDay()->utc();

        return SekolahAktif::pakai($sekolah, function () use ($sekolah, $hariIni, $tanggal, $awalBulan, $kemarin) {
            $jatuhTempo = array_merge(
                [$hariIni->addDays(self::HARI_SEBELUM)->toDateString(), $tanggal],
                array_map(fn ($h) => $hariIni->subDays($h)->toDateString(), self::HARI_LEWAT),
            );

            $tagihan = TagihanSiswa::terbuka()
                ->whereHas('siswa', fn ($q) => $q->aktif())
                // DATE(): SQLite menyimpan kolom date dari Eloquent dengan jamnya.
                ->where(function ($q) use ($jatuhTempo, $kemarin, $awalBulan, $hariIni) {
                    $q->whereRaw('DATE(tagihan_siswa.jatuh_tempo) IN ('.implode(',', array_fill(0, count($jatuhTempo), '?')).')', $jatuhTempo)
                        ->orWhere(fn ($q) => $q->where('tagihan_siswa.created_at', '>=', $kemarin)
                            ->where(fn ($q) => $q->whereNull('tagihan_siswa.bulan')->orWhereRaw('DATE(tagihan_siswa.bulan) <= ?', [$awalBulan])))
                        ->when($hariIni->day === 1, fn ($q) => $q->orWhereRaw('DATE(tagihan_siswa.bulan) = ?', [$awalBulan]));
                })
                ->with('siswa')->urut()->get()
                ->groupBy('id_siswa');

            $siswa = $tagihan->map(fn ($t) => $t->first()->siswa)->filter()->values();

            // Total untuk isi pengingat: semua tagihan yang sudah berlaku dan
            // belum lunas (bulannya sudah tiba atau tagihan sekali), ditambah
            // yang diingatkan hari ini. Dulu hanya yang diingatkan hari ini,
            // jadi tunggakan lama tidak ikut terhitung.
            $berjalan = TagihanSiswa::terbuka()
                ->whereIn('id_siswa', $tagihan->keys()->all())
                ->where(fn ($q) => $q->whereNull('bulan')->orWhereRaw('DATE(bulan) <= ?', [$awalBulan]))
                ->get()
                ->groupBy('id_siswa');
            $total = $tagihan->map(fn ($daftar, $id) => $daftar->concat($berjalan->get($id, collect()))
                ->unique('id')->sum(fn (TagihanSiswa $t) => $t->sisa()));

            return $this->kirim($sekolah, $siswa, 'tagihan', function (Siswa $s) use ($tagihan, $total, $hariIni, $tanggal) {
                $daftar = $tagihan->get((string) $s->getKey(), collect());
                if ($daftar->isEmpty()) {
                    return null;
                }
                $baris = $daftar->take(3)->map(fn (TagihanSiswa $t) => $t->nama.' '.Rupiah::format($t->sisa()).$this->keteranganTempo($t, $hariIni))->implode('; ');
                $lainnya = $daftar->count() > 3 ? ', dan '.($daftar->count() - 3).' tagihan lain' : '';
                $lewat = $daftar->contains(fn (TagihanSiswa $t) => $t->jatuh_tempo !== null && $t->jatuh_tempo->lt($hariIni));

                return [
                    'kunci' => 'tagihan:'.$s->getKey().':'.$tanggal,
                    'judul' => ($lewat ? 'Tagihan '.$s->nama.' lewat jatuh tempo' : 'Tagihan '.$s->nama),
                    'isi' => $baris.$lainnya.'. Total yang belum dibayar: '.Rupiah::format((int) $total->get((string) $s->getKey(), 0)).'.',
                    'tautan' => route('ortu.anak', $s, false),
                ];
            });
        });
    }

    public static function kunciPengumuman(Pengumuman $pengumuman): string
    {
        return 'pengumuman:'.$pengumuman->getKey();
    }

    /**
     * Pengumuman untuk orang tua ditulis: satu notifikasi per akun, juga
     * kalau anaknya beberapa. Yang mulai tampil hari ini muncul setelah
     * jeda; yang mulai nanti muncul pagi hari itu pada jam pengingat.
     * Pengumuman yang masa tampilnya sudah lewat tidak dikabarkan.
     */
    public function pengumumanTerbit(Pengumuman $pengumuman): int
    {
        $sekolah = SekolahAktif::get();
        if ($sekolah === null || ! $pengumuman->untuk_ortu || ! $this->aktif($sekolah) || ! ModulSekolah::nyala('pengumuman', $sekolah)) {
            return 0;
        }
        $hariIni = WaktuSekolah::hariIni($sekolah)->toDateString();
        if ($pengumuman->tampil_sampai !== null && $pengumuman->tampil_sampai->toDateString() < $hariIni) {
            return 0;
        }
        $mulai = $pengumuman->tampil_mulai->toDateString();
        $tampil = $mulai > $hariIni
            ? CarbonImmutable::parse($mulai, WaktuSekolah::zona($sekolah))->setTime((int) config('siakad.notifikasi.jam_pengingat', 7), 0)
            : $this->setelahJeda();
        $siswa = Siswa::aktif()->when($pengumuman->id_kelas, fn ($q, $kelas) => $q->where('id_kelas', $kelas))->get();

        return $this->kirim($sekolah, $siswa, 'pengumuman', fn () => [
            'kunci' => self::kunciPengumuman($pengumuman),
            'judul' => ($pengumuman->penting ? 'Penting: ' : '').$pengumuman->judul,
            'isi' => Str::limit(trim(preg_replace('/\s+/u', ' ', $pengumuman->isi)), 200),
            'tautan' => route('ortu.pengumuman', $pengumuman, false),
        ], $tampil);
    }

    /**
     * Pengumuman diubah. Notifikasi yang belum tampil dibuat ulang dengan isi
     * terbaru. Yang sudah tampil tidak dikirim lagi, supaya memperbaiki salah
     * ketik tidak mengganggu orang tua dua kali. Kalau sasaran, kelas atau
     * tanggal mulainya berubah ($sasaranBerubah), orang tua yang baru dituju
     * diberi tahu dan notifikasi yang tidak lagi dituju dihapus, karena
     * tautannya tidak bisa dibuka.
     */
    public function pengumumanDiubah(Pengumuman $pengumuman, bool $sasaranBerubah): int
    {
        $sekolah = SekolahAktif::get();
        if ($sekolah === null) {
            return 0;
        }
        $kunci = self::kunciPengumuman($pengumuman);
        $ditarik = $this->tarik($sekolah, [$kunci]);
        if ($ditarik === 0 && ! $sasaranBerubah) {
            return 0;
        }
        if ($sasaranBerubah) {
            $belumMulai = $pengumuman->tampil_mulai->toDateString() > WaktuSekolah::hariIni($sekolah)->toDateString();
            Notifikasi::where('kunci', $kunci)
                ->when($pengumuman->untuk_ortu && ! $belumMulai, fn ($q) => $q->whereNotIn('id_orang_tua', DB::table('orang_tua_siswa')
                    ->join('siswa', 'siswa.id_siswa', '=', 'orang_tua_siswa.id_siswa')
                    ->where('siswa.status', Siswa::AKTIF)
                    ->when($pengumuman->id_kelas, fn ($q, $kelas) => $q->where('siswa.id_kelas', $kelas))
                    ->select('orang_tua_siswa.id_orang_tua')))
                ->delete();
        }

        return $this->pengumumanTerbit($pengumuman);
    }

    /** Pengumuman dihapus: notifikasinya ikut dihapus, karena tautannya tidak bisa dibuka lagi. */
    public function pengumumanDihapus(Pengumuman $pengumuman): int
    {
        return Notifikasi::where('kunci', self::kunciPengumuman($pengumuman))->delete();
    }

    private function keteranganTempo(TagihanSiswa $t, CarbonImmutable $hariIni): string
    {
        if ($t->jatuh_tempo === null) {
            return '';
        }
        $tempo = CarbonImmutable::parse($t->jatuh_tempo->toDateString());
        $tanggal = $tempo->locale('id')->translatedFormat('j F Y');

        return match (true) {
            $tempo->equalTo($hariIni) => ', jatuh tempo hari ini',
            $tempo->lt($hariIni) => ', lewat jatuh tempo sejak '.$tanggal,
            default => ', jatuh tempo '.$tanggal,
        };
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

    /**
     * Kirim notifikasi HP (web push) yang menunggu, paling banyak $batas
     * notifikasi. HP yang langganannya sudah tidak berlaku dihapus.
     *
     * @return array{terkirim: int, gagal: int, dilewati: int}
     */
    public function kirimPush(int $batas): array
    {
        $hasil = ['terkirim' => 0, 'gagal' => 0, 'dilewati' => 0];
        if ($batas < 1 || ! PengirimPush::aktif()) {
            return $hasil;
        }
        $pengirim = app(PengirimPush::class);

        $antrean = Notifikasi::withoutGlobalScopes()->with(['orangTua' => fn ($q) => $q->withoutGlobalScopes(), 'sekolah'])
            ->where('push_status', Notifikasi::MENUNGGU)->where('tampil_pada', '<=', now())
            ->orderBy('tampil_pada')->orderBy('id')->limit($batas)->get();

        foreach ($antrean as $n) {
            $ortu = $n->orangTua;
            $langganan = $ortu === null ? collect() : PushOrtu::withoutGlobalScopes()->where('id_orang_tua', $ortu->id)->get();
            if ($ortu === null || ! $ortu->aktif || $langganan->isEmpty() || $n->sekolah === null || ! $this->aktif($n->sekolah)) {
                $n->forceFill(['push_status' => null])->save();
                $hasil['dilewati']++;

                continue;
            }

            $payload = SekolahAktif::pakai($n->sekolah, fn () => json_encode([
                'judul' => $n->judul,
                'isi' => $n->isi,
                'tautan' => $n->sekolah->url('/ortu/notifikasi/'.$n->id.'/buka'),
                'tag' => $n->kunci,
                'sekolah' => $n->sekolah->nama,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            try {
                $laporan = $pengirim->kirim($langganan, $payload);
            } catch (Throwable $e) {
                report($e);
                $laporan = $langganan->mapWithKeys(fn (PushOrtu $l) => [$l->id => PengirimPush::GAGAL])->all();
            }

            $kadaluarsa = array_keys(array_filter($laporan, fn ($h) => $h === PengirimPush::KADALUARSA));
            PushOrtu::withoutGlobalScopes()->whereKey($kadaluarsa)->delete();
            $terkirim = array_keys(array_filter($laporan, fn ($h) => $h === PengirimPush::TERKIRIM));
            PushOrtu::withoutGlobalScopes()->whereKey($terkirim)->update(['terakhir_dipakai_at' => now()]);

            $coba = $n->push_coba + 1;
            if ($terkirim !== []) {
                $n->forceFill(['push_status' => Notifikasi::TERKIRIM, 'push_pada' => now(), 'push_coba' => $coba])->save();
                $hasil['terkirim']++;
            } elseif (count($kadaluarsa) === $langganan->count()) {
                $n->forceFill(['push_status' => null, 'push_coba' => $coba])->save();
                $hasil['dilewati']++;
            } else {
                $n->forceFill([
                    'push_coba' => $coba,
                    'push_status' => $coba >= Notifikasi::BATAS_COBA ? Notifikasi::GAGAL : Notifikasi::MENUNGGU,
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
            'hp' => PushOrtu::distinct()->count('id_orang_tua'),
            'gagal' => Notifikasi::where('email_status', Notifikasi::GAGAL)->where('tampil_pada', '>=', now()->subDays(7))->count(),
        ]);
    }

    /** @return Collection<int, Notifikasi> */
    public function kotak(OrangTua $ortu, int $jumlah = 30): Collection
    {
        return $ortu->kotakNotifikasi()->tampil()->orderByDesc('tampil_pada')->orderByDesc('id')->limit($jumlah)->get();
    }
}
