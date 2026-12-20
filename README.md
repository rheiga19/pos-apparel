# POS Apparel

Aplikasi kasir dan pengelolaan stok untuk toko apparel. POS Apparel dibuat dengan Laravel dan menyediakan alur penjualan reguler serta pesanan custom jersey dan pakaian cetak.

## Fitur

- **Kasir POS:** cari produk, pindai barcode, proses pembayaran, dan cetak struk.
- **Stok barang:** kelola produk Display, bahan Polos untuk pesanan custom, dan barang yang sudah disablon; setiap produk dapat memiliki varian ukuran dan warna.
- **Daftar Harga:** admin mengubah harga jual dari satu halaman, termasuk menambah model Denim dan Jaket dengan harga masing-masing. Produk stok dipetakan ke item Daftar Harga yang sesuai; model tanpa harga belum tersedia di kasir.
- **Pesanan custom:**
  - Jersey menggunakan tarif berdasarkan kategori, ukuran, dan mesin Jepang atau Cina. Kasir bisa menginput daftar nama/nomor atau jumlah per ukuran tanpa daftar pemain; nomor punggung opsional.
  - Tambahan jersey per kaos: Bahan Embos, Embos Timbul, dan Mesin Stabilo.
  - Baju + cetak mengambil bahan dari stok Polos. Harga pesanan adalah harga dasar bahan ditambah biaya sablon + press yang tercantum di Daftar Harga.
  - Bahan pelanggan dan layanan DTF saja memiliki tarif tersendiri.
  - Mendukung diskon, uang muka, pembayaran lanjutan, file desain, invoice, dan pengurangan stok.
- **Pembelian dan laporan:** catat pembelian stok, kas, penjualan, serta laporan.
- **Pembayaran:** atur informasi rekening dan gambar QRIS.
- **Hak akses:** peran kasir, admin, dan superadmin.

Contoh harga: bahan **24s Pendek Polos Rp65.000** ditambah biaya sablon + press **Rp20.000** menghasilkan harga pesanan **Rp85.000 per kaos**. Biaya sablon + press dapat diubah dari Daftar Harga.

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- Composer
- Node.js dan npm
- Database SQLite secara default, atau MySQL/MariaDB sesuai konfigurasi aplikasi

## Instalasi lokal

Instruksi berikut menggunakan PowerShell pada Windows.

1. Pastikan Composer, PHP, Node.js, dan npm sudah tersedia.
2. Dari folder proyek, siapkan file SQLite sebelum menjalankan setup:

   ```powershell
   if (-not (Test-Path database\database.sqlite)) {
       New-Item -ItemType File database\database.sqlite
   }
   ```

3. Jalankan setup Composer. Script ini memasang dependency, membuat `.env` bila belum ada, membuat application key, menjalankan migrasi, memasang dependency JavaScript, dan membangun aset:

   ```powershell
   composer run setup
   ```

4. Buat symbolic link untuk foto produk dan file publik:

   ```powershell
   php artisan storage:link
   ```

5. Jalankan aplikasi dan Vite:

   ```powershell
   composer run dev
   ```

Buka alamat lokal yang ditampilkan oleh perintah tersebut. Untuk database MySQL/MariaDB, atur koneksi pada `.env` dan siapkan databasenya sebelum menjalankan migrasi.

## Konfigurasi

- `.env.example` berisi nilai awal konfigurasi lokal. Simpan nilai rahasia dan konfigurasi mesin lokal di `.env`; jangan commit file `.env`.
- Daftar harga awal berada di `config/pricelist.php` dan dapat diperbarui admin dari halaman **Daftar Harga**.
- Model Denim dan Jaket dapat ditambah per kategori dari halaman **Daftar Harga**. Atur harga jual per model sebelum stok terkait dijual di kasir.
- Saat membuat stok **Polos**, pilih harga dasar bahan tanpa sablon, misalnya `24s Pendek Polos`. Pesanan Baju + cetak akan menambahkan biaya sablon + press dari Daftar Harga.
- Saat membuat stok **Display** yang sudah siap dijual, pilih item harga jual akhirnya.
- Jika harga item memiliki beberapa nominal, admin dapat menetapkan harga akhir per varian pada halaman Daftar Harga.
- Admin dapat mengatur mesin, kategori, ukuran, dan tarif jersey melalui bagian tarif custom.
- Biaya tambahan jersey dapat diedit admin. Embos dan Embos Timbul dipilih salah satu; Mesin Stabilo dapat digabung dengan salah satu pilihan embos dan biayanya sama untuk mesin Jepang maupun Cina.

## Perintah pengembangan

```powershell
# Jalankan test suite
composer test

# Bangun aset untuk penggunaan tanpa Vite dev server
npm run build

# Jalankan migrasi
php artisan migrate

# Buat ulang symbolic link storage jika foto tidak tampil
php artisan storage:link
```

Seeder berisi data contoh untuk pengembangan. Jangan menjalankan seeder pada produksi tanpa meninjau dan mengganti kredensial akun contoh terlebih dahulu.
