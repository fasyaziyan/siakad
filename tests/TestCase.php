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

        $this->seedSiakadData();
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Facades\File::deleteDirectory($this->folderFoto);

        parent::tearDown();
    }
}
