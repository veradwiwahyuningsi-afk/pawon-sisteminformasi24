# Catatan revisi (belum dijalankan: repo Laravel lengkap tidak ada di unggahan)
Hanya `php -l` (sintaks) yang lulus. Jalankan `php artisan test` di lokal sebelum kumpul.

## Yang diubah
1. LaporanScreen: cabang awal mengikuti akun (cabang_id), pastikanCabang dipanggil tiap request, daftar cabang dibatasi.
2. LaporanScreen: tanggal tidak valid atau terbalik ditangani (pesan di layar), bukan galat 500.
3. TandaiHabisScreen: karakter % dan _ pada pencarian di-escape.
4. +3 tes laporan (tanggal salah, tanggal terbalik, keadaan kosong). Blade laporan menampilkan pesan periode.

## Gunakan tahap3-uc12, buang files_13
files_13 adalah versi lama UC-12 (tanpa pencarian; tes memakai peran tetap 'pemilik' dan 'pelayan').

## Perlu keputusan Anda (sesuai audit wawancara)
- Pelayan 403 di laporan dan BB-15: berasal dari matriks UML, bukan wawancara. Tandai [ASUMSI - PERLU VALIDASI KLIEN] (G-10/G-11).
- BB-13 "alasan hanya spasi ditolak": wawancara 23 Nov menyatakan alasan batal tidak pernah dicatat. Tandai asumsi atau ubah.
- "Pengelolaan data" masih hanya UC-12 (ubah ketersediaan). UC-01/18/19/20/24 belum dibuat. Tahap berikutnya sebaiknya UC-01 (CRUD katalog) agar syarat brief terpenuhi.
- Kolom Actual black box masih placeholder. Isi dari uji manual (minimal 5 skenario).
- UC-10 "Ekspor PDF" = window.print() (simpan PDF dari browser). Tulis jujur di laporan.
