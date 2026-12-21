<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Header Keamanan HTTP
    |--------------------------------------------------------------------------
    |
    | Middleware App\Http\Middleware\SecurityHeaders menambahkan header
    | pengaman pada semua respons web. Matikan hanya untuk debugging, mis.
    | SECURITY_HEADERS_ENABLED=false.
    |
    */

    'headers_enabled' => (bool) env('SECURITY_HEADERS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Proxy Tepercaya (Reverse Proxy / Load Balancer)
    |--------------------------------------------------------------------------
    |
    | Bila aplikasi berada di belakang Nginx, Cloudflare, atau load balancer,
    | alamat IP klien dan skema HTTPS hanya terbaca benar jika proxy tersebut
    | didaftarkan di sini. Tanpa ini, request()->ip() berisi alamat proxy untuk
    | SEMUA pengguna, sehingga pembatas login per-IP menghitung seluruh kampus
    | sebagai satu sumber dan HSTS tidak pernah terkirim.
    |
    | Isi dengan daftar IP/CIDR dipisah koma (mis. "127.0.0.1,10.0.0.0/8"),
    | atau "*" bila server hanya dapat dijangkau lewat proxy. Kosong = tidak
    | ada proxy yang dipercaya (bawaan, aman untuk akses langsung tanpa proxy).
    |
    */

    'trusted_proxies' => (string) env('TRUSTED_PROXIES', ''),

    /*
    |--------------------------------------------------------------------------
    | Strict-Transport-Security (HSTS)
    |--------------------------------------------------------------------------
    |
    | Hanya dikirim pada permintaan HTTPS. Isi 0 untuk menonaktifkan. Bila
    | aplikasi berada di balik reverse proxy yang menghentikan TLS, atur HSTS
    | di web server atau daftarkan proxy tepercaya agar isSecure() bernilai true.
    |
    */

    'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),

    /*
    |--------------------------------------------------------------------------
    | Content-Security-Policy
    |--------------------------------------------------------------------------
    |
    | Hanya dikirim pada respons HTML (bukan PDF/gambar) dan dilewati saat
    | Vite dev server berjalan. Kosongkan (SECURITY_CSP=) untuk mematikan.
    |
    | CATATAN: 'unsafe-inline' pada script-src masih diperlukan karena view
    | memakai <script> dan atribut onclick inline. Kebijakan ini membatasi
    | sumber muat, framing, dan tujuan form, tetapi BUKAN pengganti escaping
    | output. Mengetatkannya (nonce + menghapus handler inline) adalah
    | pekerjaan lanjutan.
    |
    */

    'csp' => env('SECURITY_CSP', implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline'",
        "style-src 'self' 'unsafe-inline'",
        "img-src 'self' data: blob:",
        "font-src 'self' data:",
        "connect-src 'self'",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'self'",
    ])),

];
