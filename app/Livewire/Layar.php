<?php
namespace App\Livewire;

use App\Models\Cabang;
use App\Services\KontrolAkses;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Dasar layar: hak akses dicek saat dibuka dan di setiap aksi; cabang dikunci di server. */
#[Layout('components.layouts.mobile')]
abstract class Layar extends Component
{
    protected const UC = '';

    #[Locked]
    public int $cabangId = 0;

    public function mount(): void
    {
        $this->izin(static::UC);
        $this->cabangId = (int) (auth()->user()->cabang_id ?? Cabang::orderBy('id')->value('id'));
    }

    public function pilihCabang(int $id): void
    {
        if (auth()->user()->bisaPilihCabang() && Cabang::whereKey($id)->exists()) {
            $this->cabangId = $id;
        }
    }

    protected function izin(string $uc): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(auth()->user(), $uc);
    }
}
