<?php

namespace App\Livewire;

use App\Models\{Bahan, LokasiPenyimpanan};
use App\Services\{KontrolAkses, KontrolStok};
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «boundary» UC-24. */
#[Layout('components.layouts.mobile')]
class KoreksiStokScreen extends Component
{
    public string $bahanId = '';
    public string $jumlah = '';
    public string $catatan = '';
    public string $lokasiId = '';
    public string $tujuanId = '';
    public ?string $sukses = null;

    public function mount(): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-24');
    }

    public function simpan(KontrolStok $kontrol): void
    {
        $this->sukses = null;
        $this->validate(['bahanId' => ['required'], 'jumlah' => ['required', 'numeric']]);
        $kontrol->simpanKoreksi(Auth::user(), (int) $this->bahanId, (float) $this->jumlah, $this->catatan, (int) $this->lokasiId ?: null);
        $this->reset('jumlah', 'catatan');
        $this->sukses = 'Tersimpan. Cek hasilnya di Laporan Stok.';
    }

    public function render()
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-24');

        return view('livewire.koreksi-stok-screen', [
            'daftarBahan' => Bahan::query()->orderBy('nama')->get(),
            'daftarLokasi' => LokasiPenyimpanan::query()->orderBy('id')->pluck('nama', 'id'),
        ]);
    }
}
