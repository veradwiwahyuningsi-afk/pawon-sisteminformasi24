<?php

namespace App\Livewire;

use App\Models\{Bahan, LokasiPenyimpanan};
use App\Services\{KontrolAkses, KontrolStok};
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «boundary» UC-20. */
#[Layout('components.layouts.mobile')]
class StokMasukScreen extends Component
{
    public string $bahanId = '';
    public string $jumlah = '';
    public string $catatan = '';
    public string $lokasiId = '';
    public string $tujuanId = '';
    public ?string $sukses = null;

    public function mount(): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-20');
    }

    public function simpan(KontrolStok $kontrol): void
    {
        $this->sukses = null;
        $this->validate(['bahanId' => ['required'], 'jumlah' => ['required', 'numeric']]);
        $kontrol->catatStokMasuk(Auth::user(), (int) $this->bahanId, (float) $this->jumlah, $this->catatan ?: null, (int) $this->lokasiId ?: null);
        $this->reset('jumlah', 'catatan');
        $this->sukses = 'Tersimpan. Cek hasilnya di Laporan Stok.';
    }

    public function render()
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-20');

        return view('livewire.stok-masuk-screen', [
            'daftarBahan' => Bahan::query()->orderBy('nama')->get(),
            'daftarLokasi' => LokasiPenyimpanan::query()->orderBy('id')->pluck('nama', 'id'),
        ]);
    }
}
