<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Cetak PDF (DomPDF). Tahun ajaran sengaja "2026/2027": dompdf v3 menolak
 * "/" di nama file, dan ini yang dulu membuat cetak rapot error.
 */
class CetakPdfTest extends TestCase
{
    public function test_siswa_cetak_rapot_sendiri(): void
    {
        $response = $this->actingAs($this->siswa, 'siswa')
            ->get('/siswa/rapot_cetak/'.self::KURIKULUM);

        $this->assertPdf($response, 'VII-A_Budi Santoso_Ganjil.pdf');
    }

    public function test_wali_kelas_cetak_rapot_siswa(): void
    {
        $response = $this->actingAs($this->wali, 'guru')
            ->get('/wali/cetak/'.self::NISN_2);

        $this->assertPdf($response, 'VII-A_Siti Aminah_Ganjil.pdf');
    }

    public function test_admin_cetak_rapot_dari_daftar_rapot(): void
    {
        $response = $this->actingAs($this->admin, 'user')
            ->get('/rapot/cetak/1');

        $this->assertPdf($response, 'Budi Santoso-2026-2027.pdf');
    }

    public function test_admin_cetak_absensi_kelas(): void
    {
        $response = $this->actingAs($this->admin, 'user')
            ->get('/kelas/absen/'.self::KELAS);

        $this->assertPdf($response, 'Absensi VII-A');
    }

    private function assertPdf(TestResponse $response, string $namaFile): void
    {
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString($namaFile, $response->headers->get('Content-Disposition'));
    }
}
