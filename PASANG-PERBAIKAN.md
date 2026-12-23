# Pasang perbaikan
1. Cadangkan folder proyek Anda DAN berkas database.
2. Salin app, config, database, resources, routes, tests, docs dari paket ini ke proyek (timpa).
3. Jalankan:
       composer dump-autoload
       php artisan optimize:clear
       php artisan migrate        (tambah tabel akun_peran dan bahan_menu; jika galat "already exists", kirim pesannya)
       npm run build
       php artisan test
       php artisan route:list     (/menu /bahan /akun /stok/* harus ke Livewire, bukan SegeraController)

# Urutan uji per modul (tiap langkah butuh data dari langkah sebelumnya)
1. Akses: UC-16, 11, 19
2. Master: UC-01, 18 (isi takaran resep), 12
3. Stok: UC-20, transfer ke cabang, 24
4. Transaksi: UC-02 (21), 03, 13, 04, 06, 07 (22)
5. Laporan: UC-09, 15, 17, 10, 23

# Kiat lolos
- Uji dua jalur tiap UC: berhasil (alt) dan ditolak (else).
- Teks galat di layar harus sama dengan UML. Contoh beda: BB-27 UML menulis "kata sandi", kode menulis "PIN".
  BB-10 kode menulis "Kurang Rp... dari Total Nett". Samakan UML atau kodenya sebelum diuji.
- BB-08 dan BB-14 (kanal online) masih ada di UML, padahal K-02 menyatakan tidak berlaku: coret dengan catatan.
- Dua transkrip wawancara saling bertentangan soal Shopee Food; siapkan bukti konfirmasi pemilik.

# Referensi freeCodeCamp (dipetakan dari topik; freeCodeCamp tidak mengajarkan PHP/Laravel)
| Penerapan | Sertifikasi | Berkas |
|---|---|---|
| Grid, Flexbox, media query, aksesibilitas, form | Responsive Web Design | resources/css/responsif.css, views |
| Tabel, relasi, kunci, transaksi data | Relational Database | database/migrations, app/Services |
| Rute, autentikasi, validasi server | Back End Development and APIs (konsep; contohnya Node) | routes/web.php, KontrolAkses |
| Uji fungsional dan keamanan | Quality Assurance / Information Security (legacy) | tests/Feature, docs/BLACK-BOX.md |

- https://www.freecodecamp.org/news/freecodecamps-new-responsive-web-design-certification-is-now-live/
- https://freecodecamp.org/news/freecodecamps-new-relational-databases-certification-is-now-live
- https://www.freecodecamp.org/news/freecodecamp-certifications/
- https://forum.freecodecamp.org/t/christmas-gifts-for-you-from-the-freecodecamp-community-learn-python-sql-spanish-and-more/771234
