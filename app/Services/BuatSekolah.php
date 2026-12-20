<?php

namespace App\Services;

use App\Models\Sekolah;
use App\Support\PasswordAwal;
use App\Support\SekolahAktif;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Buat sekolah baru beserta akun admin pertamanya. Dipakai halaman pengelola
 * dan perintah siakad:sekolah-baru, jadi aturannya sama di keduanya.
 */
class BuatSekolah
{
    public const POLA_SLUG = '/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/';

    public const POLA_DOMAIN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

    /** Aturan slug, juga dipakai saat slug sekolah diubah. */
    public static function aturanSlug(?Sekolah $kecuali = null): array
    {
        return [
            'required', 'string', 'max:63', 'regex:'.self::POLA_SLUG,
            Rule::notIn(config('siakad.slug_terlarang', [])),
            Rule::unique('sekolah', 'slug')->ignore($kecuali),
        ];
    }

    /** Aturan domain sendiri (boleh kosong). */
    public static function aturanDomain(?Sekolah $kecuali = null): array
    {
        return [
            'nullable', 'string', 'max:253', 'regex:'.self::POLA_DOMAIN,
            Rule::notIn(array_filter([config('siakad.domain'), config('siakad.host_pengelola')])),
            Rule::unique('sekolah', 'domain')->ignore($kecuali),
        ];
    }

    public static function aturan(): array
    {
        return [
            'nama' => 'required|string|max:255',
            'slug' => self::aturanSlug(),
            'jenjang' => ['required', Rule::in(array_keys(Sekolah::JENJANG))],
            'naungan' => ['required', Rule::in(array_keys(Sekolah::NAUNGAN))],
            'admin_nama' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255',
        ];
    }

    public static function pesan(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka dan tanda minus (tidak di awal atau akhir).',
            'slug.unique' => 'Slug ini sudah dipakai sekolah lain.',
            'slug.not_in' => 'Slug ini disimpan untuk keperluan lain. Pilih slug lain.',
            'domain.regex' => 'Domain harus berupa nama domain saja, misalnya siakad.sekolahku.sch.id (tanpa http:// dan tanpa garis miring).',
            'domain.unique' => 'Domain ini sudah dipakai sekolah lain.',
            'domain.not_in' => 'Domain ini dipakai siakad sendiri.',
        ];
    }

    /**
     * @param  array{nama: string, slug: string, jenjang: string, naungan: string, admin_nama: string, admin_email: string}  $data  data yang sudah divalidasi
     * @return array{0: Sekolah, 1: User, 2: string} sekolah, admin, password awal admin
     */
    public function buat(array $data): array
    {
        $password = PasswordAwal::buat();

        [$sekolah, $admin] = DB::transaction(function () use ($data, $password) {
            $sekolah = Sekolah::create([
                'nama' => $data['nama'],
                'slug' => $data['slug'],
                'jenjang' => $data['jenjang'],
                'naungan' => $data['naungan'],
                'aktif' => true,
            ]);

            $admin = SekolahAktif::pakai($sekolah, function () use ($data, $password) {
                $admin = new User;
                $admin->name = $data['admin_nama'];
                $admin->email = $data['admin_email'];
                $admin->password = Hash::make($password);
                $admin->harus_ganti_password = true;
                $admin->save();

                return $admin;
            });

            return [$sekolah, $admin];
        });

        return [$sekolah, $admin, $password];
    }
}
