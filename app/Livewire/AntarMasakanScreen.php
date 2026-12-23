<?php

namespace App\Livewire;

use App\Models\Cabang;
use App\Models\Pesanan;
use App\Services\KontrolAkses;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** «boundary» Halaman Antar Masakan ke Meja (UC-04, khusus Pelayan). */
#[Layout('components.layouts.mobile')]
class AntarMasakanScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    public ?string $sukses = null;

    public ?string $galat = null;

    public function mount(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-04');
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id') ?? 0);
    }

    /**
     * [KONFIRMASI G-26] Status pesanan setelah diantar belum diputuskan di UML v26.
     * Penanda pengantaran disimpan sementara pada sesi pengguna tanpa menambah status/kolom baru.
     */
    public function tandaiTerantar(int $pesananId): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-04');

        $this->galat = null;
        $this->sukses = null;

        $pesanan = Pesanan::query()->siapAntar()->findOrFail($pesananId);
        app(KontrolAkses::class)->pastikanCabang($akun, $pesanan->cabang_id);

        $kunci = $this->kunciSesi();
        $terantar = session()->get($kunci, []);
        $terantar[] = $pesanan->id;
        session()->put($kunci, array_values(array_unique($terantar)));

        $meja = str_pad((string) $pesanan->nomor_meja, 2, '0', STR_PAD_LEFT);
        $this->sukses = "Meja {$meja} ({$pesanan->posisi_meja->value}) tercatat sudah terantar.";
    }

    private function kunciSesi(): string
    {
        // [KONFIRMASI G-26] Kunci sesi per cabang untuk penanda pengantaran sementara.
        return "pawon.uc04.terantar.{$this->cabangId}";
    }

    public function render()
    {
        $cabang = Cabang::query()->find($this->cabangId);
        $terantarIds = session()->get($this->kunciSesi(), []);

        $semuaSiap = Pesanan::query()
            ->with(['item.menu'])
            ->where('cabang_id', $this->cabangId)
            ->siapAntar()
            ->orderBy('waktu_siap')
            ->orderBy('id')
            ->get();

        $belumDiantar = $semuaSiap->reject(fn (Pesanan $p) => in_array($p->id, $terantarIds, true))->values();
        $sudahDiantar = $semuaSiap->filter(fn (Pesanan $p) => in_array($p->id, $terantarIds, true))->values();

        return view('livewire.antar-masakan-screen', [
            'labelCabang' => $cabang?->label ?? 'Cabang Aktif',
            'belumDiantar' => $belumDiantar,
            'sudahDiantar' => $sudahDiantar,
        ]);
    }
}