# Inventaris Kantor

Aplikasi sederhana untuk mencatat barang kantor, jumlah unit, kategori, lokasi, kondisi, dan tanggal pembelian. Dibangun dengan Laravel dan PostgreSQL.

Kategori dikelola melalui menu **Kategori**. Tambahkan kategori sebelum mencatat barang; kategori yang dipakai barang tidak dapat dihapus. Kode barang seperti `INV-001` diisi otomatis dan tetap dapat diedit.

## Persiapan

Pastikan PHP, Composer, Docker Desktop, dan ekstensi PHP `pdo_pgsql` sudah tersedia. Compose menjalankan PostgreSQL di `127.0.0.1:5433`, sehingga tidak bentrok dengan PostgreSQL lokal di port `5432`.

1. Salin `.env.example` menjadi `.env`. Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` jika diperlukan. Nilai awal database lokal adalah `inventaris`, `postgres`, dan `inventaris_local`.
2. Jalankan perintah berikut dari folder proyek:

```powershell
docker compose up -d
composer install
php artisan key:generate
php artisan serve
```

3. Buka alamat yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`. Pada kunjungan pertama, aplikasi menjalankan migrasi otomatis dan menampilkan formulir pembuatan akun administrator. Password administrator minimal 12 karakter.
4. Setelah akun dibuat, login melalui halaman yang tersedia. Dashboard dan data inventaris hanya dapat diakses setelah login sebagai administrator.
5. Ganti bahasa Indonesia/Inggris melalui pilihan bahasa dan aktifkan/nonaktifkan mode gelap dari tombol preferensi. Pilihan bahasa tersimpan di sesi, sedangkan tema tersimpan di browser.

Untuk menambahkan lima contoh barang, jalankan `php artisan db:seed`. Untuk menghentikan database tanpa menghapus datanya, jalankan `docker compose down`.
