<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Sinkron stok produk dari Accurate Online (gudang di admin > Pengaturan Toko).
|   php artisan accurate:sync-stock          sinkron sekarang
|   php artisan accurate:sync-stock --if-due hanya bila sudah waktunya (dipakai penjadwal)
| Penjadwal Laravel harus berjalan: "php artisan schedule:work" atau Task Scheduler / cron
| yang menjalankan "php artisan schedule:run" setiap menit.
*/
Artisan::command('accurate:sync-stock {--if-due : Hanya jalan bila interval sinkron otomatis sudah lewat}', function (App\Services\Accurate $accurate, App\Services\AccurateStockSync $sync) {
    if (! $accurate->configured()) {
        $this->error('API token & signature secret Accurate belum diisi (admin > Pengaturan Toko).');

        return 1;
    }
    if ($this->option('if-due') && ! $sync->due()) {
        return 0;
    }

    $r = $sync->sync();
    $this->info("Gudang {$r['warehouse']}: {$r['updated']} produk tersinkron, {$r['failed']} gagal.");
    foreach ($r['changes'] as $c) {
        $this->line("  {$c['sku']} {$c['name']}: {$c['before']} -> {$c['stock']} (Accurate {$c['accurate']}, pesanan belum dikirim {$c['reserved']})");
    }
    foreach ($r['errors'] as $e) {
        $this->warn('  '.$e);
    }

    return $r['failed'] && ! $r['updated'] ? 1 : 0;
})->purpose('Sinkron stok produk dari Accurate Online');

Illuminate\Support\Facades\Schedule::command('accurate:sync-stock --if-due')->everyMinute()->withoutOverlapping(10);
