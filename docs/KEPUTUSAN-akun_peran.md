# Keputusan desain: tabel `akun_peran`
`akun_peran` bukan entitas pada Class Diagram. Tabel ini keputusan desain basis data relasional
(normalisasi many-to-many) untuk mewujudkan aturan peran jamak di halaman
`30 Kamus Aktor & Matriks Hak Akses` UML v26: "Satu orang yang merangkap peran di lapangan cukup
diberi lebih dari satu peran pada akunnya". Kolom `akun_pengguna.peran` dipertahankan untuk kompatibilitas.
