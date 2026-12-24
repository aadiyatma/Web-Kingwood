<?php

namespace App\Providers;

use App\Services\RoomCatalog;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
        $this->app->singleton(RoomCatalog::class);
    }

    public function boot(): void
    {
        // Zona waktu hotel (Yogyakarta). Dipakai untuk batas bayar VA & validasi tanggal.
        $tz = config('kingwood.timezone', 'Asia/Jakarta');
        config(['app.timezone' => $tz]);
        date_default_timezone_set($tz);
    }
}
