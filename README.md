# Inventaris Kantor

Aplikasi web sederhana untuk mengelola inventaris kantor menggunakan Laravel dan PostgreSQL. Antarmuka tersedia dalam Bahasa Indonesia dan English, dengan tema terang dan gelap.

## Fitur

- Login administrator dan formulir pembuatan akun admin saat pertama kali aplikasi dibuka.
- Migrasi database berjalan otomatis pada kunjungan pertama.
- Dashboard ringkasan barang, unit, stok menipis, dan kategori.
- CRUD kategori; kategori pada barang dipilih dari data kategori yang sudah dibuat.
- Form barang masuk untuk menambah stok atau mendaftarkan barang baru, dan form barang keluar untuk mengurangi stok.
- Riwayat transaksi tersedia terpisah di masing-masing menu Barang Masuk dan Barang Keluar.
- Mutasi Internal untuk memindahkan barang antar lokasi kantor; pilih lokasi yang sudah ada atau tambahkan lokasi baru. Jumlah stok tidak berubah dan riwayat perpindahan tersimpan.
- Data Inventaris menampilkan seluruh barang dan stok saat ini, dengan pencarian serta filter kategori, lokasi, dan kondisi.
- Menu Laporan menampilkan seluruh barang dan menyediakan filter yang sama serta unduhan PDF dan Excel (.xlsx).
- Riwayat transaksi menyimpan snapshot barang agar tetap bisa ditelusuri meski detail barang berubah. Jika barang dihapus, riwayat barang masuk/keluar dan laporan menandai barang telah dihapus beserta kode barangnya; penanda ini juga tersedia pada ekspor PDF dan Excel.
- Pengelolaan detail barang, pencarian, filter, kondisi, lokasi, dan tanggal pembelian.
- Kode barang otomatis berurutan (`INV-001`, `INV-002`, dan seterusnya), tetap dapat diedit, serta divalidasi unik.
- Pilihan bahasa Indonesia/English dan mode gelap.

## Persyaratan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_pgsql`, `gd`, `zip`, `dom`, `mbstring`, dan XML.
- Composer.
- Docker Desktop dengan Docker Compose.

## Pemasangan di Windows

Jalankan perintah berikut dari folder proyek di PowerShell:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
docker compose up -d
php artisan serve
```

Compose menjalankan PostgreSQL pada `127.0.0.1:5433`. Nilai koneksi awal sudah tersedia di `.env.example`:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5433
DB_DATABASE=inventaris
DB_USERNAME=postgres
DB_PASSWORD=inventaris_local
```

Sesuaikan nilai tersebut jika konfigurasi Anda berbeda. Database disimpan dalam Docker volume agar tetap tersedia setelah container dihentikan.

## Alur penggunaan

1. Pastikan PostgreSQL aktif dengan `docker compose up -d`.
2. Jalankan aplikasi menggunakan `php artisan serve`, lalu buka <http://127.0.0.1:8000>.
3. Pada kunjungan pertama, aplikasi menjalankan migrasi otomatis. Isi nama, email, dan password minimal 12 karakter pada halaman setup untuk membuat akun administrator.
4. Login, lalu buka menu **Kategori** untuk menambahkan kategori.
5. Buka menu **Barang Masuk** untuk menambah stok barang yang terdaftar atau mendaftarkan barang baru. Kode `INV-...` dibuat otomatis dan dapat diedit; kategori bersumber dari menu Kategori. Riwayat barang masuk tersedia di halaman yang sama.
6. Gunakan menu **Barang Keluar** untuk mencatat barang yang dikeluarkan. Jumlah barang keluar tidak boleh melebihi stok tersedia; riwayat barang keluar tampil di halaman yang sama.
7. Gunakan **Mutasi Internal** untuk memindahkan barang ke lokasi yang sudah ada atau menambahkan lokasi baru. Jumlah stok tetap dan perpindahan tercatat di riwayat mutasi internal.
8. Buka **Data Inventaris** untuk melihat semua barang dan stok saat ini. Gunakan filter pencarian, kategori, lokasi, atau kondisi; pilih **Hapus pemfilteran** untuk menampilkan seluruh barang kembali.
9. Buka **Laporan** untuk melihat laporan barang, menerapkan filter, lalu mengunduh PDF atau Excel (.xlsx).
10. Pilihan bahasa disimpan dalam sesi, sedangkan tema disimpan di browser.

Kategori yang masih digunakan barang tidak dapat dihapus. Mengubah nama kategori akan memperbarui barang yang menggunakan kategori tersebut.

Untuk mengisi 20 contoh barang secara idempoten, jalankan:

```powershell
php artisan db:seed
```

## Pengembangan dan pengujian

```powershell
php artisan test
```

Untuk menghentikan PostgreSQL tanpa menghapus datanya:

```powershell
docker compose down
```

Jangan gunakan `docker compose down -v` kecuali memang ingin menghapus volume database beserta seluruh datanya.
