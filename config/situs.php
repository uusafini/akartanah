<?php

/*
| Pengaturan tampilan situs publik yang jarang berubah.
| Data yang sering berubah (produk, artikel, kabar, kontak) diambil dari database lewat dashboard.
*/

return [

    // Lingkaran topik di bagian atas beranda. 'tautan' memakai nama rute + parameter.
    'pilar' => [
        ['label' => 'Seri Galuh', 'gambar' => 'c59488dbf021.webp', 'rute' => ['katalog', ['koleksi' => 'seri-galuh']], 'galuh' => true],
        ['label' => 'Kabar', 'gambar' => '81398562c66d.webp', 'rute' => ['kabar.index', []]],
        ['label' => 'Menanam di rumah', 'gambar' => '44eaedd7191b.webp', 'rute' => ['panduan.index', ['pilar' => 'Menanam di rumah']]],
        ['label' => 'Media & racikan', 'gambar' => '3ef062e76e61.webp', 'rute' => ['panduan.index', ['pilar' => 'Media & racikan']]],
        ['label' => 'Masalah tanaman', 'gambar' => '3c19756cedfe.webp', 'rute' => ['panduan.index', ['pilar' => 'Masalah tanaman']]],
        ['label' => 'Cerita AkarTanah', 'gambar' => '109ecb5652cc.webp', 'rute' => ['panduan.index', ['pilar' => 'Cerita AkarTanah']]],
        ['label' => 'Urban farming', 'gambar' => '03383ac850ec.webp', 'rute' => ['panduan.index', ['pilar' => 'Urban Farming']]],
    ],

    // Ubin "Belanja sesuai kebutuhanmu". 'koleksi' = nilai di kolom koleksi produk.
    'koleksi' => [
        'tanaman' => [
            ['koleksi' => 'aroid', 'nama' => 'Aroid', 'gambar' => '225dbd54ff83.webp'],
            ['koleksi' => 'anggrek', 'nama' => 'Anggrek', 'gambar' => '04256697bec0.webp'],
            ['koleksi' => 'sukulen-kaktus', 'nama' => 'Sukulen & Kaktus', 'gambar' => 'f5867de6a9bf.webp'],
            ['koleksi' => 'sayuran', 'nama' => 'Sayuran', 'gambar' => 'e952295a0b40.webp'],
            ['koleksi' => 'buah', 'nama' => 'Buah', 'gambar' => 'c58cbc4406c2.webp'],
            ['koleksi' => 'bonsai', 'nama' => 'Bonsai', 'gambar' => '00d8cc360e7c.webp'],
            ['koleksi' => 'indoor', 'nama' => 'Tanaman Indoor', 'gambar' => 'fcde2b040567.webp'],
        ],
        'kebutuhan' => [
            ['koleksi' => 'semai', 'nama' => 'Semai', 'ket' => 'Mulai dari benih', 'ikon' => '<path d="M7 20h10"></path><path d="M10 20c5.5-2.5.8-6.4 3-10"></path><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"></path><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2z"></path>'],
            ['koleksi' => 'repotting', 'nama' => 'Repotting', 'ket' => 'Ganti pot & media', 'ikon' => '<path d="M6 10h12"></path><path d="M7.5 10l1.3 10h6.4l1.3-10"></path><path d="M12 10V6.5"></path><path d="M12 6.5c0-2 1.6-3.5 4-3.5 0 2.2-1.8 3.5-4 3.5z"></path><path d="M12 7.5C12 5.6 10.4 4.2 8 4.2c0 2 1.8 3.3 4 3.3z"></path>'],
            ['koleksi' => 'drainase', 'nama' => 'Drainase', 'ket' => 'Akar tak tergenang', 'ikon' => '<path d="M12 21.5a6.5 6.5 0 0 0 6.5-6.5c0-1.9-.9-3.6-2.8-5.1S12.4 6.2 12 3.5c-.5 2.4-1.9 4.6-3.7 6.1C6.4 11.1 5.5 12.9 5.5 15a6.5 6.5 0 0 0 6.5 6.5z"></path><path d="M9 15.5a3 3 0 0 0 3 3"></path>'],
            ['koleksi' => 'aerasi', 'nama' => 'Aerasi', 'ket' => 'Media lebih gembur', 'ikon' => '<path d="M12.8 19.6A2 2 0 1 0 14 16H2"></path><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"></path><path d="M9.8 4.4A2 2 0 1 1 11 8H2"></path>'],
            ['koleksi' => 'kebun-balkon', 'nama' => 'Kebun Balkon', 'ket' => 'Lahan sempit kota', 'ikon' => '<path d="M3 13h18"></path><path d="M4 13v8"></path><path d="M20 13v8"></path><path d="M8 13v8"></path><path d="M12 13v8"></path><path d="M16 13v8"></path><path d="M3 21h18"></path><path d="M12 13V9"></path><path d="M12 9c0-2.8 2-4.8 5-4.8 0 2.8-2 4.8-5 4.8z"></path><path d="M12 10c0-2.4-1.7-4-4.3-4 0 2.4 1.7 4 4.3 4z"></path>'],
            ['koleksi' => 'otomasi', 'nama' => 'Siram Otomatis', 'ket' => 'Rawat tanpa repot', 'ikon' => '<path d="M12 21a8 8 0 1 0 0-16 8 8 0 0 0 0 16z"></path><path d="M12 9v4l2.5 2.5"></path><path d="M10 2h4"></path><path d="M19 5l1.5-1.5"></path>'],
        ],
    ],

    // Ubin menu di katalog (urut seperti prototipe). 'menu' = kolom menu di tabel kategori.
    'menu_katalog' => [
        ['menu' => 'Media Tanam', 'label' => 'Media Tanam', 'ikon' => 'sprout'],
        ['menu' => 'Pupuk & Nutrisi', 'label' => 'Pupuk & Nutrisi', 'ikon' => 'leaf'],
        ['menu' => 'Benih & Bibit', 'label' => 'Benih & Bibit', 'ikon' => 'flower2'],
        ['menu' => 'Pot & Planter', 'label' => 'Pot & Planter', 'ikon' => 'package-open'],
        ['menu' => 'Tools & Equipment', 'label' => 'Alat & Perkakas', 'ikon' => 'shovel'],
        ['menu' => 'Plant Care', 'label' => 'Plant Care', 'svg' => '<path d="M12 21.5s7.5-3.6 7.5-9.6V5.2L12 2.5 4.5 5.2v6.7c0 6 7.5 9.6 7.5 9.6z"></path><path d="M8.8 12.2l2.2 2.2 4.3-4.3"></path>'],
        ['menu' => 'Greenhouse & Hydroponics', 'label' => 'Greenhouse', 'ikon' => 'warehouse'],
        ['menu' => 'Nursery Supplies', 'label' => 'Nursery', 'svg' => '<path d="M3 14h18"></path><path d="M4.5 14l1.2 6.5h12.6l1.2-6.5"></path><path d="M8 14v-3.5"></path><path d="M8 10.5c0-1.9 1.3-3.2 3.2-3.2 0 1.9-1.3 3.2-3.2 3.2z"></path><path d="M16 14v-3.5"></path><path d="M16 10.5c0-1.9-1.3-3.2-3.2-3.2 0 1.9 1.3 3.2 3.2 3.2z"></path>'],
        ['menu' => 'Garden & Landscape', 'label' => 'Taman', 'svg' => '<path d="M12 22v-7"></path><path d="M9 22h6"></path><path d="M12 2.5a5 5 0 0 0-4.9 4.1A4.2 4.2 0 0 0 7.5 15h9a4.2 4.2 0 0 0 .4-8.4A5 5 0 0 0 12 2.5z"></path>'],
        ['menu' => 'Composting & Sustainability', 'label' => 'Kompos', 'svg' => '<path d="M7 19H4.8a1.8 1.8 0 0 1-1.6-.9 1.8 1.8 0 0 1 0-1.8L7.2 9.5"></path><path d="M11 19h8.2a1.8 1.8 0 0 0 1.6-.9 1.8 1.8 0 0 0 0-1.8l-1.2-2.1"></path><path d="M14 16l-3 3 3 3"></path><path d="M8.3 13.6L7.2 9.5 3.1 10.6"></path><path d="M9.3 5.8l1.1-1.9A1.8 1.8 0 0 1 12 3a1.8 1.8 0 0 1 1.5.9l3.9 6.8"></path><path d="M13.4 9.6l4.1 1.1 1.1-4.1"></path>'],
        ['menu' => 'Starter Kits & Bundles', 'label' => 'Starter Kit', 'ikon' => 'gift'],
    ],

    // Warna label pilar artikel (seperti prototipe)
    'warna_pilar' => [
        'Urban Farming' => '#2F7D6B',
        'Tanaman hias' => '#6B4E9B',
        'Media & racikan' => '#8A5428',
        'Menanam di rumah' => '#2D4F3E',
        'Masalah tanaman' => '#B5532E',
        'Cerita AkarTanah' => '#1E3D22',
        'Bisnis & kemitraan' => '#3B5B8C',
    ],
];
