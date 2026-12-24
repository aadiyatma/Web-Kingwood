<?php

/**
 * Teks tampilan katalog (deskripsi, kapasitas, dll). Kunci array = kolom kamar.nama_kamar.
 * 'capacity' = JUMLAH TAMU MAKSIMAL kamar tersebut (dipakai untuk membatasi isian jumlah tamu).
 * Data harga, tags, dan nomor kamar tetap diambil dari database (tabel kamar).
 * Kamar baru yang belum ada di sini tetap tampil dengan data bawaan.
 */
return [
    'Standard Single' => [
        'slug' => 'standard-single', 'image' => 'standard-single.jpg', 'capacity' => 1, 'size_m2' => 22, 'bed' => 'Single bed',
        'tagline' => 'Pilihan praktis untuk perjalanan sendiri.',
        'description' => 'Sebuah ruang sederhana untuk kembali beristirahat setelah hari yang padat. Nuansa netral, sentuhan kayu, dan cahaya lembut menghadirkan suasana yang tenang untuk perjalanan Anda.',
        'characteristics' => 'Tempat tidur single|Sudut meja yang ringkas|Nuansa terang dan hangat',
        'suitable_for' => 'Untuk perjalanan solo dan singgah singkat.', 'rec_label' => null,
    ],
    'Deluxe King' => [
        'slug' => 'deluxe-king', 'image' => 'deluxe-king.jpg', 'capacity' => 2, 'size_m2' => 32, 'bed' => 'King bed',
        'tagline' => 'Ruang lebih lega untuk beristirahat.',
        'description' => 'Ambil jeda di kamar bernuansa hangat dengan tempat tidur king sebagai pusat kenyamanan. Sudut duduk dan sentuhan kayu melengkapi suasana santai untuk menikmati waktu berdua.',
        'characteristics' => 'Tempat tidur king|Sudut duduk santai|Interior bernuansa kayu',
        'suitable_for' => 'Untuk waktu berdua dan istirahat yang lebih leluasa.', 'rec_label' => 'Untuk waktu berdua',
    ],
    'Family Suite' => [
        'slug' => 'family-suite', 'image' => 'family-suite.jpg', 'capacity' => 4, 'size_m2' => 48, 'bed' => 'King + Twin',
        'tagline' => 'Ruang untuk momen bersama keluarga.',
        'description' => 'Nikmati kebersamaan tanpa kehilangan waktu untuk beristirahat. Area tidur dan ruang bersantai menghadirkan suasana akrab, sehingga setiap jeda menjadi bagian dari cerita liburan keluarga.',
        'characteristics' => 'Area tidur yang nyaman|Ruang bersantai bersama|Suasana hangat dan akrab',
        'suitable_for' => 'Untuk liburan keluarga dan momen bersama.', 'rec_label' => 'Untuk liburan keluarga',
    ],
    'Presidential Suite' => [
        'slug' => 'presidential-suite', 'image' => 'presidential-suite.jpg', 'capacity' => 3, 'size_m2' => 85, 'bed' => 'King bed',
        'tagline' => 'Pengalaman menginap yang istimewa.',
        'description' => 'Ruang yang lapang dan detail interior yang elegan menyambut Anda untuk jeda istimewa. Perpaduan warna lembut, aksen kayu gelap, dan sudut bersantai menciptakan suasana yang berkelas.',
        'characteristics' => 'Interior elegan|Area duduk yang lapang|Jendela dengan cahaya alami',
        'suitable_for' => 'Untuk perayaan kecil dan pengalaman menginap istimewa.', 'rec_label' => null,
    ],
    'Backpacker Dorm' => [
        'slug' => 'backpacker-dorm', 'image' => 'backpacker-dorm.jpg', 'capacity' => 1, 'size_m2' => 30, 'bed' => 'Bunk bed',
        'tagline' => 'Singgah hemat, lanjutkan petualangan.',
        'description' => 'Tempat singgah untuk Anda yang ingin memaksimalkan perjalanan. Tempat tidur susun dengan tirai pembatas memberi sudut istirahat di tengah suasana kamar bersama yang hangat.',
        'characteristics' => 'Konsep kamar bersama|Tempat tidur susun|Tirai pembatas tempat tidur',
        'suitable_for' => 'Untuk backpacker dan perjalanan dengan anggaran hemat.', 'rec_label' => 'Untuk petualang hemat',
    ],
    'Private Resort Villa' => [
        'slug' => 'private-resort-villa', 'image' => 'private-resort-villa.jpg', 'capacity' => 2, 'size_m2' => 70, 'bed' => 'King bed',
        'tagline' => 'Liburan tenang dengan suasana privat.',
        'description' => 'Perlambat ritme dan nikmati suasana tropis yang menenangkan. Ruang tidur yang terbuka ke arah kolam dan hijaunya taman menghadirkan jeda yang terasa lebih personal, jauh dari kesibukan sehari-hari.',
        'characteristics' => 'Suasana villa privat|Pemandangan kolam|Nuansa taman tropis',
        'suitable_for' => 'Untuk liburan privat dan melepas penat.', 'rec_label' => null,
    ],
];
