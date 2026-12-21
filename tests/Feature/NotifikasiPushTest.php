<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\PenerbitanRapor;
use App\Models\PushOrtu;
use App\Support\ModulSekolah;
use App\Support\PengirimPush;
use App\Support\SekolahAktif;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Notifikasi HP orang tua (web push) dengan pengirim tiruan. */
class NotifikasiPushTest extends TestCase
{
    private OrangTua $ibu;

    /** Pengirim tiruan: mencatat kiriman dan membalas sesuai $balasan per endpoint. */
    private object $pengirim;

    protected function setUp(): void
    {
        parent::setUp();
        PenerbitanRapor::query()->delete();
        config(['siakad.notifikasi.push' => ['publik' => 'kunci-publik-uji', 'rahasia' => 'kunci-rahasia-uji', 'kontak' => 'mailto:uji@example.com', 'per_menit' => 200]]);
        ModulSekolah::simpan($this->sekolah, ['ortu' => true, 'notifikasi' => true]);

        $this->ibu = new OrangTua(['nama' => 'Ibu Budi', 'telepon' => '081234567890', 'password' => Hash::make(self::PASSWORD), 'aktif' => true]);
        $this->ibu->harus_ganti_password = false;
        $this->ibu->save();
        $this->ibu->anak()->sync([self::SISWA_1]);

        $this->pengirim = new class extends PengirimPush
        {
            public array $kiriman = [];

            public array $balasan = [];

            public function kirim(iterable $langganan, string $payload): array
            {
                $hasil = [];
                foreach ($langganan as $l) {
                    $this->kiriman[] = ['endpoint' => $l->endpoint, 'payload' => json_decode($payload, true)];
                    $hasil[$l->id] = $this->balasan[$l->endpoint] ?? self::TERKIRIM;
                }

                return $hasil;
            }
        };
        $this->app->instance(PengirimPush::class, $this->pengirim);
    }

    private function langganan(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc')
    {
        return $this->actingAs($this->ibu, 'ortu')->postJson('/ortu/notifikasi/push', [
            'endpoint' => $endpoint, 'keys' => ['p256dh' => 'BPublik', 'auth' => 'rahasia'],
        ]);
    }

    private function terbitkan(): void
    {
        $this->actingAs($this->admin, 'user')->post('/penerbitan-rapor/terbitkan', ['id_kelas' => self::KELAS, 'id_kuri' => self::KURIKULUM, 'tanggal' => '2026-12-20']);
        auth()->guard('user')->logout();
    }

    private function kirimSemua(): void
    {
        SekolahAktif::set(null);
        $this->artisan('siakad:kirim-notifikasi')->assertSuccessful();
    }

    public function test_hp_menyalakan_dan_mematikan_notifikasi(): void
    {
        $this->actingAs($this->ibu, 'ortu')->get('/ortu/notifikasi')->assertOk()
            ->assertSee('data-push-ortu', false)->assertSee('kunci-publik-uji')->assertDontSee('kunci-rahasia-uji');
        $this->get('/ortu')->assertSee('/ortu/manifest.webmanifest', false);

        $this->langganan()->assertOk()->assertJson(['jumlah' => 1]);
        $this->langganan()->assertOk()->assertJson(['jumlah' => 1]);
        $this->langganan('http://tidak-aman.example.com/x')->assertUnprocessable();
        $this->assertSame(1, PushOrtu::count());

        $this->postJson('/ortu/notifikasi/push/hapus', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertOk()->assertJson(['jumlah' => 0]);
        $this->assertSame(0, PushOrtu::count());

        // HP dipakai bergantian: langganan pindah ke akun yang terakhir menyalakan.
        $this->langganan();
        $ayah = OrangTua::forceCreate(['nama' => 'Ayah Siti', 'telepon' => '081234567891', 'password' => Hash::make(self::PASSWORD), 'aktif' => true, 'harus_ganti_password' => false]);
        $this->actingAs($ayah, 'ortu')->postJson('/ortu/notifikasi/push', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'B2', 'auth' => 'r2']])->assertOk();
        $this->assertSame([$ayah->id], PushOrtu::pluck('id_orang_tua')->all());

        $this->actingAs($ayah, 'ortu')->post('/ortu/notifikasi/push/hapus-semua')->assertRedirect('/ortu/notifikasi');
        $this->assertSame(0, PushOrtu::count());
    }

    public function test_manifest_tanpa_login(): void
    {
        $this->get('/ortu/manifest.webmanifest')->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('start_url', '/ortu')->assertJsonPath('display', 'standalone');

        ModulSekolah::simpan($this->sekolah, ['notifikasi' => false]);
        $this->get('/ortu/manifest.webmanifest')->assertNotFound();
    }

    public function test_notifikasi_dikirim_ke_hp_setelah_jeda(): void
    {
        $this->langganan();
        $this->langganan('https://web.push.apple.com/hp-kedua');
        $this->terbitkan();
        $n = $this->ibu->kotakNotifikasi()->first();
        $this->assertSame(Notifikasi::MENUNGGU, $n->push_status);

        $this->kirimSemua();
        $this->assertSame([], $this->pengirim->kiriman);

        $this->travel(20)->minutes();
        $this->kirimSemua();
        $this->assertCount(2, $this->pengirim->kiriman);
        $payload = $this->pengirim->kiriman[0]['payload'];
        $this->assertStringContainsString('Budi', $payload['judul']);
        $this->assertStringEndsWith('/ortu/notifikasi/'.$n->id.'/buka', $payload['tautan']);
        $this->assertSame(Notifikasi::TERKIRIM, $n->fresh()->push_status);
        $this->assertNotNull(PushOrtu::first()->terakhir_dipakai_at);

        $this->kirimSemua();
        $this->assertCount(2, $this->pengirim->kiriman);
    }

    public function test_hp_yang_kadaluarsa_dihapus_dan_gagal_dicoba_ulang(): void
    {
        $this->langganan('https://fcm.googleapis.com/fcm/send/lama');
        $this->langganan('https://fcm.googleapis.com/fcm/send/rusak');
        $this->pengirim->balasan = [
            'https://fcm.googleapis.com/fcm/send/lama' => PengirimPush::KADALUARSA,
            'https://fcm.googleapis.com/fcm/send/rusak' => PengirimPush::GAGAL,
        ];
        $this->terbitkan();
        $this->travel(20)->minutes();

        $this->kirimSemua();
        $this->assertSame(['https://fcm.googleapis.com/fcm/send/rusak'], PushOrtu::pluck('endpoint')->all());
        $n = $this->ibu->kotakNotifikasi()->first();
        $this->assertSame(Notifikasi::MENUNGGU, $n->push_status);

        $this->kirimSemua();
        $this->kirimSemua();
        $this->assertSame(Notifikasi::GAGAL, $n->fresh()->push_status);
    }

    public function test_tanpa_kunci_push_tidak_ada_notifikasi_hp(): void
    {
        $this->langganan();
        config(['siakad.notifikasi.push.rahasia' => null]);
        $this->assertFalse(PengirimPush::aktif());

        $this->terbitkan();
        $this->assertNull($this->ibu->kotakNotifikasi()->first()->push_status);
        $this->actingAs($this->ibu, 'ortu')->get('/ortu/notifikasi')->assertDontSee('data-push-ortu', false);
        $this->postJson('/ortu/notifikasi/push', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/x', 'keys' => ['p256dh' => 'B', 'auth' => 'r']])->assertNotFound();

        config(['siakad.notifikasi.push.rahasia' => 'ada', 'siakad.notifikasi.push.kontak' => 'http://localhost']);
        $this->assertFalse(PengirimPush::aktif());
    }

    public function test_pengirim_sungguhan_mengenkripsi_payload(): void
    {
        // Kunci VAPID dan kunci HP tiruan yang valid; layanan push tidak dihubungi
        // karena endpoint ke alamat lokal yang tertutup, jadi hasilnya gagal.
        $vapid = \Minishlink\WebPush\VAPID::createVapidKeys();
        config(['siakad.notifikasi.push.publik' => $vapid['publicKey'], 'siakad.notifikasi.push.rahasia' => $vapid['privateKey']]);
        $hp = \Minishlink\WebPush\VAPID::createVapidKeys();
        $langganan = new PushOrtu(['endpoint' => 'https://127.0.0.1:1/push', 'p256dh' => $hp['publicKey'], 'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=')]);
        $langganan->id = 99;

        $hasil = (new PengirimPush())->kirim([$langganan], '{"judul":"Uji"}');
        $this->assertSame([99 => PengirimPush::GAGAL], $hasil);
    }
}
