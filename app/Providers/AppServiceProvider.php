<?php

namespace App\Providers;

use App\Http\Middleware\VerifikasiHakAkses;
use App\Models\AkunPengguna;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Entity AkunPengguna menggantikan User bawaan.
        config(['auth.providers.users.model' => AkunPengguna::class]);

        Route::aliasMiddleware('uc', VerifikasiHakAkses::class);

        // [ASUMSI - PERLU KONFIRMASI PEMILIK] kedua cabang memakai WIB; bawaan Laravel adalah UTC.
        config(['app.timezone' => 'Asia/Jakarta']);
        date_default_timezone_set('Asia/Jakarta');
    }
}
