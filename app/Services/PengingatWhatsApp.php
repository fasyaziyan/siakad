<?php

namespace App\Services;

use App\Models\LogAkses;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Support\NomorHp;
use App\Support\Rupiah;
use App\Support\SekolahAktif;
use App\Support\WaktuSekolah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pengingat tagihan lewat WhatsApp milik admin atau bendahara sendiri:
 * tautan wa.me ke nomor orang tua dengan pesan yang sudah terisi. Siakad
 * tidak mengirim apa pun dan tidak memakai layanan berbayar; petugas membaca
 * pesannya di WhatsApp, boleh mengubahnya, lalu menekan kirim.
 */
class PengingatWhatsApp
{
    /** Paling banyak sekian tagihan ditulis satu per satu di pesan. */
    private const MAKS_BARIS = 6;

    /**
     * Status pengingat siswa yang punya tagihan harus dibayar (yang lain
     * tidak ada di hasilnya).
     *
     * @param  Collection<int, Siswa>  $siswa
     * @return Collection<string, object{nomor: ?string, terakhir: ?CarbonImmutable}>
     */
    public function status(Collection $siswa): Collection
    {
        $tagihan = $this->tagihan($siswa->pluck('id_siswa')->all());
        $siswa = $siswa->filter(fn (Siswa $s) => $tagihan->has($s->getKey()));
        $nomor = $this->nomor($siswa);
        $terakhir = LogAkses::where('aksi', LogAkses::PENGINGAT_WA)->where('subjek_tipe', 'siswa')
            ->whereIn('subjek_id', $siswa->pluck('id_siswa')->all())
            ->selectRaw('subjek_id, MAX(created_at) AS terakhir')->groupBy('subjek_id')->toBase()->pluck('terakhir', 'subjek_id');

        return $siswa->mapWithKeys(fn (Siswa $s) => [$s->getKey() => (object) [
            'nomor' => $nomor->get($s->getKey()),
            'terakhir' => $terakhir->has($s->getKey())
                ? CarbonImmutable::parse($terakhir->get($s->getKey()), 'UTC')->setTimezone(WaktuSekolah::zona())
                : null,
        ]]);
    }

    /** Tautan wa.me berisi pesan pengingat, atau null kalau tidak ada tagihan atau nomornya. */
    public function tautan(Siswa $siswa): ?string
    {
        $tagihan = $this->tagihan([$siswa->getKey()])->get($siswa->getKey());
        $nomor = NomorHp::internasional($this->nomor(collect([$siswa]))->get($siswa->getKey()));
        if ($tagihan === null || $nomor === null) {
            return null;
        }

        // Nomor di sekolah demo karangan dan bisa saja milik orang lain, jadi
        // WhatsApp dibuka tanpa nomor: penggunanya memilih sendiri penerimanya.
        if (SekolahAktif::get()?->pengaturan['demo'] ?? false) {
            $nomor = '';
        }

        return 'https://wa.me/'.$nomor.'?text='.rawurlencode($this->pesan($siswa, $tagihan));
    }

    /** @param  Collection<int, TagihanSiswa>  $tagihan */
    private function pesan(Siswa $siswa, Collection $tagihan): string
    {
        $kelas = trim($siswa->kelas?->tingkat?->nama_tingkat.' '.$siswa->kelas?->nama_kelas);
        $baris = $tagihan->take(self::MAKS_BARIS)->map(fn (TagihanSiswa $t) => '- '.$t->nama.': '.Rupiah::format($t->sisa())
            .($t->jatuh_tempo ? ' (jatuh tempo '.$t->jatuh_tempo->format('d-m-Y').')' : ''));
        if ($tagihan->count() > self::MAKS_BARIS) {
            $baris->push('- dan '.($tagihan->count() - self::MAKS_BARIS).' tagihan lain');
        }

        return implode("\n", [
            'Yth. Bapak/Ibu orang tua atau wali '.$siswa->nama.($kelas !== '' && $siswa->isAktif() ? ' ('.$kelas.')' : '').',',
            '',
            'Kami dari '.SekolahAktif::get()?->nama.' mengingatkan tagihan yang belum dibayar:',
            ...$baris->all(),
            '',
            'Jumlah: '.Rupiah::format((int) $tagihan->sum(fn (TagihanSiswa $t) => $t->sisa())),
            '',
            'Kalau sudah membayar, mohon abaikan pesan ini atau kirim bukti pembayarannya. Terima kasih.',
        ]);
    }

    /**
     * Tagihan yang sudah berlaku dan belum lunas: tagihan sekali, atau
     * bulanan yang bulannya sudah tiba.
     *
     * @param  list<string>  $idSiswa
     * @return Collection<string, Collection<int, TagihanSiswa>>
     */
    private function tagihan(array $idSiswa): Collection
    {
        return TagihanSiswa::terbuka()->whereIn('id_siswa', $idSiswa)
            ->where(fn ($q) => $q->whereNull('bulan')->orWhereRaw('DATE(bulan) <= ?', [WaktuSekolah::hariIni()->startOfMonth()->toDateString()]))
            ->urut()->get()->groupBy('id_siswa');
    }

    /**
     * Nomor HP orang tua tiap siswa: dari data siswa, atau dari akun orang
     * tuanya yang aktif.
     *
     * @param  Collection<int, Siswa>  $siswa
     * @return Collection<string, ?string>
     */
    private function nomor(Collection $siswa): Collection
    {
        $tautan = DB::table('orang_tua_siswa')->whereIn('id_siswa', $siswa->pluck('id_siswa')->all())->orderBy('id_orang_tua')->get(['id_orang_tua', 'id_siswa']);
        $akun = OrangTua::whereIn('id', $tautan->pluck('id_orang_tua'))->where('aktif', true)->pluck('telepon', 'id');

        return $siswa->mapWithKeys(fn (Siswa $s) => [$s->getKey() => NomorHp::normalkan($s->telepon_ortu)
            ?? $tautan->where('id_siswa', $s->getKey())->map(fn ($t) => NomorHp::normalkan($akun->get($t->id_orang_tua)))->filter()->first()]);
    }
}
