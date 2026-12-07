<?php

/*
 * DAFTAR HARGA BAJU SABLON DTF (tampil di menu "Daftar Harga" untuk semua akun)
 *
 * Harga di bawah ini menjadi nilai awal; admin dapat mengubahnya dari halaman Daftar Harga.
 * Tiap baris: 'name' (nama), 'price' (harga, tulis apa adanya), 'note' (catatan, boleh kosong).
 * 'addon' = tambahan sablon untuk kelompok itu, 'notes' = catatan di bawah kelompok.
 *
 * CEK: harga yang berbentuk "A / B" (misal Rp 15.000 / Rp 20.000) ditulis sesuai daftar asli.
 *      Kalau perlu dijelaskan artinya (mis. depan saja / depan + belakang), tambahkan di 'note'.
 */
return [
    'title' => 'Daftar Harga Baju Sablon DTF',

    'info' => [
        'Harga "polos" adalah baju tanpa sablon. Baris "Tambahan sablon" adalah biaya sablon untuk kelompok baju di atasnya.',
        '"Bebas warna" artinya semua warna harganya sama.',
        'Kalau ragu atau pesanan di luar daftar ini, tanyakan ke admin sebelum memberi harga ke pelanggan.',
    ],

    'sections' => [
        [
            'title' => 'Kaos partai dan jersey',
            'items' => [
                ['name' => 'Kaos partai bahan PE', 'price' => 'Rp 25.000 / pcs'],
                ['name' => 'Jersey Sport (kaos / sweater)', 'price' => 'Mulai dari Rp 100.000 / pcs'],
            ],
        ],
        [
            'title' => 'Kaos 20s',
            'items' => [
                ['name' => '20s Pendek Polos', 'price' => 'Rp 70.000 / pcs', 'note' => 'Bebas warna, ukuran S - XL'],
                ['name' => '20s Panjang Polos', 'price' => 'Rp 80.000 / pcs', 'note' => 'Bebas warna, ukuran S - XL'],
            ],
            'addon' => ['name' => 'Sablon A3 belakang atau depan', 'price' => 'Rp 15.000 / Rp 20.000', 'note' => '+ logo depan'],
            'notes' => ['Ukuran lebih dari XL: tambah Rp 5.000'],
        ],
        [
            'title' => 'Kaos 24s',
            'items' => [
                ['name' => '24s Pendek Polos', 'price' => 'Rp 65.000 / pcs', 'note' => 'Bebas warna, ukuran S - XL'],
                ['name' => 'Kaos Sablon 24s Cotton Combed Pendek', 'price' => 'Rp 85.000 / pcs', 'note' => 'Sudah termasuk sablon depan dan belakang'],
                ['name' => '24s Panjang Polos', 'price' => 'Rp 70.000 / pcs', 'note' => 'Bebas warna, ukuran S - XL'],
            ],
            'addon' => ['name' => 'Sablon A3 belakang atau depan', 'price' => 'Rp 15.000 / Rp 20.000', 'note' => '+ logo depan'],
            'notes' => ['Ukuran lebih dari XL: tambah Rp 5.000'],
        ],
        [
            'title' => 'Kaos 28s / 30s',
            'items' => [
                ['name' => '28s/30s Pendek Polos', 'price' => 'Rp 50.000 / pcs', 'note' => 'Bebas warna, ukuran S - XL'],
                // CEK: di daftar asli baris kedua juga tertulis "Pendek polos" (60k). Diasumsikan "Panjang". Ubah kalau salah.
                ['name' => '28s/30s Panjang Polos', 'price' => 'Rp 60.000 / pcs', 'note' => 'Bebas warna, ukuran S - XL'],
            ],
        ],
        [
            'title' => 'Polo',
            'items' => [
                ['name' => 'Polo Zipper', 'price' => 'Rp 115.000', 'note' => 'Bebas warna, ukuran S - XL'],
                ['name' => 'Polo Zipper Panjang', 'price' => 'Rp 135.000', 'note' => 'Bebas warna, ukuran S - XL'],
                ['name' => 'Kaos Polo Kombinasi', 'price' => 'Rp 80.000 / Rp 100.000', 'note' => 'Lengan panjang dan pendek harga sama. Free DTF tulisan. Tambah gambar: +Rp 5.000'],
            ],
            'notes' => ['Polo Zipper ukuran lebih dari XL: tambah Rp 10.000'],
        ],
        [
            'title' => 'Topi',
            'items' => [
                ['name' => 'Topi polos', 'price' => 'Rp 30.000'],
                ['name' => 'Topi + sablon (1 pcs)', 'price' => 'Rp 40.000 / Rp 50.000'],
            ],
        ],
        [
            'title' => 'Layanan custom',
            'items' => [
                [
                    'name' => 'Sablon + press Baju + cetak',
                    'price' => 'Rp 20.000 / pcs',
                    'note' => 'Biaya tambahan per kaos untuk pesanan Baju + cetak dari stok toko.',
                    'stock_selectable' => false,
                ],
            ],
        ],
        [
            'title' => 'Print DTF lembaran',
            'items' => [
                ['name' => 'Print DTF', 'price' => 'Rp 45.000 / meter'],
            ],
        ],
    ],
];
