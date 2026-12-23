<?php

namespace App\Livewire;

use App\Models\Cabang;
use App\Services\KontrolAkses;
use App\Services\KontrolLaporan;
use App\Services\KontrolStok;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» Beranda per peran (UC-11) + kartu Omzet (UC-09) + Stok Kritis (UC-23) + tile Transfer Stok. */
#[Layout('components.layouts.mobile')]
class BerandaScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    public function mount(): void
    {
        $akun = Auth::user();
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id') ?? 0);
    }

    public function pilihCabang(int $id): void
    {
        if (! Auth::user()->bisaPilihCabang()) {
            return;
        }

        if (Cabang::query()->whereKey($id)->exists()) {
            $this->cabangId = $id;
        }
    }

    public function keluar(): void
    {
        app(KontrolAkses::class)->akhiriSesi();
        $this->redirectRoute('login');
    }

    public function render()
    {
        $akun = Auth::user();
        $akses = app(KontrolAkses::class);
        $menu = $akses->menuUntukPeran($akun);
        $bisaPilih = $akun->bisaPilihCabang();

        $chip = Cabang::query()->orderBy('id')->get()
            ->filter(fn (Cabang $c) => $bisaPilih || $c->id === $this->cabangId)
            ->map(fn (Cabang $c) => [
                'id' => $c->id,
                'label' => $c->label,
                'aktif' => $c->id === $this->cabangId,
                'kelas' => $c->id === $this->cabangId ? 'chip on' : 'chip',
            ])->values()->all();

        $kartuOmzet = null;
        if ($akses->verifikasiHakAkses($akun, 'UC-09')) {
            $rekap = app(KontrolLaporan::class)->rekapOmzetHarian($this->cabangId);
            $kartuOmzet = [
                'nilai' => $rekap['pernah'] ? Rupiah::format($rekap['total']) : 'Belum tercatat',
                'path' => config('menu_beranda.kartu.omzet.path'),
            ];
        }

        $kartuStok = null;
        if ($akses->verifikasiHakAkses($akun, 'UC-23')) {
            $stok = app(KontrolStok::class)->ringkasStokKritis($this->cabangId);
            $kartuStok = [
                'kelas' => $stok['jumlah'] > 0 ? 'omzet kritis' : 'omzet',
                'ikon' => $stok['jumlah'] > 0 ? 'warn' : 'box',
                'ringkas' => $stok['ringkas'],
                'path' => config('menu_beranda.kartu.stok_kritis.path'),
            ];
        }

        $nav = array_map(fn (array $n) => $n + ['kelas' => $n['path'] === '/' ? 'on' : ''], $menu['nav']);

        return view('livewire.beranda-screen', [
            'peran' => $akun->peran->value,
            'bisaPilihCabang' => $bisaPilih,
            'cabangList' => $chip,
            'kartuOmzet' => $kartuOmzet,
            'kartuStok' => $kartuStok,
            'kelasHero' => $kartuOmzet ? 'hero' : 'hero polos',
            'grupMenu' => $menu['grup'],
            'nav' => $nav,
            'jumlahNav' => count($nav),
        ]);
    }
}
