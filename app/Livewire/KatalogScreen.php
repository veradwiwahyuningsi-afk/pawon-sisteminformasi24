<?php
namespace App\Livewire;

use App\Models\Cabang;
use App\Models\Menu;
use App\Models\MenuCabang;
use Illuminate\Support\Facades\DB;

/** UC-01 Kelola Katalog Menu dan UC-12 Tandai Menu Habis. */
class KatalogScreen extends Layar
{
    protected const UC = 'UC-01';

    public string $nama = '';
    public string $kategori = 'Makanan';
    public string $harga = '';
    public array $hargaBaru = [];

    public function tambah(): void
    {
        $this->izin('UC-01');
        $this->validate([
            'nama' => 'required|string|max:100|unique:menu,nama',
            'kategori' => 'required|in:Makanan,Minuman,Tambahan',
            'harga' => 'required|integer|min:1',
        ]);
        DB::transaction(function () {
            $menu = Menu::create(['nama' => $this->nama, 'kategori' => $this->kategori]);
            foreach (Cabang::pluck('id') as $id) {
                MenuCabang::create(['menu_id' => $menu->id, 'cabang_id' => $id, 'harga' => (int) $this->harga, 'tersedia' => true]);
            }
        });
        $this->reset('nama', 'harga');
    }

    public function simpanHarga(int $id): void
    {
        $this->izin('UC-01');
        $this->validate(["hargaBaru.$id" => 'required|integer|min:1']);
        $this->baris($id)->update(['harga' => (int) $this->hargaBaru[$id]]);
        unset($this->hargaBaru[$id]);
    }

    public function ubahTersedia(int $id): void
    {
        $this->izin('UC-12');
        $mc = $this->baris($id);
        $mc->update(['tersedia' => ! $mc->tersedia]);
    }

    private function baris(int $id): MenuCabang
    {
        return MenuCabang::where('cabang_id', $this->cabangId)->findOrFail($id);
    }

    public function render()
    {
        $this->izin(static::UC);

        return view('livewire.katalog', [
            'cabang' => Cabang::orderBy('id')->get(),
            'daftar' => MenuCabang::where('cabang_id', $this->cabangId)->with('menu')->orderBy('menu_id')->get(),
        ]);
    }
}
