<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tenggat LPJ
    |--------------------------------------------------------------------------
    |
    | LPJ harus diserahkan paling lambat sekian hari setelah tanggal kegiatan
    | atau tanggal dana cair, dipilih yang paling akhir. Pengingat dikirim
    | beberapa hari sebelum tenggat. Sesuaikan dengan aturan kampus.
    |
    */

    'tenggat_lpj_hari' => (int) env('LPJ_TENGGAT_HARI', 14),

    'pengingat_lpj_hari' => (int) env('LPJ_PENGINGAT_HARI', 3),

];
