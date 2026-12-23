<?php

namespace App\Services;

use App\Models\AkunPengguna;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;

/** «control» KontrolAkses (UML): autentikasi, verifikasiHakAkses (UC-11), verifikasiPeran. */
class KontrolAkses
{
    public const PESAN_GALAT = 'Username atau PIN salah. Periksa kembali.';

    /** UML: autentikasi(username, kataSandi) — null bila kredensial salah atau akun nonaktif. */
    public function autentikasi(string $username, string $pin): ?AkunPengguna
    {
        $akun = AkunPengguna::cariAkun($username);   // cariAkun(username)

        if ($akun === null || ! $akun->cocokkanPin($pin) || ! $akun->aktif) {
            return null;
        }

        return $akun;
    }

    public function mulaiSesi(AkunPengguna $akun): void
    {
        Auth::login($akun);
        session()->regenerate();
    }

    public function akhiriSesi(): void
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
    }

    /** UML: verifikasiHakAkses(idPengguna, kodeUC) */
    public function verifikasiHakAkses(?AkunPengguna $akun, string $kodeUC): bool
    {
        if ($akun === null || ! $akun->aktif) {
            return false;
        }

        $boleh = config("hak_akses.$kodeUC", []);

        foreach ($akun->daftarPeran() as $peran) {
            if (in_array($peran->value, $boleh, true)) {
                return true;
            }
        }

        return false;
    }

    /** Lapis 3 (Action Guard): dipanggil Control SEBELUM mengubah database. */
    public function pastikanHakAkses(?AkunPengguna $akun, string $kodeUC): void
    {
        if (! $this->verifikasiHakAkses($akun, $kodeUC)) {
            throw new AuthorizationException('Akses ditolak.');
        }
    }

    /**
- Selain Pemilik, akun hanya boleh mengubah data cabangnya sendiri.
- [ASUMSI - PERLU KONFIRMASI PEMILIK] staf yang sedang selo membantu cabang lain belum diizinkan.
     */
    public function pastikanCabang(AkunPengguna $akun, int $cabangId): void
    {
        if (! $akun->bisaPilihCabang() && (int) $akun->cabang_id !== $cabangId) {
            throw new AuthorizationException('Akses ditolak: data milik cabang lain.');
        }
    }

    /** UML: verifikasiPeran() */
    public function verifikasiPeran(AkunPengguna $akun): string
    {
        return $akun->peran->value;
    }

    /**
- Menu Beranda sesuai peran (UC-11 → tampilkanMenuSesuaiPeran).
     *
- @return array{grup: array<int, array<string, mixed>>, nav: array<int, array<string, string>>}
     */
    public function menuUntukPeran(AkunPengguna $akun): array
    {
        $grup = [];
        foreach (config('menu_beranda.grup') as $g) {
            $tile = array_values(array_filter(
                $g['tile'],
                fn (array $t) => $this->verifikasiHakAkses($akun, $t['uc'])
            ));
            if ($tile !== []) {
                $grup[] = ['judul' => $g['judul'], 'gaya' => $g['gaya'], 'tile' => $tile];
            }
        }

        $nav = array_values(array_filter(
            config('menu_beranda.nav'),
            fn (array $n) => $n['uc'] === null || $this->verifikasiHakAkses($akun, $n['uc'])
        ));

        return ['grup' => $grup, 'nav' => $nav];
    }
}