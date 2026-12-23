<?php

namespace App\Livewire;

use App\Models\Cabang;
use App\Models\MenuCabang;
use App\Services\KontrolAkses;
use App\Services\KontrolMenu;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» UC-12 Tandai Habis. */
#[Layout('components.layouts.mobile')]
class TandaiHabisScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    public string $cari = '';

    public function mount(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-12');
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id'));
    }

    public function pilihCabang(int $id): void
    {
        app(KontrolAkses::class)->pastikanCabang(Auth::user(), $id);
        $this->cabangId = Cabang::query()->findOrFail($id)->id;
    }

    public function atur(int $menuId, bool $tersedia): void
    {
        app(KontrolMenu::class)->setKetersediaan(Auth::user(), $this->cabangId, $menuId, $tersedia);
    }

    public function render()
    {
        $akun = Auth::user();

        return view('livewire.tandai-habis-screen', [
            // Staf bercabang hanya melihat cabangnya sendiri.
            'cabangList' => Cabang::query()
                ->when($akun->cabang_id, fn ($q, $id) => $q->whereKey($id))
                ->orderBy('id')->get(),
            'daftar' => MenuCabang::query()
                ->with('menu')
                ->where('cabang_id', $this->cabangId)
                ->whereHas('menu', fn ($q) => $q->where('nama', 'like', '%'.addcslashes(trim($this->cari), '%_\\').'%'))
                ->get()
                ->sortBy('menu.nama'),
        ]);
    }
}
