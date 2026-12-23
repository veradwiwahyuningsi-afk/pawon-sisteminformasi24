<?php

namespace App\Livewire;

use App\Models\Bahan;
use App\Models\BahanMenu;
use App\Models\LokasiPenyimpanan;
use App\Models\Menu;
use App\Models\StokBahan;
use App\Services\KontrolAkses;
use App\Services\KontrolBahan;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» UC-18 Kelola Data Bahan. */
#[Layout('components.layouts.mobile')]
class KelolaBahanScreen extends Component
{
    public string $tab = 'bahan';

    #[Locked]
    public ?int $bahanIdDiubah = null;

    public string $nama = '';

    public string $satuan = '';

    public string $stokMinimum = '';

    public string $menuId = '';

    public string $bahanId = '';

    public string $jumlahPerPorsi = '';

    public ?string $sukses = null;

    public function mount(): void
    {
        $this->pastikan();
    }

    public function pilihTab(string $tab): void
    {
        $this->pastikan();
        $this->tab = $tab === 'komposisi' ? 'komposisi' : 'bahan';
        $this->sukses = null;
        $this->resetValidation();
    }

    public function mulaiUbah(int $id): void
    {
        $this->pastikan();
        $bahan = Bahan::query()->findOrFail($id);
        $this->resetValidation();
        $this->sukses = null;
        $this->bahanIdDiubah = $bahan->id;
        $this->nama = $bahan->nama;
        $this->satuan = $bahan->satuan;
        $this->stokMinimum = (string) $bahan->stok_minimum;
    }

    public function batalUbah(): void
    {
        $this->reset('bahanIdDiubah', 'nama', 'satuan', 'stokMinimum');
        $this->resetValidation();
    }

    public function simpan(KontrolBahan $kontrol): void
    {
        $this->sukses = null;
        $data = ['nama' => $this->nama, 'satuan' => $this->satuan, 'stok_minimum' => $this->stokMinimum];

        // ValidationException ditangani Livewire menjadi $errors.
        $this->bahanIdDiubah === null
            ? $kontrol->simpanBahan(Auth::user(), $data)
            : $kontrol->ubahBahan(Auth::user(), $this->bahanIdDiubah, $data);

        $this->batalUbah();
        $this->sukses = 'Data bahan tersimpan';
    }

    public function hapus(int $id, KontrolBahan $kontrol): void
    {
        $kontrol->hapusBahan(Auth::user(), $id);
        $this->batalUbah();
        $this->sukses = 'Bahan dihapus';
    }

    public function simpanKomposisi(KontrolBahan $kontrol): void
    {
        $this->sukses = null;
        $this->validate([
            'menuId' => ['required'],
            'bahanId' => ['required'],
            'jumlahPerPorsi' => ['required', 'numeric'],
        ], [], ['menuId' => 'menu', 'bahanId' => 'bahan', 'jumlahPerPorsi' => 'jumlah per porsi']);

        $kontrol->aturKomposisiMenu(Auth::user(), (int) $this->menuId, (int) $this->bahanId, (float) $this->jumlahPerPorsi);

        $this->reset('bahanId', 'jumlahPerPorsi');
        $this->sukses = 'Komposisi tersimpan';
    }

    private function pastikan(): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-18');
    }

    public function render()
    {
        $this->pastikan();

        return view('livewire.kelola-bahan-screen', [
            'daftarBahan' => Bahan::query()->orderBy('nama')->get(),
            'stok' => StokBahan::query()->get()->groupBy('bahan_id'),
            'lokasi' => LokasiPenyimpanan::query()->pluck('nama', 'id'),
            'daftarMenu' => Menu::query()->orderBy('nama')->get(),
            'komposisi' => $this->menuId === '' ? collect() : BahanMenu::query()
                ->with('bahan')->whereHas('bahan')->where('menu_id', (int) $this->menuId)->get(),
        ]);
    }
}
