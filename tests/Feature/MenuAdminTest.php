<?php

namespace Tests\Feature;

use App\Support\MenuPengaturan;
use App\Support\ModulSekolah;
use App\Support\SekolahAktif;
use Tests\TestCase;

/** Menu samping admin menurut pekerjaan, dan halaman Pengaturan. */
class MenuAdminTest extends TestCase
{
    private function modul(bool $nyala): void
    {
        ModulSekolah::simpan(SekolahAktif::get() ?? $this->sekolah, array_map(fn () => $nyala, ModulSekolah::MODUL));
    }

    public function test_menu_samping_admin(): void
    {
        $this->modul(false);
        $this->actingAs($this->admin, 'user')->get('/pengaturan')->assertOk()
            ->assertSeeInOrder(['Dashboard', 'Siswa &amp; kelas', 'Guru &amp; pelajaran', 'Penugasan Mengajar', 'Nilai &amp; rapor', 'Jadwal Input Nilai', 'Akhir Semester', 'Pengaturan'], false)
            ->assertDontSee('Data master')->assertDontSee('Tunggakan')->assertDontSee('Jenis Tagihan')->assertDontSee('Akun Orang Tua');

        $this->modul(true);
        $this->actingAs($this->admin, 'user')->get('/pengaturan')->assertOk()
            ->assertSeeInOrder(['Presensi Harian', 'Pengumuman', 'Akun Orang Tua', 'Tunggakan &amp; Siswa', 'Tabungan'], false)
            ->assertSee('Jenis Tagihan');
    }

    public function test_semua_halaman_pengaturan_terbuka_dan_menandai_menunya(): void
    {
        $this->modul(true);
        foreach (collect(MenuPengaturan::kelompok())->flatten(1) as [$label, , $route]) {
            $html = $this->actingAs($this->admin, 'user')->get(route($route))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/href="[^"]*\/pengaturan"\s+class="menu-active"/', $html, $label);
        }
    }

    public function test_impor_excel_dari_halaman_siswa_dan_guru(): void
    {
        foreach (['/siswa', '/guru'] as $halaman) {
            $this->actingAs($this->admin, 'user')->get($halaman)->assertOk()->assertSee('Impor Excel')->assertSee(route('impor.index'));
        }
    }
}
