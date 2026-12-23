<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

/** Halaman sementara untuk layar yang dibangun di batch berikutnya (hak akses sudah berlaku). */
class SegeraController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('segera', ['judul' => $request->route('judul')]);
    }
}
