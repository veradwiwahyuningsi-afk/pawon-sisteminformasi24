<?php

namespace App\Livewire;

use App\Enums\PosisiMeja;
use App\Models\Cabang;
use App\Models\MenuCabang;
use App\Services\KontrolAkses;
use App\Services\KontrolPesanan;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» Halaman Catat Pesanan Meja (UC-02). */
#[Layout('components.layouts.mobile')]
class CatatPesananScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    public string $nomorMeja = '';

    public string $posisiMeja = 'Kanan';

    public string $kategori = 'Semua';

    /** @var array<string, int> key = "{menu_id}|{varian}" */
    public array $keranjang = [];

    /** @var array<int, string|int> key = menu_id (hanya menu berharga dinamis seperti Paha) */
    public array $hargaDinamis = [];

    public ?string $galat = null;

    public ?string $galatMeja = null;

    /** @var array{nomor_meja: int, posisi_meja: string, total: int, item: array<int, array{nama: string, varian: ?string, jumlah: int, subtotal: int}>}|null */
    public ?array $hasilKirim = null;

    public function mount(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-02');

        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id') ?? 0);
        $this->muatHargaDinamisAwal();
    }

    public function pilihKategori(string $kategori): void
    {
        if (in_array($kategori, ['Semua', 'Makanan', 'Minuman', 'Tambahan'], true)) {
            $this->kategori = $kategori;
        }
    }

    public function pilihPosisi(string $posisi): void
    {
        if (PosisiMeja::tryFrom($posisi) !== null) {
            $this->posisiMeja = $posisi;
        }
    }

    public function tambahItem(int $menuId, ?string $varian = null): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-02');
        $this->galat = null;

        $mc = MenuCabang::query()
            ->whereHas('menu')
            ->with('menu')
            ->where('cabang_id', $this->cabangId)
            ->where('menu_id', $menuId)
            ->first();

        if ($mc === null || ! $mc->tersedia) {
            $this->galat = 'Menu sedang habis atau tidak tersedia di cabang ini.';
            $this->addError('item', $this->galat);

            return;
        }

        $pilihanVarian = $mc->menu->varian ?? [];
        if ($pilihanVarian === []) {
            $varian = null;
        } elseif ($varian === null || ! in_array($varian, $pilihanVarian, true)) {
            $this->galat = "Pilih varian {$mc->menu->nama} yang valid.";
            $this->addError('item', $this->galat);

            return;
        }

        $kunci = $this->kunciItem($menuId, $varian);
        $saatIni = (int) ($this->keranjang[$kunci] ?? 0);
        if ($saatIni < 999) {
            $this->keranjang[$kunci] = $saatIni + 1;
        }
    }

    public function kurangItem(int $menuId, ?string $varian = null): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-02');
        $kunci = $this->kunciItem($menuId, $varian);

        if (! isset($this->keranjang[$kunci])) {
            return;
        }

        $baru = (int) $this->keranjang[$kunci] - 1;
        if ($baru <= 0) {
            unset($this->keranjang[$kunci]);
        } else {
            $this->keranjang[$kunci] = $baru;
        }
    }

    public function kirimPesanan(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-02');

        $this->resetValidation();
        $this->galat = null;
        $this->galatMeja = null;

        $rawMeja = trim($this->nomorMeja);
        if ($rawMeja === '' || ! preg_match('/^\d+$/', $rawMeja) || (int) $rawMeja <= 0) {
            $this->galatMeja = 'Nomor meja wajib diisi';
            $this->addError('nomor_meja', $this->galatMeja);

            return;
        }
        $nomorMeja = (int) $rawMeja;

        $menuMap = MenuCabang::query()
            ->whereHas('menu')
            ->with('menu')
            ->where('cabang_id', $this->cabangId)
            ->get()
            ->keyBy('menu_id');

        $payload = [];
        $totalPorsi = 0;

        foreach ($this->keranjang as $kunci => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                continue;
            }

            [$menuIdStr, $varianStr] = explode('|', (string) $kunci, 2);
            $menuId = (int) $menuIdStr;
            $varian = $varianStr === '' ? null : $varianStr;

            $baris = [
                'menu_id' => $menuId,
                'jumlah' => $qty,
                'varian' => $varian,
            ];

            $mc = $menuMap->get($menuId);
            if ($mc && $mc->menu->harga_min !== null && $mc->menu->harga_maks !== null) {
                $rawHarga = str_replace(['.', ' ', ','], '', trim((string) ($this->hargaDinamis[$menuId] ?? $mc->harga)));
                if ($rawHarga === '' || ! preg_match('/^\d+$/', $rawHarga)) {
                    $this->galat = "Harga {$mc->menu->nama} harus berupa angka bulat antara ".Rupiah::format($mc->menu->harga_min).' dan '.Rupiah::format($mc->menu->harga_maks).'.';
                    $this->addError('item', $this->galat);

                    return;
                }
                $baris['harga'] = (int) $rawHarga;
            }

            $payload[] = $baris;
            $totalPorsi += $qty;
        }

        if ($payload === []) {
            $this->galat = 'Pilih minimal 1 menu sebelum mengirim ke dapur.';
            $this->addError('item', $this->galat);

            return;
        }

        try {
            $pesanan = app(KontrolPesanan::class)->buatPesanan(
                $akun,
                $this->cabangId,
                $nomorMeja,
                PosisiMeja::from($this->posisiMeja),
                $payload
            );

            $this->hasilKirim = [
                'nomor_meja' => $pesanan->nomor_meja,
                'posisi_meja' => $pesanan->posisi_meja->value,
                'total' => $pesanan->total_harga,
                'item' => $pesanan->item()->with('menu')->get()->map(fn ($it) => [
                    'nama' => $it->menu->nama,
                    'varian' => $it->varian,
                    'jumlah' => (int) $it->jumlah,
                    'subtotal' => (int) $it->subtotal,
                ])->all(),
            ];

            $this->keranjang = [];
            $this->nomorMeja = '';
            $this->posisiMeja = PosisiMeja::Kanan->value;
            $this->muatHargaDinamisAwal();
        } catch (ValidationException $e) {
            $this->galat = collect($e->errors())->flatten()->first();
            if (isset($e->errors()['nomor_meja'])) {
                $this->galatMeja = $e->errors()['nomor_meja'][0];
            }
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
        }
    }

    public function tutupKonfirmasi(): void
    {
        $this->hasilKirim = null;
    }

    private function muatHargaDinamisAwal(): void
    {
        $dinamis = MenuCabang::query()
            ->whereHas('menu')
            ->with('menu')
            ->where('cabang_id', $this->cabangId)
            ->get()
            ->filter(fn (MenuCabang $mc) => $mc->menu->harga_min !== null && $mc->menu->harga_maks !== null);

        foreach ($dinamis as $mc) {
            $this->hargaDinamis[$mc->menu_id] = (string) $mc->harga;
        }
    }

    private function kunciItem(int $menuId, ?string $varian): string
    {
        return $menuId.'|'.($varian ?? '');
    }

    public function render()
    {
        $cabang = Cabang::query()->find($this->cabangId);
        $semuaMenu = MenuCabang::query()
            ->whereHas('menu')
            ->with('menu')
            ->where('cabang_id', $this->cabangId)
            ->get()
            ->sortBy(fn (MenuCabang $mc) => [$mc->menu->kategori, $mc->menu->nama])
            ->values();

        $totalPorsi = 0;
        $totalHarga = 0;

        foreach ($semuaMenu as $mc) {
            $menu = $mc->menu;
            $isDinamis = $menu->harga_min !== null && $menu->harga_maks !== null;
            $hargaSatuan = (int) $mc->harga;
            if ($isDinamis) {
                $raw = str_replace(['.', ' ', ','], '', trim((string) ($this->hargaDinamis[$menu->id] ?? $mc->harga)));
                if ($raw !== '' && preg_match('/^\d+$/', $raw)) {
                    $hargaSatuan = (int) $raw;
                }
            }

            $varianList = $menu->varian ?? [];
            if ($varianList === []) {
                $qty = (int) ($this->keranjang[$this->kunciItem($menu->id, null)] ?? 0);
                $totalPorsi += $qty;
                $totalHarga += $qty * $hargaSatuan;
            } else {
                foreach ($varianList as $v) {
                    $qty = (int) ($this->keranjang[$this->kunciItem($menu->id, $v)] ?? 0);
                    $totalPorsi += $qty;
                    $totalHarga += $qty * $hargaSatuan;
                }
            }
        }

        $daftarTampil = $semuaMenu->filter(
            fn (MenuCabang $mc) => $this->kategori === 'Semua' || $mc->menu->kategori === $this->kategori
        )->values();

        return view('livewire.catat-pesanan-screen', [
            'labelCabang' => $cabang?->label ?? 'Cabang Aktif',
            'daftarMenu' => $daftarTampil,
            'totalPorsi' => $totalPorsi,
            'totalHarga' => $totalHarga,
            'rupiahTotal' => Rupiah::format($totalHarga),
            'keranjangMap' => $this->keranjang,
        ]);
    }
}