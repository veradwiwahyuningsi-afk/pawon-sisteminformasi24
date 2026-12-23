<?php

namespace App\Livewire;

use App\Enums\StatusPesanan;
use App\Models\Cabang;
use App\Models\Pesanan;
use App\Services\KontrolAkses;
use App\Services\KontrolPesanan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** «boundary» Halaman Perbarui Status Masak (UC-13, khusus Koki). */
#[Layout('components.layouts.mobile')]
class StatusMasakScreen extends Component
{
    #[Locked]
    public int $cabangId = 0;

    #[Url(as: 'pesanan')]
    public ?int $pesananId = null;

    public ?string $sukses = null;

    public ?string $galat = null;

    /** @var array{nomor_meja: string, posisi_meja: string}|null */
    public ?array $notifSiapAntar = null;

    public function mount(): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-13');
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id') ?? 0);
    }

    public function pilihPesanan(int $id): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-13');
        $this->pesananId = $id;
        $this->sukses = null;
        $this->galat = null;
        $this->notifSiapAntar = null;
    }

    public function mulaiMasak(int $id): void
    {
        $this->ubahBerurutan($id, StatusPesanan::Menunggu, 'Status: Dimasak');
    }

    public function selesaiDimasak(int $id): void
    {
        $this->ubahBerurutan($id, StatusPesanan::Dimasak, 'Status: Siap Antar');
    }

    private function ubahBerurutan(int $id, StatusPesanan $statusHarapan, string $pesanSukses): void
    {
        $akun = Auth::user();
        app(KontrolAkses::class)->pastikanHakAkses($akun, 'UC-13');

        $this->resetValidation();
        $this->galat = null;
        $this->sukses = null;
        $this->notifSiapAntar = null;

        try {
            $pesanan = Pesanan::query()->findOrFail($id);
            app(KontrolAkses::class)->pastikanCabang($akun, $pesanan->cabang_id);

            if ($pesanan->status !== $statusHarapan) {
                throw ValidationException::withMessages([
                    'status' => "Aksi tidak valid: pesanan sedang berstatus {$pesanan->status->value}.",
                ]);
            }

            $diperbarui = app(KontrolPesanan::class)->ubahStatusMasak($akun, $id);
            $this->pesananId = $diperbarui->id;
            $this->sukses = $pesanSukses;

            if ($diperbarui->status === StatusPesanan::SiapAntar) {
                $this->notifSiapAntar = [
                    'nomor_meja' => str_pad((string) $diperbarui->nomor_meja, 2, '0', STR_PAD_LEFT),
                    'posisi_meja' => $diperbarui->posisi_meja->value,
                ];
            }
        } catch (ValidationException $e) {
            $this->galat = collect($e->errors())->flatten()->first();
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }
        }
    }

    public function render()
    {
        $cabang = Cabang::query()->find($this->cabangId);
        $antrean = Pesanan::query()
            ->with(['item.menu'])
            ->where('cabang_id', $this->cabangId)
            ->antreanDapurFifo()
            ->get();

        $posisiFifo = null;
        $aktif = null;

        if ($this->pesananId !== null) {
            $aktif = Pesanan::query()
                ->with(['item.menu'])
                ->where('cabang_id', $this->cabangId)
                ->find($this->pesananId);
        }

        if ($aktif === null && $antrean->isNotEmpty()) {
            $aktif = $antrean->first();
            $this->pesananId = $aktif->id;
        }

        if ($aktif !== null) {
            $idx = $antrean->search(fn (Pesanan $p) => $p->id === $aktif->id);
            $posisiFifo = $idx === false ? null : $idx + 1;
        }

        return view('livewire.status-masak-screen', [
            'labelCabang' => $cabang?->label ?? 'Cabang Aktif',
            'antrean' => $antrean,
            'aktif' => $aktif,
            'posisiFifo' => $posisiFifo,
        ]);
    }
}