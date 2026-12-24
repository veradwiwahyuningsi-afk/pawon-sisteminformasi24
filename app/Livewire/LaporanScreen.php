<?php

namespace App\Livewire;

use App\Models\{Cabang, LokasiPenyimpanan, MutasiStok, StokBahan, Transaksi};
use App\Services\{KontrolAkses, KontrolRekap};
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\{Layout, Locked};
use Livewire\Component;

#[Layout('components.layouts.mobile')]
class LaporanScreen extends Component
{
    public const UC = ['omzet' => 'UC-09', 'terlaris' => 'UC-15', 'riwayat' => 'UC-17', 'stok' => 'UC-23', 'ekspor' => 'UC-10'];

    #[Locked]
    public string $jenis = 'omzet';

    public int $cabangId = 0;
    public string $dari = '';
    public string $sampai = '';

    /** Pesan peringatan periode (ditampilkan di layar, bukan galat 500). */
    public string $pesanPeriode = '';

    public function mount(string $jenis): void
    {
        abort_unless(isset(self::UC[$jenis]), 404);
        $this->jenis = $jenis;
        $akun = Auth::user();
        $this->cabangId = (int) ($akun->cabang_id ?? Cabang::query()->orderBy('id')->value('id'));
        $this->dari = $this->sampai = now()->toDateString();
    }

    /** Navigasi tanggal: mundur/maju satu hari (periode menjadi satu hari). */
    public function geserHari(int $n): void
    {
        $dasar = strtotime($this->dari) ?: time();
        $this->dari = $this->sampai = date('Y-m-d', strtotime(($n < 0 ? '-1' : '+1').' day', $dasar));
    }

    public function render(KontrolRekap $rekap)
    {
        // Diperiksa di setiap request, bukan hanya saat mount.
        app(KontrolAkses::class)->pastikanHakAkses(Auth::user(), self::UC[$this->jenis]);

        // Staf bercabang tidak boleh memilih cabang lain lewat manipulasi request Livewire.
        app(KontrolAkses::class)->pastikanCabang(Auth::user(), $this->cabangId);
        $this->rapikanPeriode();

        $data = ['cabangList' => Cabang::query()
            ->when(Auth::user()->cabang_id, fn ($q, $id) => $q->whereKey($id))
            ->orderBy('id')->get()];

        if ($this->jenis === 'stok') {
            $data['stok'] = StokBahan::query()->with('bahan')->whereHas('bahan')->orderBy('lokasi_id')->get();
            $data['lokasi'] = LokasiPenyimpanan::query()->pluck('nama', 'id');
            $data['mutasi'] = MutasiStok::query()->latest('id')->limit(20)->get();
        } else {
            $trx = $rekap->transaksi($this->cabangId, $this->dari, $this->sampai)
                ->with('pesanan.item.menu')->latest('waktu_bayar')->get();
            $data['trx'] = $trx;
            $data['omzet'] = app(\App\Services\KontrolLaporan::class)->omzetPeriode($this->cabangId, $this->dari, $this->sampai);
            $data['pernah'] = Transaksi::query()->where('cabang_id', $this->cabangId)->exists();
            $data['terlaris'] = $rekap->terlaris($this->cabangId, $this->dari, $this->sampai);
        }

        return view('livewire.laporan-screen', $data);
    }

    /** Tanggal tak valid kembali ke hari ini; dari > sampai ditukar dan diberi pesan. */
    private function rapikanPeriode(): void
    {
        $sah = fn (string $v) => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        $this->pesanPeriode = '';

        if (! $sah($this->dari) || ! $sah($this->sampai)) {
            $this->dari = $this->sampai = now()->toDateString();
            $this->pesanPeriode = 'Tanggal tidak valid. Periode dikembalikan ke hari ini.';
        } elseif ($this->dari > $this->sampai) {
            [$this->dari, $this->sampai] = [$this->sampai, $this->dari];
            $this->pesanPeriode = 'Tanggal awal lebih besar dari tanggal akhir. Urutan ditukar.';
        }
    }
}
