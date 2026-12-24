# Penerapan Basis Data — Pawon Mbah Doel

Diuji pada MySQL 8.0.46. **Belum diuji di XAMPP/MariaDB.** Bukti mentah ada di `docs/bukti/`.

## Cara menjalankan
1. Di `.env`: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT` sesuai XAMPP, `DB_DATABASE=pawon`, `DB_USERNAME`, `DB_PASSWORD`. Buat database `pawon`.
2. `php artisan config:clear`
3. `php artisan migrate:fresh --seed` (**menghapus seluruh data**)
4. `php artisan pawon:bukti`

## Topik (daftar materi Basis Data)
| Topik | Penerapan | Bukti |
|---|---|---|
| Komponen basis data | DBMS, data, aplikasi Laravel, pengguna berperan | Versi server |
| Pengenalan SQL Server 2012 | **Tidak diterapkan**: proyek memakai MySQL | - |
| Model data | Model relasional (tabel, PK, FK) | Relasi |
| Penggunaan modul SQL | Isi modul tidak ada di sumber: saya tidak tahu | - |
| ERD | Diagram di bawah | Relasi |
| Normalisasi | Lihat bagian Normalisasi | Migrasi |
| Perancangan dengan query, query untuk ERD, praktikum query | JOIN, GROUP BY, HAVING, subquery, window function, VIEW, procedure | `pawon:bukti` |
| Fungsi pada SQL Server | Padanan MySQL: fungsi teks, tanggal, agregat, stored function | idem |
| Fungsi logika | CASE, IF, COALESCE | v_status_stok, v_katalog_menu |
| Fungsi matematika | SUM, AVG, ROUND, CEIL, FLOOR, MOD, ABS | idem, trigger |
| Perancangan database proyek UAS | Migrasi, constraint, index, trigger, transaksi (ROLLBACK) | `pawon:bukti` |

Layar: laporan omzet dan Beranda memanggil sp_rekap_omzet lewat KontrolLaporan (diuji di MySQL 8.0). Menu terlaris masih dihitung lewat Eloquent.

## 10 data utama
Definisi "10 data utama" versi dosen: **saya tidak tahu**. Yang dipakai di sini adalah usulan, konfirmasikan ke dosen.

| No | Tabel | Baris awal | Asal isi |
|---|---|---|---|
| 1 | cabang | 2 | wawancara |
| 2 | lokasi_penyimpanan | 3 | wawancara (stok di rumah) dan UML v26 |
| 3 | akun_pengguna | 5 | peran dari naskah wawancara; username demo buatan pengembang |
| 4 | menu | 11 | transkrip; lihat konflik |
| 5 | menu_cabang | 22 | asumsi: menu dan harga sama di dua cabang |
| 6 | bahan | 10 | nama bahan dari transkrip |
| 7 | stok_bahan | 30 | 0: jumlah stok tidak ada di sumber |
| 8 | pesanan | 0 | terisi saat aplikasi dipakai |
| 9 | item_pesanan | 0 | idem |
| 10 | transaksi | 0 | idem |

Takaran (`bahan_menu`), stok minimum, dan satuan selain ayam tidak ada di sumber, jadi tidak diisi.

## ERD
```mermaid
erDiagram
  cabang ||--o{ akun_pengguna : memiliki
  cabang ||--o{ lokasi_penyimpanan : memiliki
  cabang ||--o{ menu_cabang : menjual
  menu ||--o{ menu_cabang : dijual
  menu ||--o{ item_pesanan : dipesan
  cabang ||--o{ pesanan : menerima
  akun_pengguna ||--o{ pesanan : mencatat
  pesanan ||--|{ item_pesanan : berisi
  pesanan ||--o| transaksi : dibayar
  akun_pengguna ||--o{ akun_peran : memiliki
  menu ||--o{ bahan_menu : resep
  bahan ||--o{ bahan_menu : dipakai
  bahan ||--o{ stok_bahan : disimpan
  lokasi_penyimpanan ||--o{ stok_bahan : menampung
  bahan ||--o{ mutasi_stok : bergerak
```

## Normalisasi
- `menu_cabang`, `stok_bahan`, `bahan_menu`, `akun_peran` memisahkan relasi banyak-ke-banyak.
- Belum normal sepenuhnya, jujur: `menu.varian` berupa JSON (tidak atomik, melanggar 1NF secara ketat); `akun_pengguna.peran` berulang dengan `akun_peran`; `subtotal`, `total_harga`, `kembalian` adalah data turunan. `subtotal` dan `kembalian` dijaga CHECK, `total_harga` belum.
- `harga_satuan` sengaja disalin agar riwayat tidak berubah saat harga naik.

## Konflik sumber (perlu dikonfirmasi pemilik)
| Data | Isi sumber | Di kode |
|---|---|---|
| Gorengan | Rp1.000 (rekaman 20) vs Rp2.000 (naskah v3) | 1.000 |
| Susu | Rp5.000 (rekaman 20) vs susu sapi Rp6.000 (transkrip UMKM) | 5.000 |
| Paha | Rp6.000 vs dinamis Rp5.000–11.000 | 6.000, rentang 5.000–11.000 |
| Nasi goreng | di atas Rp10.000, harga pasti tidak disebut | belum ada di menu |
| Es Good Day | disebut di naskah v3, tanpa harga | belum ada di menu |
| Shopee Food | naskah v3 menyebut dipakai; transkrip UMKM menyatakan tidak | tidak dibuat |

## Referensi
Hanya judul yang kamu sebutkan. Nomor bab/halaman: saya tidak tahu (bukunya tidak diunggah, jadi belum saya cocokkan).
- Silberschatz, Korth, Sudarshan. *Database System Concepts*.
- Elmasri, Navathe. *Fundamentals of Database Systems*.
- *MySQL Reference Manual*.
- Kursus Databases Stanford (Jennifer Widom), edX.
- Sumber data: transkrip_wawancara_lengkap_umkm.pdf, naskah-transkrip-wawancara-v3.pdf, Transkrip Perekaman_standar_20.md, UML v26.
