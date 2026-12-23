# Black Box per modul (ID dari UML v26)

Isi "Hasil aktual" dan "Status" hanya setelah benar-benar dicoba; lampirkan tangkapan layar per ID.

| ID | UC | Layar | Akun | Data uji | Jalur dan hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|---|---|---|
| BB-01 | UC-01 | /menu | pemilik | tambah menu "Es Teh", harga 3000 (data uji) | alt: alt [akses sah] Alur alt dijalankan sampai pesan 11 (Seq UC-01 Kelola Katalog Menu) |  | Belum |
| BB-02 | UC-01 | /menu | pemilik | tambah menu "Es Teh", harga 3000 (data uji) | else: [else] akses ditolak Pesan 12: pesanGalat(Akses ditolak) |  | Belum |
| BB-03 | UC-02 | /pesanan | pelayan | meja 5 kanan, Soto x2 / meja kosong | alt: alt [nomor meja terisi] Alur alt dijalankan sampai pesan 12 (Seq UC-02 Catat Pesanan Meja) |  | Belum |
| BB-04 | UC-02 | /pesanan | pelayan | meja 5 kanan, Soto x2 / meja kosong | else: [else] nomor meja kosong Pesan 11: pesanGalat(Nomor meja wajib diisi) |  | Belum |
| BB-05 | UC-03 | /dapur | helper | setelah UC-02 | Alur utama tanpa cabang Sesuai 11 Seq UC-03 Tampilkan Antrean Dapur: semua pesan dijalankan berurutan |  | Belum |
| BB-06 | UC-04 | /antar | pelayan | pesanan Siap Antar | Alur utama tanpa cabang Sesuai 12 Seq UC-04 Antar Masakan ke Meja: semua pesan dijalankan berurutan |  | Belum |
| BB-08 | UC-05 | kanal online | - | tidak berlaku menurut K-02 | else: [else] data tidak lengkap [PERLU KLARIFIKASI: aturan validasi belum ada] Pesan 12: pesanGalat(Data pesanan tidak lengkap) |  | Belum |
| BB-09 | UC-06 | /bayar | kasir | uang cukup / kurang Rp1.000 / QRIS | alt: alt [nominalBayar >= totalNett] Alur alt dijalankan sampai pesan 20 (Seq UC-06 Hitung Total & Bayar) |  | Belum |
| BB-10 | UC-06 | /bayar | kasir | uang cukup / kurang Rp1.000 / QRIS | else: [else] nominalBayar Pesan 19: pesanGalat(Nominal bayar kurang dari total) [PERLU KLARIFIKASI] |  | Belum |
| BB-11 | UC-07 | /pesanan/batal | kasir | alasan "salah pesan" / peran koki | alt: alt [akses sah] Alur alt dijalankan sampai pesan 15 (Seq UC-07 Batalkan Pesanan Offline) |  | Belum |
| BB-12 | UC-07 | /pesanan/batal | kasir | alasan "salah pesan" / peran koki | else: [else] akses tidak sah Pesan 14: pesanGalat(Akses ditolak) |  | Belum |
| BB-14 | UC-08 | kanal online | - | tidak berlaku menurut K-02 | else: [else] akses tidak sah Pesan 12: pesanGalat(Akses ditolak) |  | Belum |
| BB-15 | UC-09 | /laporan/omzet | pemilik | tanggal hari ini / peran pelayan | alt: alt [akses sah] Alur alt dijalankan sampai pesan 12 (Seq UC-09 Lihat Laporan Omzet Harian) |  | Belum |
| BB-16 | UC-09 | /laporan/omzet | pemilik | tanggal hari ini / peran pelayan | else: [else] akses tidak sah Pesan 11: pesanGalat(Akses ditolak) |  | Belum |
| BB-17 | UC-10 | /laporan/ekspor | pemilik | Simpan sebagai PDF / peran pelayan | alt: alt [akses sah] Alur alt dijalankan sampai pesan 8 (Seq UC-10 Ekspor Laporan PDF) |  | Belum |
| BB-18 | UC-10 | /laporan/ekspor | pemilik | Simpan sebagai PDF / peran pelayan | else: [else] akses tidak sah Pesan 9: pesanGalat(Akses ditolak) |  | Belum |
| BB-19 | UC-12 | /menu/habis | cek config/hak_akses.php | tandai Soto habis | alt: alt [akses sah] Alur alt dijalankan sampai pesan 8 (Seq UC-12 Tandai Menu Habis) |  | Belum |
| BB-20 | UC-12 | /menu/habis | cek config/hak_akses.php | tandai Soto habis | else: [else] akses tidak sah Pesan 9: pesanGalat(Akses ditolak) |  | Belum |
| BB-21 | UC-13 | /dapur/status | koki | Mulai Masak lalu Selesai | alt: alt [aksi = mulai masak] Alur alt dijalankan sampai pesan 10 (Seq UC-13 Perbarui Status Masak) |  | Belum |
| BB-22 | UC-13 | /dapur/status | koki | Mulai Masak lalu Selesai | else: [else] aksi = selesai Pesan 5: updateStatus(Siap Antar) [aksi selesai] |  | Belum |
| BB-24 | UC-15 | /laporan/terlaris | pemilik | ganti cabang | alt: alt [akses sah] Alur alt dijalankan sampai pesan 10 (Seq UC-15 Lihat Menu Terlaris per Cabang) |  | Belum |
| BB-25 | UC-15 | /laporan/terlaris | pemilik | ganti cabang | else: [else] akses tidak sah Pesan 11: pesanGalat(Akses ditolak) |  | Belum |
| BB-26 | UC-16 | /masuk | semua | PIN benar / PIN salah | alt: alt [kredensial benar & akun aktif] Alur alt dijalankan sampai pesan 10 (Seq UC-16 Masuk (Login)) |  | Belum |
| BB-27 | UC-16 | /masuk | semua | PIN benar / PIN salah | else: [else] kredensial salah atau akun nonaktif Pesan 9: pesanGalat('Username atau kata sandi salah. Periksa kembali.') |  | Belum |
| BB-28 | UC-17 | /laporan/riwayat | pemilik | setelah UC-06 | alt: alt [akses sah] Alur alt dijalankan sampai pesan 8 (Seq UC-17 Riwayat Transaksi) |  | Belum |
| BB-29 | UC-17 | /laporan/riwayat | pemilik | setelah UC-06 | else: [else] akses tidak sah Pesan 9: pesanGalat(Akses ditolak) |  | Belum |
| BB-30 | UC-18 | /bahan | pemilik | "Kacang" kg min 1 / nama sama lagi | alt: alt [akses sah & data valid & belum duplikat] Alur alt dijalankan sampai pesan 12 (Seq UC-18 Kelola Data Bahan) |  | Belum |
| BB-31 | UC-18 | /bahan | pemilik | "Kacang" kg min 1 / nama sama lagi | else: [else] akses ditolak / data tidak valid / duplikat Pesan 11: pesanGalat(Nama wajib diisi; stok minimum tidak negatif; nama duplikat ditolak) |  | Belum |
| BB-32 | UC-19 | /akun | pemilik | username baru / username "kasir" | alt: alt [akses sah & username belum dipakai] Alur alt dijalankan sampai pesan 12 (Seq UC-19 Kelola Akun & Peran) |  | Belum |
| BB-33 | UC-19 | /akun | pemilik | username baru / username "kasir" | else: [else] akses ditolak / username dipakai Pesan 11: pesanGalat(Username dipakai atau akses ditolak) |  | Belum |
| BB-34 | UC-20 | /stok/masuk | pemilik | jumlah 5 / jumlah 0 | alt: alt [akses sah & jumlah > 0] Alur alt dijalankan sampai pesan 12 (Seq UC-20 Catat Stok Masuk) |  | Belum |
| BB-35 | UC-20 | /stok/masuk | pemilik | jumlah 5 / jumlah 0 | else: [else] akses ditolak atau jumlah Pesan 11: pesanGalat(Akses ditolak atau jumlah harus lebih dari 0) |  | Belum |
| BB-36 | UC-23 | /stok/laporan | pemilik | stok <= minimum | alt: alt [akses sah] Alur alt dijalankan sampai pesan 10 (Seq UC-23 Laporan Stok & Peringatan Minimum) |  | Belum |
| BB-37 | UC-23 | /stok/laporan | pemilik | stok <= minimum | else: [else] akses ditolak Pesan 11: pesanGalat(Akses ditolak) |  | Belum |
| BB-38 | UC-24 | /stok/koreksi | pemilik | stok fisik 3 + alasan / tanpa alasan | alt: alt [akses sah & alasan terisi & stokFisik >= 0] Alur alt dijalankan sampai pesan 11 (Seq UC-24 Koreksi Stok) |  | Belum |
| BB-39 | UC-24 | /stok/koreksi | pemilik | stok fisik 3 + alasan / tanpa alasan | else: [else] tidak valid Pesan 12: tampilkanGalat(Akses ditolak / alasan wajib / stok fisik tidak valid) |  | Belum |
| BB-40 | UC-11 | /akun (403) | pelayan | buka URL /laporan/omzet | alt: alt [peran sesuai matriks hak akses] Alur alt dijalankan sampai pesan 5 (Seq UC-11 Verifikasi Hak Akses) |  | Belum |
| BB-41 | UC-11 | /akun (403) | pelayan | buka URL /laporan/omzet | else: [else] peran tidak berwenang untuk kodeUC Pesan 5: hasilVerifikasi(ditolak) |  | Belum |
| BB-42 | UC-21 | otomatis | pelayan | pesan menu yang punya resep | alt: alt [stok cukup] Alur alt dijalankan sampai pesan 9 (Seq UC-21 Kurangi Stok Otomatis) |  | Belum |
| BB-43 | UC-21 | otomatis | pelayan | pesan menu yang punya resep | else: [else] stok kurang: peringatan saja, tidak memblokir [G-24] Pesan 9: hasilStok(peringatanStokMinimum) |  | Belum |
| BB-44 | UC-22 | otomatis | kasir | batalkan saat Menunggu | alt: alt [status = Menunggu] Alur alt dijalankan sampai pesan 9 (Seq UC-22 Kembalikan Stok Pesanan Batal) |  | Belum |
| BB-45 | UC-22 | otomatis | kasir | batalkan saat Menunggu | else: [else] status Dimasak: stok tidak dikembalikan [G-18] Pesan 9: ok (tanpa perubahan stok) |  | Belum |
