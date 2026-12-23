<?php

namespace App\Livewire;

use App\Services\KontrolAkses;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «boundary» HalamanLogin (UC-16). */
#[Layout('components.layouts.mobile')]
class LoginScreen extends Component
{
    public string $username = '';

    public string $pin = '';

    public ?string $galat = null;

    /** UML: masuk() → isiKredensial(username, pin) → KontrolAkses::autentikasi */
    public function masuk(KontrolAkses $akses): void
    {
        $kunci = 'masuk:'.mb_strtolower(trim($this->username)).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->galat = 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($kunci).' detik.';

            return;
        }

        $akun = $akses->autentikasi($this->username, $this->pin);

        if ($akun === null) {
            RateLimiter::hit($kunci, 60);
            $this->galat = KontrolAkses::PESAN_GALAT;   // UML: pesanGalat → tampilkanGalat
            $this->pin = '';

            return;
        }

        RateLimiter::clear($kunci);
        $akses->mulaiSesi($akun);
        $this->redirectRoute('beranda');                // UML: tampilkanMenuSesuaiPeran
    }

    public function render()
    {
        return view('livewire.login-screen', ['keadaan' => $this->galat ? 'galat' : 'awal']);
    }
}
