<?php

namespace App\Http\Middleware;

use App\Services\KontrolAkses;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** UC-11 Verifikasi Hak Akses: pakai sebagai middleware "uc:UC-18". Gagal => 403 Akses Ditolak. */
class VerifikasiHakAkses
{
    public function __construct(private KontrolAkses $akses)
    {
    }

    public function handle(Request $request, Closure $next, string $kodeUC): Response
    {
        abort_unless($this->akses->verifikasiHakAkses($request->user(), $kodeUC), 403);

        return $next($request);
    }
}
