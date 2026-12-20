<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Domain utama siakad
    |--------------------------------------------------------------------------
    |
    | Setiap sekolah dibuka di subdomainnya sendiri: {slug}.{domain}, misalnya
    | mtsalfajar.siakad.id. Kosongkan kalau siakad hanya dipakai satu sekolah.
    | Sekolah juga bisa punya domain sendiri (kolom sekolah.domain).
    |
    */

    'domain' => env('SIAKAD_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Sekolah bawaan
    |--------------------------------------------------------------------------
    |
    | Slug sekolah yang dibuka kalau alamat yang dipakai bukan subdomain atau
    | domain sekolah mana pun (misalnya alamat server lama sebelum ada
    | subdomain). Kalau kosong dan baru ada satu sekolah, sekolah itu yang
    | dibuka. Kalau kosong dan sudah ada beberapa sekolah, alamat seperti itu
    | membalas 404.
    |
    */

    'sekolah_bawaan' => env('SIAKAD_SEKOLAH_BAWAAN'),

];
