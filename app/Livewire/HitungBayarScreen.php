<?php

namespace App\Livewire;

use App\Enums\MetodeBayar;
use App\Enums\StatusPesanan;
use App\Models\Cabang;
use App\Models\Pesanan;
use App\Services\KontrolAkses;
use App\Services\KontrolPembayaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» Halaman Hitung & Bayar (UC-06, khusus Kasir). */
#[Layout('components.layouts.mobile')]
class HitungBayarScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    public ?int $pesananId = null;

    public string $metodeBayar = 'Tunai';

    public string $nominalBayar = '';

    public ?string $galat = null;

    /** @var array<string, mixed>|null */
    public ?array $ringkasanLunas = null;

    public function mount(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-06');
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id') ?? 0);

        $pertama = $this->queryBelumLunas()->first();
        if ($pertama !== null) {
            $this->pesananId = $pertama->id;
        }
    }

    public function pilihPesanan(int $id): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-06');

        $pesanan = Pesanan::query()->where('cabang_id', $this->cabangId)->find($id);
        if ($pesanan === null || ! $pesanan->status->bisaDibayar()) {
            $this->galat = 'Pesanan tidak tersedia untuk dibayar.';

            return;
        }

        $this->resetValidation();
        $this->galat = null;
        $this->ringkasanLunas = null;
        $this->pesananId = $pesanan->id;

        if ($this->metodeBayar === MetodeBayar::Qris->value) {
            $this->nominalBayar = (string) $pesanan->total_harga;
        } else {
            $this->nominalBayar = '';
        }
    }

    public function pilihMetode(string $metode): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-06');

        $enum = MetodeBayar::tryFrom($metode);
        if ($enum === null) {
            return;
        }

        $this->metodeBayar = $enum->value;
        $this->galat = null;
        $this->resetValidation('nominal_diterima');

        if ($enum === MetodeBayar::Qris && $this->pesananId !== null) {
            $pesanan = Pesanan::query()->where('cabang_id', $this->cabangId)->find($this->pesananId);
            if ($pesanan !== null) {
                $this->nominalBayar = (string) $pesanan->total_harga;
            }
        }
    }

    public function updatedMetodeBayar(string $value): void
    {
        $this->pilihMetode($value);
    }

    public function isiNominal(int $nominal): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-06');
        $this->nominalBayar = (string) max(0, $nominal);
        $this->galat = null;
    }

    public function prosesBayar(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-06');

        $this->resetValidation();
        $this->galat = null;

        if ($this->pesananId === null) {
            $this->galat = 'Pilih pesanan yang akan dibayar.';
            $this->addError('pesanan_id', $this->galat);

            return;
        }

        $rawNominal = str_replace(['.', ' ', ','], '', trim($this->nominalBayar));
        if ($rawNominal === '' || ! preg_match('/^\d+$/', $rawNominal)) {
            $this->galat = 'Nominal bayar wajib diisi dengan angka bulat.';
            $this->addError('nominal_diterima', $this->galat);

            return;
        }

        $metode = MetodeBayar::tryFrom($this->metodeBayar);
        if ($metode === null) {
            $this->galat = 'Metode bayar tidak valid.';
            $this->addError('metode_bayar', $this->galat);

            return;
        }

        try {
            $pesananSebelum = Pesanan::query()->with(['item.menu'])->findOrFail($this->pesananId);
            $itemSnapshot = $pesananSebelum->item->map(fn ($it) => [
                'jumlah' => $it->jumlah,
                'nama' => $it->menu?->nama ?? 'Menu',
                'varian' => $it->varian,
                'subtotal' => $it->subtotal,
            ])->all();

            $transaksi = app(KontrolPembayaran::class)->catat(
                $akun,
                $this->pesananId,
                $metode,
                (int) $rawNominal
            );

            $this->ringkasanLunas = [
                'id' => $transaksi->id,
                'nomor_meja' => str_pad((string) $pesananSebelum->nomor_meja, 2, '0', STR_PAD_LEFT),
                'posisi_meja' => $pesananSebelum->posisi_meja->value,
                'metode_bayar' => $transaksi->metode_bayar->value,
                'total_nett' => $transaksi->total_nett,
                'nominal_diterima' => $transaksi->nominal_diterima,
                'kembalian' => $transaksi->kembalian,
                'waktu_bayar' => $transaksi->waktu_bayar?->format('H:i') ?? now()->format('H:i'),
                'item' => $itemSnapshot,
            ];

            $this->pesananId = null;
            $this->nominalBayar = '';
            $this->metodeBayar = MetodeBayar::Tunai->value;
        } catch (ValidationException $e) {
            $this->galat = collect($e->errors())->flatten()->first();
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
        }
    }

    public function kembaliKeDaftar(): void
    {
        $this->ringkasanLunas = null;
        $this->galat = null;
        $pertama = $this->queryBelumLunas()->first();
        $this->pesananId = $pertama?->id;
    }

    private function queryBelumLunas()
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
        $daftar = $this->queryBelumLunas()->get();
        $aktif = $this->pesananId !== null ? $daftar->firstWhere('id', $this->pesananId) : null;

        $selisih = null;
        if ($aktif !== null) {
            $raw = str_replace(['.', ' ', ','], '', trim($this->nominalBayar));
            if ($raw !== '' && preg_match('/^\d+$/', $raw)) {
                $selisih = (int) $raw - $aktif->total_harga;
            }
        }

        return view('livewire.hitung-bayar-screen', [
            'labelCabang' => $cabang?->label ?? 'Cabang Aktif',
            'daftarPesanan' => $daftar,
            'aktif' => $aktif,
            'selisih' => $selisih,
        ]);
    }
}