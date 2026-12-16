# Inventaris Kantor

Aplikasi sederhana untuk mencatat barang kantor, jumlah unit, kategori, lokasi, kondisi, dan tanggal pembelian. Dibangun dengan Laravel dan PostgreSQL.

Kategori dikelola melalui menu **Kategori**. Tambahkan kategori sebelum mendaftarkan barang baru; kategori yang dipakai barang tidak dapat dihapus. Menu **Barang Masuk** dan **Barang Keluar** masing-masing memiliki form dan riwayat transaksi sendiri. Barang keluar tidak dapat melebihi jumlah tersedia. **Mutasi Internal** memindahkan barang antar lokasi kantor tanpa mengubah jumlah stok; pilih lokasi yang sudah ada atau tambahkan lokasi baru. Riwayat mencatat lokasi asal dan tujuan. **Data Inventaris** menampilkan semua barang dan stok saat ini, dengan pencarian dan filter kategori, lokasi, serta kondisi. Gunakan **Hapus pemfilteran** untuk kembali melihat seluruh barang. Menu **Laporan** menyediakan daftar barang dengan filter yang sama dan unduhan PDF maupun Excel (.xlsx). Kode barang seperti `INV-001` diisi otomatis saat mendaftarkan barang dan tetap dapat diedit.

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
5. Tambahkan kategori, lalu gunakan menu **Barang Masuk** atau **Barang Keluar**. Riwayat masing-masing transaksi tersedia di halaman menu tersebut.
6. Gunakan **Mutasi Internal** untuk memindahkan barang dari satu lokasi kantor ke lokasi lain. Stok barang tidak berubah.
7. Buka **Data Inventaris** untuk melihat seluruh barang dan stok saat ini, lalu gunakan filter atau **Hapus pemfilteran**.
8. Buka **Laporan** untuk memfilter data barang dan mengunduh laporan PDF atau Excel.
9. Ganti bahasa Indonesia/Inggris melalui pilihan bahasa dan aktifkan/nonaktifkan mode gelap dari tombol preferensi. Pilihan bahasa tersimpan di sesi, sedangkan tema tersimpan di browser.

Untuk menambahkan 20 contoh barang, jalankan `php artisan db:seed`. Seeder aman dijalankan ulang dan tidak menggandakan kode contoh. Untuk menghentikan database tanpa menghapus datanya, jalankan `docker compose down`.
