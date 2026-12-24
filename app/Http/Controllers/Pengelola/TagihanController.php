<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\LogPengelola;
use App\Models\Sekolah;
use App\Models\Tagihan;
use App\Support\Paket;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Langganan dan tagihan manual di halaman pengelola: atur paket dan masa
 * langganan sekolah, buat tagihan, tandai lunas (memperpanjang langganan
 * sampai akhir periode tagihan) atau batal. Semua dicatat di log pengelola.
 */
class TagihanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $status = array_key_exists((string) $status, Tagihan::STATUS) ? $status : null;

        return view('pengelola.tagihan', [
            'tagihan' => Tagihan::with('sekolah')
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(50)->withQueryString(),
            'status' => $status,
            'belum' => Tagihan::where('status', Tagihan::BELUM)->sum('nominal'),
            'lunasTahunIni' => Tagihan::where('status', Tagihan::LUNAS)->whereYear('dibayar_pada', now()->year)->sum('nominal'),
        ]);
    }

    public function langganan(Request $request, Sekolah $sekolah)
    {
        $data = $request->validate([
            // Teks bebas lama boleh dikirim ulang selama belum diganti.
            'paket' => ['nullable', 'string', Rule::in(array_filter([...array_keys(Paket::NAMA), $sekolah->paket]))],
            'langganan_sampai' => 'nullable|date',
        ], [], ['langganan_sampai' => 'berlaku sampai']);

        $sekolah->fill($data);
        $berubah = $sekolah->getDirty();
        $sekolah->save();

        if ($berubah !== []) {
            LogPengelola::catat(LogPengelola::UBAH_LANGGANAN, $sekolah, ['keterangan' => $this->ringkas($sekolah)]);
        }

        return redirect()->route('pengelola.sekolah.show', $sekolah)->with('success', 'Langganan disimpan.');
    }

    public function store(Request $request, Sekolah $sekolah)
    {
        $data = $request->validate([
            'keterangan' => 'required|string|max:255',
            'nominal' => 'required|integer|min:0|max:1000000000000',
            'periode_mulai' => 'nullable|date|required_with:periode_sampai',
            'periode_sampai' => 'nullable|date|after_or_equal:periode_mulai|required_with:periode_mulai',
            'jatuh_tempo' => 'nullable|date',
            'catatan' => 'nullable|string|max:255',
        ], [], [
            'nominal' => 'jumlah',
            'periode_mulai' => 'awal periode',
            'periode_sampai' => 'akhir periode',
        ]);

        $tagihan = DB::transaction(function () use ($data, $sekolah) {
            $tagihan = new Tagihan($data + ['sekolah_id' => $sekolah->getKey(), 'nama_sekolah' => $sekolah->nama]);
            $tagihan->nomor = Tagihan::nomorBaru();
            $tagihan->status = Tagihan::BELUM;
            $tagihan->save();

            return $tagihan;
        });

        LogPengelola::catat(LogPengelola::BUAT_TAGIHAN, $sekolah, ['keterangan' => $tagihan->nomor.' '.$tagihan->rupiah()]);

        return redirect()->route('pengelola.sekolah.show', $sekolah)->with('success', "Tagihan {$tagihan->nomor} dibuat.");
    }

    public function lunas(Request $request, Tagihan $tagihan)
    {
        abort_unless($tagihan->status === Tagihan::BELUM, 422, 'Tagihan ini sudah lunas atau dibatalkan.');

        $data = $request->validate([
            'dibayar_pada' => 'required|date|before_or_equal:today',
            'cara_bayar' => 'required|string|max:50',
            'perpanjang' => 'nullable|boolean',
        ], [], ['dibayar_pada' => 'tanggal bayar', 'cara_bayar' => 'cara bayar']);

        $sekolah = $tagihan->sekolah;
        $diperpanjang = null;

        DB::transaction(function () use ($tagihan, $data, $sekolah, $request, &$diperpanjang) {
            $tagihan->forceFill([
                'status' => Tagihan::LUNAS,
                'dibayar_pada' => $data['dibayar_pada'],
                'cara_bayar' => $data['cara_bayar'],
            ])->save();

            // Perpanjang sampai akhir periode tagihan, tidak pernah memendekkan.
            if ($sekolah && $tagihan->periode_sampai && $request->boolean('perpanjang', true)) {
                $sekarang = $sekolah->langganan_sampai ? Carbon::parse($sekolah->langganan_sampai) : null;
                if ($sekarang === null || $tagihan->periode_sampai->gt($sekarang)) {
                    $sekolah->langganan_sampai = $tagihan->periode_sampai;
                    $sekolah->save();
                    $diperpanjang = $tagihan->periode_sampai;
                }
            }
        });

        LogPengelola::catat(LogPengelola::TAGIHAN_LUNAS, $sekolah, [
            'keterangan' => $tagihan->nomor.' '.$tagihan->rupiah().' ('.$tagihan->cara_bayar.')'
                .($diperpanjang ? ', langganan sampai '.$diperpanjang->format('d-m-Y') : ''),
        ]);

        return back()->with('success', "Tagihan {$tagihan->nomor} lunas."
            .($diperpanjang ? ' Langganan diperpanjang sampai '.$diperpanjang->translatedFormat('j F Y').'.' : ''));
    }

    public function batal(Request $request, Tagihan $tagihan)
    {
        abort_unless($tagihan->status === Tagihan::BELUM, 422, 'Hanya tagihan yang belum dibayar yang bisa dibatalkan.');

        $data = $request->validate(['alasan' => 'nullable|string|max:255']);
        $tagihan->forceFill(['status' => Tagihan::BATAL, 'catatan' => $data['alasan'] ?? $tagihan->catatan])->save();

        LogPengelola::catat(LogPengelola::TAGIHAN_BATAL, $tagihan->sekolah, ['keterangan' => $tagihan->nomor, 'alasan' => $data['alasan'] ?? null]);

        return back()->with('success', "Tagihan {$tagihan->nomor} dibatalkan.");
    }

    public function cetak(Tagihan $tagihan)
    {
        return view('tagihan.cetak', ['tagihan' => $tagihan, 'penagih' => config('siakad.penagih')]);
    }

    private function ringkas(Sekolah $sekolah): string
    {
        return 'Paket: '.(Paket::nama($sekolah->paket) ?? '-').', sampai: '.($sekolah->langganan_sampai?->format('d-m-Y') ?? 'tanpa batas');
    }
}
