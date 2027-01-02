<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('anggaran:evaluasi')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->description('Evaluasi otomatis serapan anggaran Ormawa bulan ke-5 (peringatan) dan bulan ke-6 (pembekuan).');

Schedule::command('lpj:ingatkan')
    ->dailyAt('00:10')
    ->withoutOverlapping()
    ->description('Pengingat tenggat LPJ dan pemberitahuan LPJ terlambat.');
