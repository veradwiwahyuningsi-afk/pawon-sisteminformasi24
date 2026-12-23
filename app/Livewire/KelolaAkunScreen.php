<?php

namespace App\Livewire;

use App\Models\{AkunPengguna, Cabang};
use App\Services\{KontrolAkses, KontrolAkun};
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** «boundary» UC-19. */
#[Layout('components.layouts.mobile')]
class KelolaAkunScreen extends Component
{
    public string $nama = '';
    public string $username = '';
    public string $pin = '';
    public array $peran = [];
    public string $cabangId = '';
    public ?int $ubahId = null;
    public array $peranUbah = [];
    public array $pinBaru = [];
    public ?string $sukses = null;

    public function mount(): void
    {
        $this->periksa();
    }

    public function simpan(KontrolAkun $kontrol): void
    {
        $this->mulai();
        $kontrol->simpanAkun(Auth::user(), $this->only('nama', 'username', 'pin', 'peran') + ['cabang_id' => $this->cabangId]);
        $this->reset('nama', 'username', 'pin', 'peran', 'cabangId');
        $this->sukses = 'Akun dibuat.';
    }

    public function pilihUbah(int $id): void
    {
        $this->periksa();
        $this->ubahId = $id;
        $this->peranUbah = array_map(fn ($p) => $p->value, AkunPengguna::query()->findOrFail($id)->daftarPeran());
    }

    public function simpanPeran(KontrolAkun $kontrol): void
    {
        $this->mulai();
        $kontrol->ubahPeran(Auth::user(), (int) $this->ubahId, $this->peranUbah);
        $this->reset('ubahId', 'peranUbah');
        $this->sukses = 'Peran diperbarui.';
    }

    public function ubahAktif(KontrolAkun $kontrol, int $id, bool $aktif): void
    {
        $this->mulai();
        $aktif ? $kontrol->aktifkanAkun(Auth::user(), $id) : $kontrol->nonaktifkanAkun(Auth::user(), $id);
        $this->sukses = $aktif ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.';
    }

    public function resetPin(KontrolAkun $kontrol, int $id): void
    {
        $this->mulai();
        $kontrol->resetPin(Auth::user(), $id, $this->pinBaru[$id] ?? '');
        unset($this->pinBaru[$id]);
        $this->sukses = 'PIN diganti.';
    }

    private function periksa(): void
    {
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), 'UC-19');
    }

    private function mulai(): void
    {
        $this->sukses = null;
        $this->resetValidation();
    }

    public function render()
    {
        $this->periksa();

        return view('livewire.kelola-akun-screen', [
            'daftar' => AkunPengguna::query()->orderBy('nama')->get(),
            'cabangList' => Cabang::query()->orderBy('id')->get(),
        ]);
    }
}
