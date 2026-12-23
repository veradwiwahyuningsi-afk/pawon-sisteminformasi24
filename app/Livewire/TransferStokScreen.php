<?php

namespace App\Livewire;

use App\Models\{Bahan, LokasiPenyimpanan};
use App\Services\{KontrolAkses, KontrolStok};
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «boundary» TRANSFER_STOK. */
#[Layout('components.layouts.mobile')]
class TransferStokScreen extends Component
{
    public string $bahanId = '';
    public string $jumlah = '';
    public string $catatan = '';
    public string $lokasiId = '';
    public string $tujuanId = '';
    public ?string $sukses = null;

    public function mount(): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'TRANSFER_STOK');
    }

    public function simpan(KontrolStok $kontrol): void
    {
        $this->sukses = null;
        $this->validate(['bahanId' => ['required'], 'jumlah' => ['required', 'numeric'], 'lokasiId' => ['required'], 'tujuanId' => ['required']]);
        $kontrol->transferStok(Auth::user(), (int) $this->bahanId, (int) $this->lokasiId, (int) $this->tujuanId, (float) $this->jumlah, $this->catatan ?: null);
        $this->reset('jumlah', 'catatan');
        $this->sukses = 'Tersimpan. Cek hasilnya di Laporan Stok.';
    }

    public function render()
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'TRANSFER_STOK');

        return view('livewire.transfer-stok-screen', [
            'daftarBahan' => Bahan::query()->orderBy('nama')->get(),
            'daftarLokasi' => LokasiPenyimpanan::query()->orderBy('id')->pluck('nama', 'id'),
        ]);
    }
}
