<?php

namespace App\Livewire;

use App\Enums\KondisiMasakanBatal;
use App\Enums\StatusPesanan;
use App\Models\Cabang;
use App\Models\Pesanan;
use App\Services\KontrolAkses;
use App\Services\KontrolPesanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» Halaman Batalkan Pesanan (UC-07, khusus Kasir). */
#[Layout('components.layouts.mobile')]
class BatalkanPesananScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    public ?int $pesananId = null;

    public string $alasanPembatalan = '';

    public string $kondisiMasakanBatal = 'Dibuang';

    public ?string $galat = null;

    public ?string $sukses = null;

    public function mount(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-07');
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id') ?? 0);

        $pertama = $this->queryBisaBatal()->first();
        $this->pesananId = $pertama?->id;
    }

    public function pilihPesanan(int $id): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-07');
        $this->resetValidation();
        $this->galat = null;
        $this->sukses = null;
        $this->pesananId = $id;
        $this->alasanPembatalan = '';
    }

    public function batalkanPesanan(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-07');

        $this->resetValidation();
        $this->galat = null;
        $this->sukses = null;

        if ($this->pesananId === null) {
            $this->galat = 'Pilih pesanan yang akan dibatalkan.';
            $this->addError('pesanan_id', $this->galat);

            return;
        }

        $kondisi = KondisiMasakanBatal::tryFrom($this->kondisiMasakanBatal);
        if ($kondisi === null) {
            $this->galat = 'Pilih kondisi masakan yang valid.';
            $this->addError('kondisi_masakan_batal', $this->galat);

            return;
        }

        try {
            $batal = app(KontrolPesanan::class)->batalkan(
                $akun,
                $this->pesananId,
                $this->alasanPembatalan,
                $kondisi
            );

            $meja = str_pad((string) $batal->nomor_meja, 2, '0', STR_PAD_LEFT);
            $this->sukses = "Pesanan Meja {$meja} ({$batal->posisi_meja->value}) dibatalkan ({$kondisi->value}) dan tidak dihitung ke omzet.";
            $this->alasanPembatalan = '';
            $this->kondisiMasakanBatal = KondisiMasakanBatal::Dibuang->value;
            $this->pesananId = $this->queryBisaBatal()->value('id');
        } catch (ValidationException $e) {
            $this->galat = collect($e->errors())->flatten()->first();
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
        }
    }

    private function queryBisaBatal()
    {
        return Pesanan::query()
            ->with(['item.menu'])
            ->where('cabang_id', $this->cabangId)
            ->whereNotIn('status', [StatusPesanan::Lunas->value, StatusPesanan::Dibatalkan->value])
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function render()
    {
        $cabang = Cabang::query()->find($this->cabangId);
        $daftar = $this->queryBisaBatal()->get();
        $aktif = $this->pesananId !== null ? $daftar->firstWhere('id', $this->pesananId) : null;

        return view('livewire.batalkan-pesanan-screen', [
            'labelCabang' => $cabang?->label ?? 'Cabang Aktif',
            'daftarPesanan' => $daftar,
            'aktif' => $aktif,
        ]);
    }
}