<?php

/*
 * Proxy yang dipercaya (Cloudflare, load balancer, nginx di depan nginx).
 *
 * Kalau siakad berjalan di belakang proxy yang memutus HTTPS, Laravel hanya
 * melihat koneksi http dari proxy. Tanpa daftar ini, link dan action form
 * memakai http://, IP di log akses dan pembatas login adalah IP proxy.
 *
 * Isi SIAKAD_PROXY_TEPERCAYA dengan IP proxy dipisah koma (misalnya
 * "10.0.0.5,10.0.0.6" atau rentang "10.0.0.0/8"), atau "*" untuk
 * mempercayai alamat mana pun yang langsung menghubungi server. Pakai "*"
 * hanya kalau server tidak bisa dibuka langsung tanpa lewat proxy.
 * Kosong: tidak ada proxy yang dipercaya (server dibuka langsung).
 *
 * Dibaca oleh Illuminate\Http\Middleware\TrustProxies.
 */
return [
    'proxies' => env('SIAKAD_PROXY_TEPERCAYA') ?: null,
];
