<?php

namespace App\Services;

use App\Models\OrangTua;
use App\Models\Siswa;
use App\Support\NomorHp;
use App\Support\PasswordAwal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Akun orang tua dari data siswa: satu akun per nomor HP orang tua
 * (siswa.telepon_ortu), jadi kakak beradik dengan nomor yang sama tertaut ke
 * satu akun. Akun baru mendapat password acak yang wajib diganti saat login
 * pertama.
 */
class AkunOrangTua
{
    /**
     * Ringkasan sebelum dibuat: berapa akun baru, berapa anak yang ditautkan
     * ke akun yang sudah ada, dan siswa yang nomor HP orang tuanya kosong
     * atau tidak dikenal.
     *
     * @return array{baru: int, tautan: int, tanpa_nomor: \Illuminate\Support\Collection<int, Siswa>}
     */
    public function ringkasan(): array
    {
        [$kelompok, $tanpaNomor] = $this->kelompokkan();
        $ada = OrangTua::whereIn('telepon', $kelompok->keys())->with('anak:id_siswa')->get()->keyBy('telepon');
        $baru = 0;
        $tautan = 0;
        foreach ($kelompok as $telepon => $siswa) {
            $akun = $ada->get($telepon);
            if ($akun === null) {
                $baru++;
                $tautan += $siswa->count();
            } else {
                $tautan += $siswa->pluck('id_siswa')->diff($akun->anak->pluck('id_siswa'))->count();
            }
        }

        return ['baru' => $baru, 'tautan' => $tautan, 'tanpa_nomor' => $tanpaNomor];
    }

    /**
     * Buat akun untuk nomor yang belum punya akun dan tautkan semua anaknya.
     *
     * @return list<array{nama: string, login: string, anak: string, password: string}>  akun baru dengan password awalnya
     */
    public function buatDariSiswa(): array
    {
        [$kelompok] = $this->kelompokkan();
        $baru = [];

        DB::transaction(function () use ($kelompok, &$baru) {
            $ada = OrangTua::whereIn('telepon', $kelompok->keys())->get()->keyBy('telepon');
            foreach ($kelompok as $telepon => $siswa) {
                $akun = $ada->get($telepon);
                if ($akun === null) {
                    $password = PasswordAwal::buat();
                    $akun = new OrangTua([
                        'nama' => $this->namaOrangTua($siswa->first()),
                        'telepon' => $telepon,
                        'password' => Hash::make($password),
                        'aktif' => true,
                    ]);
                    $akun->harus_ganti_password = true;
                    $akun->save();
                    $baru[] = [
                        'nama' => $akun->nama,
                        'login' => $telepon,
                        'anak' => $siswa->map(fn (Siswa $s) => $s->nama)->join(', '),
                        'password' => $password,
                    ];
                }
                $akun->anak()->syncWithoutDetaching($siswa->pluck('id_siswa')->all());
            }
        });

        return $baru;
    }

    /** Password baru untuk satu akun; yang lama tidak berlaku lagi. */
    public function resetPassword(OrangTua $akun): string
    {
        $password = PasswordAwal::buat();
        $akun->password = Hash::make($password);
        $akun->harus_ganti_password = true;
        $akun->setRememberToken(Str::random(60));
        $akun->save();

        return $password;
    }

    /** @param  list<array{nama: string, login: string, anak: string, password: string}>  $akun */
    public function tulisPassword(array $akun, string $path): void
    {
        $writer = new Writer();
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setColumnWidthForRange(28, 1, 4);
        $writer->addRow(Row::fromValuesWithStyle(['Nama', 'Anak', 'Login (nomor HP)', 'Password awal'], new Style(fontBold: true)));
        $teks = new Style(format: '@');
        foreach ($akun as $a) {
            $writer->addRow(Row::fromValuesWithStyle([$a['nama'], $a['anak'], $a['login'], $a['password']], $teks));
        }
        $writer->close();
    }

    /**
     * Siswa aktif dikelompokkan per nomor HP orang tua yang sudah dibakukan,
     * dan siswa yang nomornya kosong atau tidak dikenal.
     *
     * @return array{0: \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, Siswa>>, 1: \Illuminate\Support\Collection<int, Siswa>}
     */
    private function kelompokkan(): array
    {
        $siswa = Siswa::aktif()->with('kelas.tingkat')->orderBy('nama')->get(['id_siswa', 'nama', 'nama_ayah', 'nama_ibu', 'telepon_ortu', 'id_kelas', 'sekolah_id']);
        [$punya, $tanpa] = $siswa->partition(fn (Siswa $s) => NomorHp::normalkan($s->telepon_ortu) !== null);

        return [$punya->groupBy(fn (Siswa $s) => NomorHp::normalkan($s->telepon_ortu)), $tanpa->values()];
    }

    private function namaOrangTua(Siswa $siswa): string
    {
        $nama = trim((string) ($siswa->nama_ibu ?: $siswa->nama_ayah));

        return $nama !== '' ? $nama : 'Orang tua '.$siswa->nama;
    }
}
