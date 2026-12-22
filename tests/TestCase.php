<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\SeedsSiakadData;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase, SeedsSiakadData;

    /**
     * Tes memakai SQLite in-memory (lihat phpunit.xml). Skemanya dibuat dari
     * migration di database/migrations (RefreshDatabase), lalu setiap tes
     * diisi data contoh yang sama.
     */
    protected string $folderFoto;

    protected function setUp(): void
    {
        parent::setUp();

        // Halaman dites tanpa membaca public/build/manifest.json, supaya tes
        // tidak bergantung pada hasil npm run build. Aset Vite yang sebenarnya
        // dites terpisah di Feature/AsetViteTest.
        $this->withoutVite();

        // Folder foto sementara, supaya tes tidak menulis ke storage/app/foto.
        $this->folderFoto = sys_get_temp_dir().'/siakad-foto-'.uniqid();
        config(['siakad.foto.folder' => $this->folderFoto]);

        // Jam tes dibekukan pukul 10.00 WIB (03.00 UTC) hari ini, supaya
        // tanggal UTC yang dipakai tes sama dengan tanggal sekolah. Tanpa ini
        // tes yang memakai today() gagal kalau dijalankan pukul 17.00-24.00 UTC
        // (sudah besok di WIB). Tes yang butuh jam lain memakai travelTo().
        $this->travelTo(now()->utc()->setTime(3, 0));

        $this->seedSiakadData();
    }

    /** Kunci authenticator pengelola tes (base32), lihat pengelolaBaru(). */
    protected const RAHASIA_DUA_LANGKAH = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    /**
     * Akun pengelola dengan verifikasi dua langkah sudah aktif, seperti
     * pengelola yang sudah memakai siakad. Pengelola tanpa verifikasi dua
     * langkah hanya bisa membuka Keamanan Akun (WajibDuaLangkah).
     */
    protected function pengelolaBaru(array $data = []): \App\Models\Pengelola
    {
        $pengelola = \App\Models\Pengelola::create($data + [
            'nama' => 'Ziyan',
            'email' => 'pengelola@siakad.test',
            'password' => \Illuminate\Support\Facades\Hash::make('rahasia-pengelola'),
        ]);
        $pengelola->forceFill([
            'dua_langkah_rahasia' => self::RAHASIA_DUA_LANGKAH,
            'dua_langkah_aktif_at' => now(),
        ])->save();

        return $pengelola;
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\File::deleteDirectory($this->folderFoto);

        parent::tearDown();
    }
}
