<?php

namespace App\Livewire;

use App\Models\Cabang;
use App\Models\Menu;
use App\Models\MenuCabang;
use App\Services\KontrolAkses;
use App\Services\KontrolMenu;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * «boundary» UC-01 Kelola Katalog Menu (khusus Pemilik; Kasir = [KONFIRMASI G-12], belum
 * diizinkan karena belum diputuskan pemilik — lihat app/Services/KontrolMenu.php).
 *
 * Alur: Boundary (layar ini) -> Control (KontrolAkses + KontrolMenu) -> Entity (Menu, MenuCabang).
 * Pola try/catch ValidationException mengikuti app/Livewire/BatalkanPesananScreen.php.
 *
 * @see https://livewire.laravel.com/docs/4.x/forms
 * @see https://livewire.laravel.com/docs/4.x/testing
 */
#[Layout('components.layouts.mobile')]
class KatalogMenuScreen extends Component
{
    public string $cari = '';

    // Form tambah/ubah menu.
    public ?int $menuIdDiubah = null;

    public string $nama = '';

    public string $kategori = 'Makanan';

    public string $varianInput = '';

    public ?int $hargaMin = null;

    public ?int $hargaMaks = null;

    /** [cabang_id => harga (string mentah dari input)] untuk mode tambah menu baru. */
    public array $hargaCabang = [];

    /** ["{cabang_id}_{menu_id}" => harga (string mentah dari input)] untuk ubah harga per baris katalog. */
    public array $hargaEditInput = [];

    public ?string $galat = null;

    public ?string $sukses = null;

    public function mount(): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-01');
    }

    public function pilihKategori(string $kategori): void
    {
        $this->kategori = $kategori;
    }

    /** Menampilkan form ubah terisi data menu yang dipilih (tidak termasuk harga per cabang). */
    public function mulaiUbah(int $menuId): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-01');

        $menu = Menu::query()->findOrFail($menuId);

        $this->menuIdDiubah = $menu->id;
        $this->nama = $menu->nama;
        $this->kategori = $menu->kategori;
        $this->varianInput = implode(', ', $menu->varian ?? []);
        $this->hargaMin = $menu->harga_min;
        $this->hargaMaks = $menu->harga_maks;
        $this->galat = null;
        $this->sukses = null;
    }

    public function batalUbah(): void
    {
        $this->reset(['menuIdDiubah', 'nama', 'varianInput', 'hargaMin', 'hargaMaks']);
        $this->kategori = 'Makanan';
        $this->galat = null;
    }

    /** Pesan 10 Seq UC-01: "Katalog tersimpan". Menambah menu baru bila menuIdDiubah kosong, atau memperbarui bila terisi. */
    public function simpan(): void
    {
        $akun = Auth::user();
        $this->resetValidation();
        $this->galat = null;
        $this->sukses = null;

        $varian = array_values(array_filter(array_map('trim', explode(',', $this->varianInput))));

        try {
            if ($this->menuIdDiubah === null) {
                $hargaCabang = collect($this->hargaCabang)
                    ->filter(fn ($harga) => trim((string) $harga) !== '')
                    ->map(fn ($harga) => (int) str_replace(['.', ' ', ','], '', (string) $harga))
                    ->all();

                app(KontrolMenu::class)->simpanMenu($akun, [
                    'nama' => $this->nama,
                    'kategori' => $this->kategori,
                    'varian' => $varian,
                    'harga_min' => $this->hargaMin,
                    'harga_maks' => $this->hargaMaks,
                    'harga_cabang' => $hargaCabang,
                ]);
            } else {
                app(KontrolMenu::class)->ubahMenu($akun, $this->menuIdDiubah, [
                    'nama' => $this->nama,
                    'kategori' => $this->kategori,
                    'varian' => $varian,
                    'harga_min' => $this->hargaMin,
                    'harga_maks' => $this->hargaMaks,
                ]);
            }

            $this->sukses = 'Katalog tersimpan';
            $this->batalUbah();
            $this->hargaCabang = [];
        } catch (ValidationException $e) {
            $this->galat = collect($e->errors())->flatten()->first();
            foreach ($e->errors() as $field => $pesanList) {
                foreach ($pesanList as $pesan) {
                    $this->addError($field, $pesan);
                }
            }
        }
    }

    public function ubahHarga(int $cabangId, int $menuId): void
    {
        $akun = Auth::user();
        $this->galat = null;
        $this->sukses = null;

        $kunci = "{$cabangId}_{$menuId}";
        $hargaBaru = (string) ($this->hargaEditInput[$kunci] ?? '');
        $harga = (int) str_replace(['.', ' ', ','], '', $hargaBaru);

        try {
            app(KontrolMenu::class)->updateHarga($akun, $cabangId, $menuId, $harga);
            $this->sukses = 'Katalog tersimpan';
            unset($this->hargaEditInput[$kunci]);
        } catch (ValidationException $e) {
            $this->galat = collect($e->errors())->flatten()->first();
        }
    }

    public function hapus(int $menuId): void
    {
        app(KontrolMenu::class)->hapusMenu(Auth::user(), $menuId);
        $this->sukses = 'Katalog tersimpan';

        if ($this->menuIdDiubah === $menuId) {
            $this->batalUbah();
        }
    }

    public function render()
    {
        $akun = Auth::user();

        // Pola escape '%' dan '_' konsisten dengan app/Livewire/TandaiHabisScreen.php baris 53.
        $kataCari = '%'.addcslashes(trim($this->cari), '%_\\').'%';

        $daftarMenu = Menu::query()
            ->where('nama', 'like', $kataCari)
            ->orderBy('nama')
            ->get();

        // Harga per cabang diambil langsung dari MenuCabang (bukan lewat relasi Menu yang
        // nama methodnya tidak dapat dipastikan dari lampiran) lalu dikelompokkan per menu_id.
        $hargaPerMenu = MenuCabang::query()
            ->whereIn('menu_id', $daftarMenu->pluck('id'))
            ->get()
            ->groupBy('menu_id');

        return view('livewire.katalog-menu-screen', [
            // Pemilik tidak dibatasi cabang (cabang_id null); staf bercabang tetap dibatasi,
            // pola sama dengan app/Livewire/TandaiHabisScreen.php baris 47-49.
            'cabangList' => Cabang::query()
                ->when($akun->cabang_id, fn ($q, $id) => $q->whereKey($id))
                ->orderBy('id')->get(),
            'daftarMenu' => $daftarMenu,
            'hargaPerMenu' => $hargaPerMenu,
        ]);
    }
}
