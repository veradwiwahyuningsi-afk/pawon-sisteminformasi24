<?php

namespace App\Livewire;

use App\Enums\StatusPesanan;
use App\Models\Cabang;
use App\Models\Pesanan;
use App\Services\KontrolAkses;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» Halaman Antrean Dapur FIFO (UC-03). */
#[Layout('components.layouts.mobile')]
class AntreanDapurScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    public string $filterStatus = 'Semua';

    public function mount(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-03');
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id') ?? 0);
    }

    public function pilihFilter(string $status): void
    {
        if (in_array($status, ['Semua', StatusPesanan::Menunggu->value, StatusPesanan::Dimasak->value], true)) {
            $this->filterStatus = $status;
        }
    }

    public function render()
    {
        $akun = Auth::user();
        $akses = app(KontrolAkses::class);
        $cabang = Cabang::query()->find($this->cabangId);
        $bisaKelolaStatus = $akses->verifikasiHakAkses($akun, 'UC-13');

        $antreanPenuh = Pesanan::query()
            ->with(['item.menu'])
            ->where('cabang_id', $this->cabangId)
            ->antreanDapurFifo()
            ->get();

        $jumlahMenunggu = $antreanPenuh->where('status', StatusPesanan::Menunggu)->count();
        $jumlahDimasak = $antreanPenuh->where('status', StatusPesanan::Dimasak)->count();

        $sekarang = now();
        $kartu = $antreanPenuh->values()->map(function (Pesanan $p, int $idx) use ($sekarang) {
            $mulai = $p->waktu_pesan ?? $p->created_at;
            $menitTunggu = max(0, (int) floor($mulai->diffInMinutes($sekarang)));

            return [
                'id' => $p->id,
                'urut' => $idx + 1,
                'nomor_meja' => str_pad((string) $p->nomor_meja, 2, '0', STR_PAD_LEFT),
                'posisi_meja' => $p->posisi_meja->value,
                'status' => $p->status->value,
                'is_dimasak' => $p->status === StatusPesanan::Dimasak,
                'waktu_tunggu' => $menitTunggu === 0 ? 'Baru masuk' : "{$menitTunggu} mnt tunggu",
                'item' => $p->item->map(fn ($it) => [
                    'jumlah' => $it->jumlah,
                    'nama' => $it->menu?->nama ?? 'Menu',
                    'varian' => $it->varian,
                ])->all(),
            ];
        });

        $tampil = $kartu->filter(
            fn (array $k) => $this->filterStatus === 'Semua' || $k['status'] === $this->filterStatus
        )->values()->all();

        return view('livewire.antrean-dapur-screen', [
            'peran' => $akun->peran->value,
            'labelCabang' => $cabang?->label ?? 'Cabang Aktif',
            'jumlahMenunggu' => $jumlahMenunggu,
            'jumlahDimasak' => $jumlahDimasak,
            'daftarAntrean' => $tampil,
            'bisaKelolaStatus' => $bisaKelolaStatus,
        ]);
    }
}