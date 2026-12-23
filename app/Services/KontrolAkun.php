<?php

namespace App\Services;

use App\Enums\PeranPengguna;
use App\Models\AkunPengguna;
use Illuminate\Support\Facades\{DB, Hash, Validator};
use Illuminate\Validation\ValidationException;

/** «control» UC-19 [KONFIRMASI G-14]. */
class KontrolAkun
{
    private const PIN = ['required', 'string', 'regex:/^\d{6,}$/'];

    public function __construct(private KontrolAkses $akses)
    {
    }

    public function simpanAkun(AkunPengguna $pemilik, array $data): AkunPengguna
    {
        $this->akses->pastikanHakAkses($pemilik, 'UC-19');

        return DB::transaction(function () use ($pemilik, $data) {
            $data['nama'] = trim($data['nama'] ?? '');
            $data['username'] = trim($data['username'] ?? '');
            $v = Validator::make($data, [
                'nama' => ['required', 'string', 'max:100'],
                'username' => ['required', 'string', 'max:50'],
                'pin' => self::PIN,
            ], ['pin.regex' => 'PIN minimal 6 digit angka.'])->validate();

            // Termasuk akun terhapus, dan tanpa membedakan huruf besar/kecil.
            $kembar = AkunPengguna::withTrashed()->whereRaw('lower(username) = ?', [mb_strtolower($v['username'])])->exists();
            $this->wajib(! $kembar, 'username', 'Username sudah dipakai.');

            $peran = $this->rapikan($data['peran'] ?? []);

            $cabang = ($data['cabang_id'] ?? null) ?: $pemilik->cabang_id;
            $this->wajib(! $cabang || \App\Models\Cabang::query()->whereKey($cabang)->exists(), 'cabang_id', 'Cabang tidak ditemukan.');

            $akun = new AkunPengguna();
            $akun->forceFill([
                'nama' => $v['nama'],
                'username' => $v['username'],
                'pin' => Hash::make($v['pin']),
                'peran' => $peran[0],
                'aktif' => true,
                'cabang_id' => $cabang,
            ])->save();
            $this->tulisPeran($akun->id, $peran);

            return $akun;
        });
    }

    public function ubahPeran(AkunPengguna $pemilik, int $targetAkunId, array $daftarPeran): void
    {
        $this->akses->pastikanHakAkses($pemilik, 'UC-19');

        DB::transaction(function () use ($targetAkunId, $daftarPeran) {
            $target = AkunPengguna::query()->findOrFail($targetAkunId);
            $peran = $this->rapikan($daftarPeran);

            if (! in_array(PeranPengguna::from('Pemilik'), $peran, true)) {
                $this->wajib(! $this->pemilikTerakhir($target), 'peran', 'Peran Pemilik terakhir tidak boleh dicabut.');
            }

            $target->forceFill(['peran' => $peran[0]])->save();
            $this->tulisPeran($target->id, $peran);
        });
    }

    public function nonaktifkanAkun(AkunPengguna $pemilik, int $targetAkunId): void
    {
        $this->akses->pastikanHakAkses($pemilik, 'UC-19');

        DB::transaction(function () use ($pemilik, $targetAkunId) {
            $target = AkunPengguna::query()->findOrFail($targetAkunId);
            $this->wajib($target->id !== $pemilik->id, 'akun', 'Anda tidak bisa menonaktifkan akun sendiri.');
            $this->wajib(! $this->pemilikTerakhir($target), 'akun', 'Pemilik aktif terakhir tidak boleh dinonaktifkan.');
            $target->forceFill(['aktif' => false])->save();
        });
    }

    public function aktifkanAkun(AkunPengguna $pemilik, int $targetAkunId): void
    {
        $this->akses->pastikanHakAkses($pemilik, 'UC-19');

        DB::transaction(fn () => AkunPengguna::query()->findOrFail($targetAkunId)->forceFill(['aktif' => true])->save());
    }

    public function resetPin(AkunPengguna $pemilik, int $targetAkunId, string $pinBaru): void
    {
        $this->akses->pastikanHakAkses($pemilik, 'UC-19');

        DB::transaction(function () use ($targetAkunId, $pinBaru) {
            Validator::make(['pin' => $pinBaru], ['pin' => self::PIN], ['pin.regex' => 'PIN minimal 6 digit angka.'])->validate();
            AkunPengguna::query()->findOrFail($targetAkunId)->forceFill(['pin' => Hash::make($pinBaru)])->save();
        });
    }

    /** Peran valid, unik; Pemilik didahulukan sebagai peran utama. */
    private function rapikan(array $daftar): array
    {
        $this->wajib($daftar !== [] && collect($daftar)->every(fn ($p) => PeranPengguna::tryFrom((string) $p) !== null), 'peran', 'Pilih minimal satu peran yang valid.');

        $peran = array_values(array_filter(PeranPengguna::cases(), fn ($c) => in_array($c->value, $daftar, true)));
        usort($peran, fn ($a, $b) => ($b->value === 'Pemilik') <=> ($a->value === 'Pemilik'));

        return $peran;
    }

    private function tulisPeran(int $akunId, array $peran): void
    {
        DB::table('akun_peran')->where('akun_pengguna_id', $akunId)->delete();
        DB::table('akun_peran')->insert(array_map(fn ($p) => ['akun_pengguna_id' => $akunId, 'peran' => $p->value], $peran));
    }

    private function pemilikTerakhir(AkunPengguna $target): bool
    {
        $pemilik = fn (AkunPengguna $a) => in_array(PeranPengguna::from('Pemilik'), $a->daftarPeran(), true);

        if (! $target->aktif || ! $pemilik($target)) {
            return false;
        }

        return AkunPengguna::query()->where('aktif', true)->whereKeyNot($target->id)->get()->filter($pemilik)->isEmpty();
    }

    private function wajib(bool $syarat, string $kolom, string $pesan): void
    {
        if (! $syarat) {
            throw ValidationException::withMessages([$kolom => $pesan]);
        }
    }
}
