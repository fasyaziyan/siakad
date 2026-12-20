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
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiakadData();
    }
}
