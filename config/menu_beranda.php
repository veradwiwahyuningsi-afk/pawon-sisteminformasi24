<?php

/*
 * Susunan Beranda. Tile/tautan tampil hanya jika peran punya akses ke 'uc' (config/hak_akses.php).
 * 'gaya' => 'b' memakai latar ikon kelompok kedua (rose), '' memakai kunyit.
 */
return [
    'grup' => [
        [
            'judul' => 'Menu & persediaan',
            'gaya' => '',
            'tile' => [
                ['uc' => 'UC-01', 'label' => 'Katalog Menu', 'ikon' => 'menu', 'path' => '/menu'],
                ['uc' => 'UC-12', 'label' => 'Tandai Habis', 'ikon' => 'ban', 'path' => '/menu/habis'],
                ['uc' => 'UC-18', 'label' => 'Data Bahan', 'ikon' => 'box', 'path' => '/bahan'],
                ['uc' => 'UC-20', 'label' => 'Stok Masuk', 'ikon' => 'in', 'path' => '/stok/masuk'],
                ['uc' => 'UC-24', 'label' => 'Koreksi Stok', 'ikon' => 'scale', 'path' => '/stok/koreksi'],
                ['uc' => 'UC-23', 'label' => 'Laporan Stok', 'ikon' => 'list', 'path' => '/stok/laporan'],
                ['uc' => 'TRANSFER_STOK', 'label' => 'Transfer Stok', 'ikon' => 'swap', 'path' => '/stok/transfer'],
            ],
        ],
        [
            'judul' => 'Laporan & akun',
            'gaya' => 'b',
            'tile' => [
                ['uc' => 'UC-15', 'label' => 'Menu Terlaris', 'ikon' => 'trophy', 'path' => '/laporan/terlaris'],
                ['uc' => 'UC-17', 'label' => 'Riwayat', 'ikon' => 'hist', 'path' => '/laporan/riwayat'],
                ['uc' => 'UC-10', 'label' => 'Ekspor PDF', 'ikon' => 'pdf', 'path' => '/laporan/ekspor'],
                ['uc' => 'UC-19', 'label' => 'Akun & Peran', 'ikon' => 'users', 'path' => '/akun'],
            ],
        ],
        [
            'judul' => 'Pesanan & dapur',
            'gaya' => '',
            'tile' => [
                ['uc' => 'UC-02', 'label' => 'Catat Pesanan', 'ikon' => 'menu', 'path' => '/pesanan'],
                ['uc' => 'UC-04', 'label' => 'Antar Masakan', 'ikon' => 'antar', 'path' => '/antar'],
                ['uc' => 'UC-06', 'label' => 'Hitung & Bayar', 'ikon' => 'cash', 'path' => '/bayar'],
                ['uc' => 'UC-07', 'label' => 'Batalkan Pesanan', 'ikon' => 'ban', 'path' => '/pesanan/batal'],
                ['uc' => 'UC-03', 'label' => 'Antrean Dapur', 'ikon' => 'list', 'path' => '/dapur'],
                ['uc' => 'UC-13', 'label' => 'Status Masak', 'ikon' => 'flame', 'path' => '/dapur/status'],
            ],
        ],
    ],
    'kartu' => [
        'omzet' => ['uc' => 'UC-09', 'path' => '/laporan/omzet'],
        'stok_kritis' => ['uc' => 'UC-23', 'path' => '/stok/laporan'],
    ],
    // Navigasi bawah: Pemilik mendapat 5 item desain asli; peran lain hanya item yang boleh dibuka.
    'nav' => [
        ['uc' => null, 'label' => 'Beranda', 'ikon' => 'home', 'path' => '/'],
        ['uc' => 'UC-01', 'label' => 'Menu', 'ikon' => 'menu', 'path' => '/menu'],
        ['uc' => 'UC-23', 'label' => 'Stok', 'ikon' => 'box', 'path' => '/stok/laporan'],
        ['uc' => 'UC-09', 'label' => 'Laporan', 'ikon' => 'chart', 'path' => '/laporan/omzet'],
        ['uc' => 'UC-19', 'label' => 'Akun', 'ikon' => 'users', 'path' => '/akun'],
        ['uc' => 'UC-02', 'label' => 'Pesanan', 'ikon' => 'menu', 'path' => '/pesanan'],
        ['uc' => 'UC-06', 'label' => 'Bayar', 'ikon' => 'cash', 'path' => '/bayar'],
        ['uc' => 'UC-04', 'label' => 'Antar', 'ikon' => 'antar', 'path' => '/antar'],
        ['uc' => 'UC-03', 'label' => 'Antrean', 'ikon' => 'list', 'path' => '/dapur'],
        ['uc' => 'UC-13', 'label' => 'Status', 'ikon' => 'flame', 'path' => '/dapur/status'],
    ],
];
