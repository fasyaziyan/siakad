<?php

namespace Tests\Feature;

use App\Support\BarisExcel;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\StringCell;
use Tests\TestCase;

/**
 * Teks di file Excel yang diunduh admin (leger, daftar password) tidak
 * pernah jadi rumus. Dulu nama yang diawali "=" ditulis OpenSpout sebagai
 * rumus dan dijalankan Excel saat file dibuka.
 */
class EksporExcelAmanTest extends TestCase
{
    private const RUMUS = '=HYPERLINK("http://contoh.test","klik")';

    public function test_baris_excel_menulis_teks_sebagai_teks(): void
    {
        $sel = BarisExcel::dari([self::RUMUS, 'Budi', 80, null, ''])->cells;
        $this->assertInstanceOf(StringCell::class, $sel[0]);
        $this->assertSame(self::RUMUS, $sel[0]->getValue());
        $this->assertSame(80, $sel[2]->getValue());
    }

    public function test_nama_berawalan_sama_dengan_tidak_jadi_rumus_di_leger(): void
    {
        DB::table('siswa')->where('id_siswa', self::SISWA_1)->update(['nama' => self::RUMUS]);

        $response = $this->actingAs($this->admin, 'user')->get('/rapor-kelas/'.self::KELAS.'/leger')->assertOk();

        // Dibaca dari XML lembarnya: pembaca OpenSpout sendiri mengubah teks
        // yang diawali "=" menjadi FormulaCell, jadi tidak bisa dipakai di sini.
        $xml = $this->lembar($response->getFile()->getPathname());
        $this->assertStringNotContainsString('<f>', $xml);
        $this->assertStringContainsString('<t>'.htmlspecialchars(self::RUMUS, ENT_XML1 | ENT_QUOTES).'</t>', $xml);
    }

    private function lembar(string $file): string
    {
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($file) === true);
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        return $xml;
    }
}
