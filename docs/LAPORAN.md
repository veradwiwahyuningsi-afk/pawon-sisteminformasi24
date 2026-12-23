# Keterlacakan
| UC | Boundary | Control | Entity | Test |
|---|---|---|---|---|
| 02, 07 | CatatPesananScreen, BatalkanPesananScreen | KontrolPesanan | Pesanan, ItemPesanan | AlurTransaksiEndToEndTest |
| 03, 13, 04 | AntreanDapur/StatusMasak/AntarMasakanScreen | KontrolPesanan (13) | Pesanan | AlurTransaksiEndToEndTest |
| 06 | HitungBayarScreen | KontrolPembayaran | Transaksi | AlurTransaksiEndToEndTest |
| 09, 10, 15, 17 | LaporanScreen | KontrolRekap | Transaksi, ItemPesanan | LaporanDanEksporTest |
| 23 | LaporanScreen | (query baca) | StokBahan, MutasiStok | LaporanDanEksporTest (akses saja) |
| 12 | TandaiHabisScreen | KontrolMenu | MenuCabang | TandaiHabisTest |
| 01, 18, 19, 20, 24, Transfer | belum dibuat | - | - | - |

# Black Box (Actual: [ISI SETELAH UJI MANUAL DI LOKAL], Status: Belum diuji)
| ID | UC | Teknik | Skenario dan input | Expected | Actual | Status |
|---|---|---|---|---|---|---|
| BB-01 | Login | EP valid | akun pemilik, PIN benar | Masuk Beranda | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-02 | Login | EP invalid | akun pemilik, PIN salah | Ditolak, pesan galat | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-03 | 12 | EP | Tandai Soto habis | Soto terkunci di Catat Pesanan | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-04 | 23 | BVA | stok = minimum | Label Kritis | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-05 | 23 | BVA | stok = minimum + 1 | Tidak kritis | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-06 | 02 | BVA invalid | meja 0, 1 Soto | Ditolak | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-07 | 02 | BVA valid | meja 1, 1 Soto | Status Menunggu, Rp5.000 | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-08 | 02 | EP invalid | harga Paha 15000 | Ditolak (di luar rentang) | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-09 | 13 | State | Menunggu lalu Mulai Masak | Status Dimasak | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-10 | 13 | State invalid | Menunggu langsung Siap Antar | Ditolak | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-11 | 06 | BVA invalid | total 10000, bayar 9999 | Kurang Rp1 | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-12 | 06 | BVA valid | total 10000, bayar 10000 | Lunas, kembalian 0 | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-13 | 07 | EP invalid | alasan hanya spasi | Ditolak | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-14 | 09 | EP | 1 Lunas Rp10.000 dan 1 Dibatalkan | Omzet Rp10.000 | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
| BB-15 | 09 | EP | peran Pelayan buka /laporan/omzet | 403 Akses Ditolak | [ISI SETELAH UJI MANUAL DI LOKAL] | Belum diuji |
