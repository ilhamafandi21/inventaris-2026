# Inventaris Kantor

Aplikasi web sederhana untuk mengelola inventaris kantor menggunakan Laravel dan PostgreSQL. Antarmuka tersedia dalam Bahasa Indonesia dan English, dengan tema terang dan gelap.

## Fitur

- Login administrator dan formulir pembuatan akun admin saat pertama kali aplikasi dibuka.
- Migrasi database berjalan otomatis pada kunjungan pertama.
- Dashboard ringkasan barang, unit, stok menipis, dan kategori.
- CRUD kategori; kategori pada barang dipilih dari data kategori yang sudah dibuat.
- CRUD barang, pencarian, filter, kondisi, lokasi, jumlah, dan tanggal pembelian.
- Kode barang otomatis berurutan (`INV-001`, `INV-002`, dan seterusnya), tetap dapat diedit, serta divalidasi unik.
- Pilihan bahasa Indonesia/English dan mode gelap.

## Persyaratan

- PHP 8.3 atau lebih baru dengan ekstensi `pdo_pgsql`.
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
5. Buka **Data inventaris** dan tambahkan barang. Kode `INV-...` diisi otomatis dan dapat diedit; pilihan kategori bersumber dari menu Kategori.
6. Pilihan bahasa disimpan dalam sesi, sedangkan tema disimpan di browser.

Kategori yang masih digunakan barang tidak dapat dihapus. Mengubah nama kategori akan memperbarui barang yang menggunakan kategori tersebut.

Untuk mengisi lima contoh barang, jalankan:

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
