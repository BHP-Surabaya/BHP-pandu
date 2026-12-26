<?php

use App\Services\WorkingDaySlaService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pnbp:sync-overdue', function () {
    $count = WorkingDaySlaService::syncOverdueBendaharaVouchers();
    $this->info("Berhasil menyinkronkan {$count} voucher PNBP lewat tenggat 14 hari kalender.");
})->purpose('Otomatis menandai voucher PNBP lewat 14 hari kalender Bendahara sebagai dianggap bayar dan diteruskan ke KASI');

Schedule::call(static function (): void {
    WorkingDaySlaService::syncOverdueBendaharaVouchers();
})->hourly();
