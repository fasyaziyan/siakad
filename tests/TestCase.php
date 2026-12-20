<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\BuildsSiakadSchema;
use Tests\Concerns\SeedsSiakadData;

abstract class TestCase extends BaseTestCase
{
    use BuildsSiakadSchema, SeedsSiakadData;

    /**
     * Tes memakai SQLite in-memory (lihat phpunit.xml). Setiap tes mendapat
     * aplikasi baru, jadi database-nya juga baru: skema dan data contoh
     * dibuat ulang di sini.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->buildSiakadSchema();
        $this->seedSiakadData();
    }
}
