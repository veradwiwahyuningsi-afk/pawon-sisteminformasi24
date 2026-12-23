<?php

namespace App\Services;

use App\Enums\KondisiMasakanBatal;
use App\Enums\PosisiMeja;
use App\Enums\StatusPesanan;
use App\Models\AkunPengguna;
use App\Models\MenuCabang;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** «control» UC-02 Catat Pesanan, UC-13 Status Masak, UC-07 Batalkan Pesanan. */
class KontrolPesanan
{
    public function __construct(private KontrolAkses $akses)
    {
    }

    /**
     * @param  array<int, array{menu_id: int, jumlah: int, varian?: ?string, harga?: ?int}>  $item
     */
    public function buatPesanan(AkunPengguna $akun, int $cabangId, int $nomorMeja, PosisiMeja $posisi, array $item): Pesanan
    {
        $this->akses->pastikanHakAkses($akun, 'UC-02');
        $this->akses->pastikanCabang($akun, $cabangId);

        Validator::make(['nomor_meja' => $nomorMeja, 'item' => $item], [
            'nomor_meja' => 'required|integer|min:1',
            'item' => 'required|array|min:1',
            'item.*.menu_id' => 'required|integer',
            'item.*.jumlah' => 'required|integer|min:1|max:999', // 999 = batas teknis, bukan aturan usaha
            'item.*.varian' => 'nullable|string',
            'item.*.harga' => 'nullable|integer|min:0',
        ])->validate();

        return DB::transaction(function () use ($akun, $cabangId, $nomorMeja, $posisi, $item) {
            $pesanan = Pesanan::create([
                'cabang_id' => $cabangId,
                'dibuat_oleh' => $akun->id,
                'nomor_meja' => $nomorMeja,
                'posisi_meja' => $posisi,
                'status' => StatusPesanan::Menunggu,
                'waktu_pesan' => now(),
            ]);

            $total = 0;
            foreach ($item as $baris) {
                $data = $this->siapkanBaris($cabangId, $baris);
                $pesanan->item()->create($data);
                $total += $data['subtotal'];
            }

            $pesanan->update(['total_harga' => $total]);

            return $pesanan;
        });
    }

    public function ubahStatusMasak(AkunPengguna $akun, int $pesananId): Pesanan
    {
        $this->akses->pastikanHakAkses($akun, 'UC-13');

        return DB::transaction(function () use ($akun, $pesananId) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesananId);
            $this->akses->pastikanCabang($akun, $pesanan->cabang_id);

            $tujuan = $pesanan->status->transisiMasakBerikutnya()
                ?? throw ValidationException::withMessages([
                    'status' => "Transisi status tidak valid dari {$pesanan->status->value}.",
                ]);

            $atribut = ['status' => $tujuan->value];
            if ($tujuan === StatusPesanan::SiapAntar) {
                $atribut['waktu_siap'] = now();
            }

            $pesanan->perbaruiJikaStatusTetap($atribut);

            return $pesanan;
        });
    }

    public function batalkan(AkunPengguna $akun, int $pesananId, string $alasan, ?KondisiMasakanBatal $kondisi = null): Pesanan
    {
        $this->akses->pastikanHakAkses($akun, 'UC-07');

        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan_pembatalan' => 'Alasan pembatalan wajib diisi']);
        }

        return DB::transaction(function () use ($akun, $pesananId, $alasan, $kondisi) {
            $pesanan = Pesanan::query()->lockForUpdate()->findOrFail($pesananId);
            $this->akses->pastikanCabang($akun, $pesanan->cabang_id);

            if (! $pesanan->status->bisaDibatalkan()) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan berstatus {$pesanan->status->value} tidak dapat dibatalkan.",
                ]);
            }

            // [ASUMSI - PERLU KONFIRMASI PEMILIK] kondisi masakan boleh kosong (mis. belum dimasak).
            $pesanan->perbaruiJikaStatusTetap([
                'status' => StatusPesanan::Dibatalkan->value,
                'alasan_pembatalan' => $alasan,
                'kondisi_masakan_batal' => $kondisi?->value,
            ]);

            return $pesanan;
        });
    }

    // UC-04 Antar Masakan ke Meja: [KONFIRMASI G-26] status pesanan setelah diantar belum
    // diputuskan di UML. Karena itu tidak ada status, kolom, atau method mutasi baru untuk UC-04;
    // daftar siap antar cukup dibaca lewat Pesanan::siapAntar().

    /** Harga SELALU dari database; input harga hanya untuk menu berharga dinamis. */
    private function siapkanBaris(int $cabangId, array $baris): array
    {
        $menuCabang = MenuCabang::query()->with('menu')
            ->where('cabang_id', $cabangId)
            ->where('menu_id', $baris['menu_id'])
            ->where('tersedia', true)
            ->first()
            ?? throw ValidationException::withMessages(['item' => 'Menu tidak tersedia di cabang ini.']);

        $menu = $menuCabang->menu;
        $harga = (int) $menuCabang->harga;
        $hargaInput = isset($baris['harga']) ? (int) $baris['harga'] : null;

        if ($menu->harga_min !== null && $menu->harga_maks !== null) {
            $harga = $hargaInput ?? $harga;
            if ($harga < $menu->harga_min || $harga > $menu->harga_maks) {
                throw ValidationException::withMessages([
                    'item' => "Harga {$menu->nama} harus antara {$menu->harga_min} dan {$menu->harga_maks}.",
                ]);
            }
        } elseif ($hargaInput !== null && $hargaInput !== $harga) {
            throw ValidationException::withMessages(['item' => "Harga {$menu->nama} tidak boleh diubah."]);
        }

        // [ASUMSI - PERLU KONFIRMASI PEMILIK] menu bervarian wajib dipilih variannya.
        $varian = $baris['varian'] ?? null;
        $pilihan = $menu->varian ?? [];
        if ($pilihan === [] ? $varian !== null : ! in_array($varian, $pilihan, true)) {
            throw ValidationException::withMessages(['item' => "Varian {$menu->nama} tidak valid."]);
        }

        $jumlah = (int) $baris['jumlah'];

        return [
            'menu_id' => $menu->id,
            'varian' => $varian,
            'jumlah' => $jumlah,
            'harga_satuan' => $harga,
            'subtotal' => $harga * $jumlah,
        ];
    }
}
