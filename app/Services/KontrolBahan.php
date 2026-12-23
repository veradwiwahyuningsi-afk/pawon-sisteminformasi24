<?php

namespace App\Services;

use App\Models\AkunPengguna;
use App\Models\Bahan;
use App\Models\BahanMenu;
use App\Models\LokasiPenyimpanan;
use App\Models\StokBahan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** «control» UC-18 Kelola Data Bahan & Komposisi (khusus Pemilik). */
class KontrolBahan
{
    public function __construct(private KontrolAkses $akses)
    {
    }

    /** Termasuk bahan terhapus, karena indeks unique(nama) tetap berlaku padanya. */
    public function cekDuplikat(string $nama, ?int $kecualikanId = null, ?AkunPengguna $akun = null): bool
    {
        $this->akses->pastikanHakAkses($akun ?? Auth::user(), 'UC-18');

        return DB::transaction(function () use ($nama, $kecualikanId) {
            $cari = mb_strtolower(trim($nama));

            return Bahan::withTrashed()
                ->when($kecualikanId, fn ($q) => $q->whereKeyNot($kecualikanId))
                ->pluck('nama')
                ->contains(fn ($n) => mb_strtolower(trim($n)) === $cari);
        });
    }

    public function simpanBahan(AkunPengguna $akun, array $data): Bahan
    {
        $this->akses->pastikanHakAkses($akun, 'UC-18');

        return DB::transaction(function () use ($akun, $data) {
            $bersih = $this->validasiBahan($akun, $data);
            $bahan = new Bahan();
            $bahan->forceFill($bersih)->save();

            // ASUMSI: satu baris stok 0 untuk setiap lokasi yang ada di lokasi_penyimpanan.
            foreach (LokasiPenyimpanan::query()->pluck('id') as $lokasiId) {
                (new StokBahan())->forceFill([
                    'bahan_id' => $bahan->id,
                    'lokasi_id' => $lokasiId,
                    'jumlah' => 0,
                ])->save();
            }

            return $bahan;
        });
    }

    public function ubahBahan(AkunPengguna $akun, int $bahanId, array $data): Bahan
    {
        $this->akses->pastikanHakAkses($akun, 'UC-18');

        return DB::transaction(function () use ($akun, $bahanId, $data) {
            $bahan = Bahan::query()->findOrFail($bahanId);
            $bahan->forceFill($this->validasiBahan($akun, $data, $bahanId))->save();

            return $bahan;
        });
    }

    /** Soft delete: baris stok dan komposisi dipertahankan sebagai riwayat. */
    public function hapusBahan(AkunPengguna $akun, int $bahanId): void
    {
        $this->akses->pastikanHakAkses($akun, 'UC-18');

        DB::transaction(fn () => Bahan::query()->findOrFail($bahanId)->delete());
    }

    public function aturKomposisiMenu(AkunPengguna $akun, int $menuId, int $bahanId, float $jumlahPerPorsi): void
    {
        $this->akses->pastikanHakAkses($akun, 'UC-18');

        DB::transaction(function () use ($menuId, $bahanId, $jumlahPerPorsi) {
            $data = Validator::make(
                ['menu_id' => $menuId, 'bahan_id' => $bahanId, 'jumlah_per_porsi' => $jumlahPerPorsi],
                [
                    'menu_id' => ['required', Rule::exists('menu', 'id')->withoutTrashed()],
                    'bahan_id' => ['required', Rule::exists('bahan', 'id')->withoutTrashed()],
                    'jumlah_per_porsi' => ['required', 'numeric', 'min:0.001', 'max:999999999'],
                ],
                ['jumlah_per_porsi.min' => 'Jumlah per porsi harus lebih dari 0 (minimal 0,001).'],
            )->validate();

            BahanMenu::query()->upsert([$data], ['menu_id', 'bahan_id'], ['jumlah_per_porsi']);
        });
    }

    private function validasiBahan(AkunPengguna $akun, array $data, ?int $kecualikanId = null): array
    {
        $data['nama'] = trim((string) ($data['nama'] ?? ''));
        $data['satuan'] = trim((string) ($data['satuan'] ?? ''));

        $bersih = Validator::make($data, [
            'nama' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'stok_minimum' => ['required', 'numeric', 'min:0'],
        ], [
            'nama.required' => 'Nama bahan wajib diisi.',
            'satuan.required' => 'Satuan wajib diisi.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'stok_minimum.min' => 'Stok minimum tidak boleh negatif.',
        ])->validate();

        if ($this->cekDuplikat($bersih['nama'], $kecualikanId, $akun)) {
            throw ValidationException::withMessages([
                'nama' => 'Nama bahan sudah dipakai (termasuk oleh bahan yang pernah dihapus).',
            ]);
        }

        return $bersih;
    }
}
