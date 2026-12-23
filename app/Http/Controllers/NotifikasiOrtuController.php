<?php

namespace App\Http\Controllers;

use App\Mail\KonfirmasiEmailOrtuMail;
use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\PushOrtu;
use App\Services\NotifikasiOrtu;
use App\Support\PengirimPush;
use App\Support\SekolahAktif;
use App\Support\TampilanSekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Kotak notifikasi dan pengaturan notifikasi orang tua (modul notifikasi).
 *
 * Email diisi orang tua sendiri dan baru dipakai setelah dikonfirmasi lewat
 * tautan bertanda tangan yang dikirim ke email itu, supaya notifikasi tidak
 * terkirim ke alamat yang salah ketik.
 */
class NotifikasiOrtuController extends Controller
{
    public function __construct(private readonly NotifikasiOrtu $layanan)
    {
    }

    public function index()
    {
        $ortu = $this->ortu();
        $notifikasi = $this->layanan->kotak($ortu, 50);
        $jenis = NotifikasiOrtu::JENIS;
        $emailTersedia = (bool) config('siakad.notifikasi.email');
        $pushTersedia = PengirimPush::aktif();
        $kunciPush = $pushTersedia ? config('siakad.notifikasi.push.publik') : null;
        $jumlahHp = $pushTersedia ? PushOrtu::where('id_orang_tua', $ortu->id)->count() : 0;

        return view('ortu.notifikasi', compact('ortu', 'notifikasi', 'jenis', 'emailTersedia', 'pushTersedia', 'kunciPush', 'jumlahHp'));
    }

    /** Buka tautan notifikasi dan tandai sudah dibaca. */
    public function buka(Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->id_orang_tua === $this->ortu()->id && $notifikasi->tampil_pada <= now(), 404);
        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->forceFill(['dibaca_pada' => now()])->save();
        }

        return redirect($notifikasi->tautan ?: route('ortu.notifikasi.index'));
    }

    public function bacaSemua()
    {
        $this->ortu()->kotakNotifikasi()->belumDibaca()->update(['dibaca_pada' => now()]);

        return redirect()->route('ortu.notifikasi.index')->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function simpan(Request $request)
    {
        $ortu = $this->ortu();
        $emailTersedia = (bool) config('siakad.notifikasi.email');
        $data = $request->validate([
            'jenis' => 'array',
            'jenis.*' => 'boolean',
            'pakai_email' => 'boolean',
            'email' => $emailTersedia ? 'nullable|email:rfc|max:150' : 'prohibited',
        ], [
            'email.email' => 'Alamat email tidak valid.',
            'email.max' => 'Alamat email terlalu panjang.',
            'email.prohibited' => 'Sekolah belum menyediakan notifikasi email.',
        ]);

        $pilihan = $ortu->notifikasi ?? [];
        foreach (array_keys(NotifikasiOrtu::JENIS) as $jenis) {
            $pilihan['jenis'][$jenis] = (bool) ($data['jenis'][$jenis] ?? false);
        }
        $pilihan['email'] = $request->boolean('pakai_email');
        $ortu->notifikasi = $pilihan;

        $pesan = 'Pengaturan notifikasi disimpan.';
        if ($emailTersedia) {
            $email = trim(mb_strtolower((string) ($data['email'] ?? '')));
            $email = $email === '' ? null : $email;
            if ($email !== $ortu->email) {
                $ortu->email = $email;
                $ortu->email_terkonfirmasi_pada = null;
                if ($email !== null) {
                    $pesan = $this->kirimKonfirmasi($ortu)
                        ? 'Pengaturan disimpan. Buka email '.$email.' dan tekan tautan konfirmasi dalam 3 hari supaya notifikasi juga dikirim ke sana.'
                        : 'Pengaturan disimpan, tetapi email konfirmasi gagal dikirim. Coba kirim ulang nanti.';
                }
            }
        }
        $ortu->save();

        return redirect()->route('ortu.notifikasi.index')->with('success', $pesan);
    }

    public function kirimUlang()
    {
        $ortu = $this->ortu();
        abort_unless(config('siakad.notifikasi.email') && $ortu->email !== null && $ortu->email_terkonfirmasi_pada === null, 404);

        return redirect()->route('ortu.notifikasi.index')->with(
            ...($this->kirimKonfirmasi($ortu)
                ? ['success', 'Email konfirmasi dikirim ulang ke '.$ortu->email.'.']
                : ['error', 'Email konfirmasi gagal dikirim. Coba lagi nanti.'])
        );
    }

    /**
     * HP atau browser ini menyalakan notifikasi (web push). Langganan yang
     * sama dari akun lain (HP dipakai bergantian) dipindah ke akun ini.
     */
    public function simpanPush(Request $request)
    {
        abort_unless(PengirimPush::aktif(), 404);
        $data = $request->validate([
            'endpoint' => 'required|string|url:https|max:2000',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:255',
        ]);
        $ortu = $this->ortu();

        $langganan = PushOrtu::withoutGlobalScopes()->firstOrNew(['endpoint_hash' => PushOrtu::hash($data['endpoint'])]);
        $langganan->forceFill([
            'sekolah_id' => $ortu->sekolah_id,
            'id_orang_tua' => $ortu->id,
            'endpoint' => $data['endpoint'],
            'p256dh' => $data['keys']['p256dh'],
            'auth' => $data['keys']['auth'],
            'perangkat' => mb_substr((string) $request->userAgent(), 0, 150),
        ])->save();

        return response()->json(['pesan' => 'Notifikasi di HP ini sudah nyala.', 'jumlah' => PushOrtu::where('id_orang_tua', $ortu->id)->count()]);
    }

    /** HP atau browser ini mematikan notifikasi. */
    public function hapusPush(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|string|max:2000']);
        PushOrtu::where('id_orang_tua', $this->ortu()->id)->where('endpoint_hash', PushOrtu::hash($data['endpoint']))->delete();

        return response()->json(['pesan' => 'Notifikasi di HP ini dimatikan.', 'jumlah' => PushOrtu::where('id_orang_tua', $this->ortu()->id)->count()]);
    }

    /** Matikan notifikasi di semua HP akun ini (misalnya HP hilang). */
    public function hapusSemuaPush()
    {
        PushOrtu::where('id_orang_tua', $this->ortu()->id)->delete();

        return redirect()->route('ortu.notifikasi.index')->with('success', 'Notifikasi dimatikan di semua HP.');
    }

    /**
     * Manifest aplikasi web untuk halaman orang tua, supaya bisa ditambahkan
     * ke layar utama HP (wajib di iPhone untuk notifikasi). Tanpa login,
     * karena browser mengambilnya tanpa cookie; isinya hanya nama sekolah.
     */
    public function manifest()
    {
        $sekolah = SekolahAktif::get();

        return response()->json([
            'name' => 'Siakad '.$sekolah?->nama,
            'short_name' => 'Siakad',
            'start_url' => '/ortu',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => TampilanSekolah::untuk($sekolah)->warnaUtama(),
            'lang' => 'id',
            'icons' => [
                ['src' => asset('images/ikon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('images/ikon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Tautan dari email konfirmasi. Tidak perlu login: tanda tangan tautan
     * dan hash email membuktikan tautan ini dikirim ke email yang tersimpan.
     */
    public function konfirmasi(Request $request, string $orangTua, string $hash)
    {
        $ortu = OrangTua::find($orangTua);
        abort_unless($ortu !== null && $ortu->email !== null && hash_equals(sha1($ortu->email), $hash), 404);

        if ($ortu->email_terkonfirmasi_pada === null) {
            $ortu->forceFill(['email_terkonfirmasi_pada' => now()])->save();
        }

        return redirect(Auth::guard('ortu')->id() === $ortu->id ? route('ortu.notifikasi.index') : '/')
            ->with('success', 'Email '.$ortu->email.' sudah dikonfirmasi. Notifikasi juga akan dikirim ke email ini.');
    }

    private function kirimKonfirmasi(OrangTua $ortu): bool
    {
        $tautan = URL::temporarySignedRoute('ortu.notifikasi.konfirmasi', now()->addDays(3), [
            'orangTua' => $ortu->id, 'hash' => sha1((string) $ortu->email),
        ]);

        try {
            Mail::to($ortu->email)->send(new KonfirmasiEmailOrtuMail($tautan, SekolahAktif::get()));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function ortu(): OrangTua
    {
        return Auth::guard('ortu')->user();
    }
}
