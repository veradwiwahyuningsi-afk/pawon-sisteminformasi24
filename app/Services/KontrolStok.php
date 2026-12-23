<?php

namespace App\Services;

use App\Enums\JenisMutasi;
use App\Enums\StatusPesanan;
use App\Models\{AkunPengguna, Bahan, BahanMenu, LokasiPenyimpanan, MutasiStok, Pesanan, StokBahan};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** «control» Persediaan: UC-20, UC-21, UC-22, UC-24, TRANSFER_STOK, UC-23. */
class KontrolStok
{
    public function __construct(private KontrolAkses $akses)
    {
    }

    public function catatStokMasuk(AkunPengguna $akun, int $bahanId, float $jumlah, ?string $catatan = null, ?int $lokasiId = null): void
    {
        $this->akses->pastikanHakAkses($akun, 'UC-20');
        $jumlah = round($jumlah, 3);
        $this->wajib($jumlah > 0, 'jumlah', 'Jumlah harus lebih dari 0.');

        DB::transaction(function () use ($akun, $bahanId, $jumlah, $catatan, $lokasiId) {
            Bahan::query()->findOrFail($bahanId);
            $lokasi = $lokasiId ? LokasiPenyimpanan::query()->findOrFail($lokasiId)->id : $this->pusatId();
            [$sebelum, $sesudah] = $this->ubah($bahanId, $lokasi, $jumlah);
            $this->catat($akun, $bahanId, 'MASUK', null, $lokasi, $jumlah, $sebelum, $sesudah, $catatan);
        });
    }

    public function simpanKoreksi(AkunPengguna $akun, int $bahanId, float $stokFisik, string $alasan, ?int $lokasiId = null): void
    {
        $this->akses->pastikanHakAkses($akun, 'UC-24');
        $stokFisik = round($stokFisik, 3);
        $this->wajib($stokFisik >= 0, 'stok_fisik', 'Stok fisik tidak boleh negatif.');
        $this->wajib(trim($alasan) !== '', 'alasan', 'Alasan koreksi wajib diisi.');

        DB::transaction(function () use ($akun, $bahanId, $stokFisik, $alasan, $lokasiId) {
            Bahan::query()->findOrFail($bahanId);
            $lokasi = $lokasiId ? LokasiPenyimpanan::query()->findOrFail($lokasiId)->id : $this->pusatId();
            $selisih = round($stokFisik - (float) $this->baris($bahanId, $lokasi)->jumlah, 3);
            [$sebelum, $sesudah] = $this->ubah($bahanId, $lokasi, $selisih);
            $this->catat($akun, $bahanId, 'KOREKSI', null, $lokasi, $selisih, $sebelum, $sesudah, trim($alasan));
        });
    }

    /** ASUMSI: stok_sebelum/sesudah pada TRANSFER mencatat lokasi ASAL. */
    public function transferStok(AkunPengguna $akun, int $bahanId, int $lokasiAsalId, int $lokasiTujuanId, float $jumlah, ?string $catatan = null): void
    {
        $this->akses->pastikanHakAkses($akun, 'TRANSFER_STOK');
        $jumlah = round($jumlah, 3);
        $this->wajib($lokasiAsalId !== $lokasiTujuanId, 'lokasi_tujuan_id', 'Lokasi asal dan tujuan harus berbeda.');
        $this->wajib($jumlah > 0, 'jumlah', 'Jumlah harus lebih dari 0.');

        DB::transaction(function () use ($akun, $bahanId, $lokasiAsalId, $lokasiTujuanId, $jumlah, $catatan) {
            Bahan::query()->findOrFail($bahanId);
            LokasiPenyimpanan::query()->findOrFail($lokasiAsalId);
            LokasiPenyimpanan::query()->findOrFail($lokasiTujuanId);
            $this->wajib((float) $this->baris($bahanId, $lokasiAsalId)->jumlah >= $jumlah, 'jumlah', 'Stok lokasi asal tidak mencukupi.');

            [$sebelum, $sesudah] = $this->ubah($bahanId, $lokasiAsalId, -$jumlah);
            $this->ubah($bahanId, $lokasiTujuanId, $jumlah);
            $this->catat($akun, $bahanId, 'TRANSFER', $lokasiAsalId, $lokasiTujuanId, $jumlah, $sebelum, $sesudah, $catatan);
        });
    }

    /** UC-21. Tidak pernah memblokir pesanan (G-24); stok bisa menjadi negatif. */
    public function kurangiStokOtomatis(Pesanan $pesanan, AkunPengguna $pencatat): array
    {
        return DB::transaction(function () use ($pesanan, $pencatat) {
            $kebutuhan = [];
            foreach ($pesanan->item()->get() as $item) {
                // G-21: menu tanpa baris bahan_menu otomatis terlewati.
                foreach (BahanMenu::query()->where('menu_id', $item->menu_id)->get() as $resep) {
                    $kebutuhan[$resep->bahan_id] = ($kebutuhan[$resep->bahan_id] ?? 0) + (float) $resep->hitungKebutuhan((int) $item->jumlah);
                }
            }

            $peringatan = [];
            foreach ($kebutuhan as $bahanId => $jumlah) {
                $bahan = Bahan::query()->find($bahanId);
                if (! $bahan) {
                    continue;
                }
                $lokasi = $this->lokasiPemakaian($bahanId, (int) $pesanan->cabang_id);
                [$sebelum, $sesudah] = $this->ubah($bahanId, $lokasi, -$jumlah);
                $this->catat($pencatat, $bahanId, 'KELUAR', $lokasi, null, -$jumlah, $sebelum, $sesudah, "UC-21 pesanan #{$pesanan->id}");

                if ($sesudah <= (float) $bahan->stok_minimum) {
                    $peringatan[] = "Stok {$bahan->nama} tersisa {$sesudah} {$bahan->satuan} (minimum ".(float) $bahan->stok_minimum.').';
                }
            }

            return $peringatan;
        });
    }

    /**
     * UC-22. Kebijakan final pengembalian stok menunggu konfirmasi K-12 (G-18).
     * Yang dikembalikan adalah jumlah yang benar-benar dikurangi UC-21, agar perubahan
     * resep setelah pesanan dibuat tidak menambah stok yang tidak pernah keluar.
     */
    public function kembalikanStok(Pesanan $pesanan, AkunPengguna $pencatat, StatusPesanan $statusSebelumBatal): void
    {
        if ($statusSebelumBatal !== StatusPesanan::Menunggu) {
            return;
        }

        DB::transaction(function () use ($pesanan, $pencatat) {
            $tanda = "UC-22 pesanan #{$pesanan->id}";
            if (MutasiStok::query()->where('catatan', $tanda)->exists()) {
                return; // cegah pengembalian ganda
            }

            $keluar = MutasiStok::query()->where('catatan', "UC-21 pesanan #{$pesanan->id}")->get();
            foreach ($keluar as $m) {
                $jumlah = abs((float) $m->jumlah_perubahan);
                [$sebelum, $sesudah] = $this->ubah((int) $m->bahan_id, (int) $m->lokasi_asal_id, $jumlah);
                $this->catat($pencatat, (int) $m->bahan_id, 'PENGEMBALIAN', null, (int) $m->lokasi_asal_id, $jumlah, $sebelum, $sesudah, $tanda);
            }
        });
    }

    /** Bahan di lokasi cabang yang stoknya <= stok minimum. @return Collection<int, StokBahan> */
    public function daftarStokKritis(int $cabangId): Collection
    {
        $lokasiId = LokasiPenyimpanan::query()->where('cabang_id', $cabangId)->value('id');

        if ($lokasiId === null) {
            return collect();
        }

        return StokBahan::query()
            ->with('bahan')
            ->where('lokasi_id', $lokasiId)
            ->get()
            ->filter(fn (StokBahan $s) => $s->cekDiBawahMinimum())
            ->sortBy(fn (StokBahan $s) => (float) $s->jumlah)
            ->values();
    }

    /** @return array{jumlah: int, ringkas: string} */
    public function ringkasStokKritis(int $cabangId): array
    {
        $kritis = $this->daftarStokKritis($cabangId);
        $n = $kritis->count();

        if ($n === 0) {
            return ['jumlah' => 0, 'ringkas' => 'Semua bahan di atas stok minimum'];
        }

        return ['jumlah' => $n, 'ringkas' => $n.' bahan di bawah stok minimum'];
    }

    /** ASUMSI: RUMAH_PUSAT = lokasi_penyimpanan tanpa cabang_id. */
    private function pusatId(): int
    {
        return (int) LokasiPenyimpanan::query()->whereNull('cabang_id')->orderBy('id')->firstOrFail()->id;
    }

    private function lokasiPemakaian(int $bahanId, int $cabangId): int
    {
        $lokasi = LokasiPenyimpanan::query()->where('cabang_id', $cabangId)->value('id');
        $punyaStok = $lokasi && StokBahan::query()->where('bahan_id', $bahanId)->where('lokasi_id', $lokasi)->exists();

        return $punyaStok ? (int) $lokasi : $this->pusatId();
    }

    private function baris(int $bahanId, int $lokasiId): StokBahan
    {
        $cari = fn () => StokBahan::query()->where('bahan_id', $bahanId)->where('lokasi_id', $lokasiId)->lockForUpdate()->first();

        if ($baris = $cari()) {
            return $baris;
        }
        (new StokBahan())->forceFill(['bahan_id' => $bahanId, 'lokasi_id' => $lokasiId, 'jumlah' => 0])->save();

        return $cari();
    }

    /** @return array{0: float, 1: float} stok sebelum dan sesudah */
    private function ubah(int $bahanId, int $lokasiId, float $selisih): array
    {
        $sebelum = (float) $this->baris($bahanId, $lokasiId)->jumlah;
        $sesudah = round($sebelum + $selisih, 3);
        StokBahan::query()->where('bahan_id', $bahanId)->where('lokasi_id', $lokasiId)->update(['jumlah' => $sesudah]);

        return [$sebelum, $sesudah];
    }

    private function catat(AkunPengguna $akun, int $bahanId, string $jenis, ?int $asal, ?int $tujuan, float $jumlah, float $sebelum, float $sesudah, ?string $catatan): void
    {
        // Mencocokkan nama atau nilai case enum tanpa menebak kapitalisasinya.
        $case = collect(JenisMutasi::cases())->first(fn ($c) => strcasecmp($c->name, $jenis) === 0 || strcasecmp($c->value, $jenis) === 0);

        (new MutasiStok())->forceFill([
            'bahan_id' => $bahanId,
            'lokasi_asal_id' => $asal,
            'lokasi_tujuan_id' => $tujuan,
            'jenis' => $case,
            'jumlah_perubahan' => $jumlah,
            'stok_sebelum' => $sebelum,
            'stok_sesudah' => $sesudah,
            'catatan' => $catatan,
            'dicatat_oleh' => $akun->id,
        ])->save();
    }

    private function wajib(bool $syarat, string $kolom, string $pesan): void
    {
        if (! $syarat) {
            throw ValidationException::withMessages([$kolom => $pesan]);
        }
    }
}