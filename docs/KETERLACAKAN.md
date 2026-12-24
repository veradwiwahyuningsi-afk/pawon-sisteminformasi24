# Keterlacakan (UML v27)

Sequence: halaman "Seq UC-xx" di UML. Kolom wawancara mengikuti RTM UML (A1-A4 = jawaban wawancara).

| UC | Wawancara / usulan | Kelas di UML | Kelas di kode | Tabel | Tes |
|---|---|---|---|---|---|
| UC-01 Kelola katalog | menu & gorengan; "menu yang ready" (sebagian) | Halaman/Kontrol Katalog | KatalogMenuScreen, KontrolMenu | menu, menu_cabang | KatalogMenuTest |
| UC-02 Catat pesanan meja | A1: nomor & posisi meja; ganti nota = usulan | HalamanPesananMeja, KontrolPesanan | CatatPesananScreen, KontrolPesanan | pesanan, item_pesanan | CatatPesananUc02Test |
| UC-03 Antrean dapur | A1: masak satuan 2-3 menit; layar = usulan | HalamanAntreanDapur, KontrolAntrean | AntreanDapurScreen, KontrolPesanan | pesanan | TransaksiKeamanan: antrean_dapur_fifo |
| UC-04 Antar ke meja | A1 | HalamanStatusSaji, KontrolStatus | AntarMasakanScreen | pesanan | AlurTransaksiEndToEndTest |
| UC-06 Hitung & bayar | A2, A3; tunai/QRIS | HalamanKasir, KontrolTransaksi | HitungBayarScreen, KontrolPembayaran | transaksi | TransaksiKeamanan: bayar_menghitung_kembalian |
| UC-07 Batal offline | A3 (lisan) | HalamanVoid, KontrolVoid | BatalkanPesananScreen, KontrolPesanan | pesanan | AlurTransaksiEndToEnd: pembatalan_uc07 |
| UC-09 Omzet harian | A4 | HalamanLaporanOmzet, KontrolLaporan | LaporanScreen, KontrolLaporan | transaksi, v_rekap_omzet_harian | LaporanDanEkspor, LaporanProcedureTest |
| UC-10 Ekspor PDF | usulan (G-05) | HalamanEkspor | LaporanScreen, KontrolRekap | transaksi | LaporanDanEksporTest (akses) |
| UC-11 Verifikasi hak akses | A2 (sebagian) | KontrolAkses | KontrolAkses | akun_pengguna | AlurUtama: hak_akses_ditolak |
| UC-12 Tandai menu habis | A3: stok menu habis | HalamanKatalog, KontrolKatalog | TandaiHabisScreen, KontrolMenu | menu_cabang | TandaiHabisTest |
| UC-13 Status masak | turunan A1 (usulan analis) | KontrolStatus | StatusMasakScreen, KontrolPesanan | pesanan | status_masak_berurutan_ketat |
| UC-15 Menu terlaris | A4: Utama=Pecel, Klaten=Nasi Goreng | HalamanLaporanOmzet, KontrolLaporan | LaporanScreen, KontrolRekap | item_pesanan | tidak ditemukan tes khusus |
| UC-16 Login | usulan (G-14) | HalamanLogin | LoginScreen, KontrolAkses | akun_pengguna | Batch1Test |
| UC-17 Riwayat transaksi | usulan (G-15) | HalamanRiwayatTransaksi | LaporanScreen, KontrolRekap | transaksi | tidak ditemukan tes khusus |
| UC-18 Data bahan | usulan | HalamanBahan, KontrolBahan | KelolaBahanScreen, KontrolBahan | bahan, bahan_menu | KelolaBahanTest |
| UC-19 Akun & peran | usulan | HalamanKelolaAkun, KontrolAkun | KelolaAkunScreen, KontrolAkun | akun_pengguna, akun_peran | KelolaAkunTest |
| UC-20 Stok masuk | usulan | HalamanStokMasuk, KontrolStok | StokMasukScreen, KontrolStok | stok_bahan, mutasi_stok | PersediaanStok: bb34, bb35 |
| UC-21 Kurangi stok otomatis | usulan | KontrolStok | KontrolStok | stok_bahan, mutasi_stok | PersediaanStok: bb42, bb43 |
| UC-22 Kembalikan stok batal | usulan; BELUM diputuskan pemilik | KontrolVoid, KontrolStok | KontrolPesanan, KontrolStok | stok_bahan, mutasi_stok | PersediaanStok: bb44, bb45 |
| UC-23 Laporan stok | usulan | HalamanLaporanStok | LaporanScreen | stok_bahan | KelolaBahan: laporan_stok_tetap_terbuka |
| UC-24 Koreksi stok | usulan | HalamanKoreksiStok | KoreksiStokScreen, KontrolStok | stok_bahan, mutasi_stok | PersediaanStok: bb38, bb39 |

UC-05, 08, 14 (kanal online) dan cetak struk di luar lingkup (keputusan v26, K-02 dan K-05).

## Padanan nama kelas

| UML | Kode |
|---|---|
| HalamanLogin | LoginScreen |
| HalamanPesananMeja | CatatPesananScreen |
| HalamanAntreanDapur | AntreanDapurScreen |
| HalamanStatusSaji | StatusMasakScreen, AntarMasakanScreen |
| HalamanKasir | HitungBayarScreen |
| HalamanVoid | BatalkanPesananScreen |
| HalamanKatalog | KatalogMenuScreen, TandaiHabisScreen |
| HalamanLaporanOmzet, HalamanEkspor, HalamanRiwayatTransaksi, HalamanLaporanStok | LaporanScreen |
| HalamanKelolaAkun | KelolaAkunScreen |
| HalamanBahan | KelolaBahanScreen |
| HalamanStokMasuk | StokMasukScreen |
| HalamanKoreksiStok | KoreksiStokScreen |
| KontrolKatalog | KontrolMenu |
| KontrolAntrean, KontrolStatus, KontrolVoid | KontrolPesanan |
| KontrolTransaksi | KontrolPembayaran |
| AntreanDapur (entity) | tidak ada kelas; query atas Pesanan |
| LaporanOmzet (entity) | tidak ada kelas; VIEW v_rekap_omzet_harian |

## Pertanyaan terbuka untuk pemilik

| Pertanyaan | Jawaban |
|---|---|
| Harga Gorengan (1.000 atau 2.000)? | |
| Harga Susu (5.000 atau 6.000), dan apakah sama dengan Es Susu? | |
| Harga Paha (6.000 atau mengikuti harga ayam 5.000-11.000)? | |
| Es Good Day dan Nasi Goreng: dijual di mana, harganya? | |
| Pesanan batal: stok dikembalikan? | |
| Nama usaha yang benar, dan apakah menjual ayam goreng? | |
| Takaran tiap bahan per porsi? | |

## Pengesahan keputusan v26

Saya menyatakan keputusan K-01 (cabang Klaten), K-02 (tanpa Shopee Food/GrabFood), K-03 (dua transkrip satu pemilik), K-04 (stok terpusat di rumah pemilik), K-05 (tanpa cetak struk) dan jawaban di atas benar.

Nama: ____________  Tanggal: ________  Tanda tangan: ____________
