# Inventaris Kantor

Aplikasi sederhana untuk mencatat barang kantor, jumlah unit, kategori, lokasi, kondisi, dan tanggal pembelian. Dibangun dengan Laravel dan PostgreSQL.

> Versi ini belum dilengkapi autentikasi. Batasi penggunaan pada lingkungan lokal atau jaringan internal tepercaya.

## Persiapan

Pastikan PHP, Composer, Docker Desktop, dan ekstensi PHP `pdo_pgsql` sudah tersedia. Compose menjalankan PostgreSQL di `127.0.0.1:5433`, sehingga tidak bentrok dengan PostgreSQL lokal di port `5432`.

1. Salin `.env.example` menjadi `.env`. Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` jika diperlukan. Nilai awal database lokal adalah `inventaris`, `postgres`, dan `inventaris_local`.
2. Jalankan perintah berikut dari folder proyek:

```powershell
docker compose up -d
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

3. Buka alamat yang ditampilkan Artisan, biasanya `http://127.0.0.1:8000`. Untuk menghentikan database tanpa menghapus datanya, jalankan `docker compose down`.

Seeder menambahkan lima contoh barang dan aman dijalankan kembali tanpa menggandakan kode contoh tersebut.
