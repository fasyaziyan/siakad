<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\DataTables;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Utilities\Request as DataTablesRequest;

/**
 * DataTables server-side yang paging, pencarian dan urutannya dikerjakan
 * di database. Dulu semua endpoint memakai `Model::...->get()` lalu
 * `DataTables::of($data)`, jadi seluruh tabel diambil ke memori setiap kali
 * halaman tabel dibuka, dicari atau diurutkan.
 *
 * Cara mencari dan mengurutkan sengaja meniru engine collection yang dipakai
 * sebelumnya, supaya hasil di layar tetap sama:
 * - Kata kunci dipecah per spasi; setiap kata harus ada di salah satu kolom
 *   yang bisa dicari (tanpa membedakan huruf besar/kecil, `%` dan `_`
 *   dicari apa adanya).
 * - Urutan yang diklik pengguna dipakai lebih dulu, lalu urutan bawaan
 *   endpoint sebagai pemecah seri (dulu: sort collection yang stabil).
 * - Teks diurutkan tanpa membedakan huruf besar/kecil, per byte.
 *
 * Hanya kolom yang terdaftar di $kolom yang bisa dicari dan diurutkan, jadi
 * nama kolom dari request tidak pernah masuk ke SQL.
 */
final class DataTablesSql
{
    /**
     * @param  array<string, string|QueryBuilder>  $kolom  Nama kolom DataTables (`columns[i][name]`, atau `data`
     *                                                    kalau name kosong) => kolom SQL berawalan tabel, atau
     *                                                    subquery yang mengembalikan satu nilai (untuk kolom relasi).
     * @param  list<string>  $urutanAwal  Urutan bawaan (asc), diakhiri primary key supaya paging selalu stabil.
     */
    public static function eloquent(Builder $query, array $kolom, array $urutanAwal): EloquentDataTable
    {
        return app(DataTables::class)->eloquent($query)
            ->filter(fn (Builder $query) => self::cari($query, $kolom))
            ->order(fn (Builder $query) => self::urutkan($query, $kolom, $urutanAwal));
    }

    /**
     * Kolom daftar siswa (menu Siswa dan menu Rapot admin).
     *
     * @return array<string, string|QueryBuilder>
     */
    public static function kolomSiswa(): array
    {
        return [
            'nama' => 'siswa.nama',
            'jenis_kelamin' => 'siswa.jenis_kelamin',
            'kelas.tingkat.nama_tingkat' => self::tingkatKelas('siswa.id_kelas'),
        ];
    }

    /**
     * Subquery nama tingkat dari kelas yang id-nya ada di $kolomIdKelas.
     */
    public static function tingkatKelas(string $kolomIdKelas): QueryBuilder
    {
        return DB::table('kelas')
            ->join('tingkat', 'tingkat.id_tingkat', '=', 'kelas.id_tingkat')
            ->whereColumn('kelas.id_kelas', $kolomIdKelas)
            ->select('tingkat.nama_tingkat');
    }

    /**
     * Subquery nama guru yang ID-nya ada di $kolomGuru.
     */
    public static function namaGuru(string $kolomGuru): QueryBuilder
    {
        return DB::table('guru')->whereColumn('guru.id_guru', $kolomGuru)->select('guru.nama_guru');
    }

    /**
     * @param  array<string, string|QueryBuilder>  $kolom
     */
    private static function cari(Builder $query, array $kolom): void
    {
        $request = self::request();
        $keyword = $request->keyword();

        if ($keyword === '') {
            return;
        }

        $dicari = collect($request->searchableColumnIndex())
            ->map(fn (int $i) => $request->columnName($i))
            ->filter(fn (?string $nama) => $nama !== null && isset($kolom[$nama]))
            ->unique()
            ->values();

        foreach (explode(' ', $keyword) as $kata) {
            if (trim($kata) === '') {
                continue;
            }

            if ($dicari->isEmpty()) {
                $query->whereRaw('1 = 0');

                return;
            }

            $pola = '%'.self::escapeLike(Str::lower($kata)).'%';

            $query->where(function (Builder $query) use ($dicari, $kolom, $pola) {
                foreach ($dicari as $nama) {
                    [$sql, $bindings] = self::ekspresi($query, $kolom[$nama]);
                    $query->orWhereRaw("LOWER($sql) LIKE ? ESCAPE '!'", [...$bindings, $pola]);
                }
            });
        }
    }

    /**
     * @param  array<string, string|QueryBuilder>  $kolom
     * @param  list<string>  $urutanAwal
     */
    private static function urutkan(Builder $query, array $kolom, array $urutanAwal): void
    {
        $request = self::request();

        foreach ($request->orderableColumns() as $urut) {
            $nama = $request->columnName((int) $urut['column']);

            if ($nama === null || ! isset($kolom[$nama])) {
                continue;
            }

            [$sql, $bindings] = self::ekspresi($query, $kolom[$nama]);
            $arah = $urut['direction'] === 'asc' ? 'asc' : 'desc';
            $query->orderByRaw(self::teksUrut($query, $sql).' '.$arah, $bindings);
        }

        foreach ($urutanAwal as $kolomAwal) {
            $query->orderBy($kolomAwal);
        }
    }

    /**
     * Ekspresi untuk ORDER BY: huruf kecil lalu dibandingkan per byte, seperti
     * strnatcasecmp pada engine collection (kecuali angka di tengah teks).
     */
    private static function teksUrut(Builder $query, string $sql): string
    {
        return match ($query->getConnection()->getDriverName()) {
            'mysql', 'mariadb' => "CAST(LOWER($sql) AS BINARY)",
            default => "LOWER($sql)",
        };
    }

    /**
     * @return array{0: string, 1: array<int, mixed>}
     */
    private static function ekspresi(Builder $query, string|QueryBuilder $kolom): array
    {
        if ($kolom instanceof QueryBuilder) {
            return ['('.$kolom->toSql().')', $kolom->getBindings()];
        }

        return [$query->getQuery()->getGrammar()->wrap($kolom), []];
    }

    private static function escapeLike(string $kata): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kata);
    }

    private static function request(): DataTablesRequest
    {
        return app('datatables.request');
    }
}
