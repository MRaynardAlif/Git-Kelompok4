# HalalChain — Sistem Jaminan Halal & Rantai Pasok UMKM

Aplikasi web manajemen rantai pasok dan kesiapan sertifikasi halal untuk UMKM pangan.
Dibangun dengan PHP native (arsitektur MVC monolitik), MySQL/MariaDB, dan Dompdf untuk ekspor laporan SJH (PDF).

Panduan ini menjelaskan cara menjalankan proyek di komputer lokal. Tersedia dua jalur: **XAMPP** dan **Laragon** — pilih salah satu sesuai yang terpasang di komputer Anda, lalu ikuti langkahnya dari atas ke bawah.

---

## 1. Prasyarat

| Perangkat | Versi | Keterangan |
|-----------|-------|------------|
| XAMPP **atau** Laragon | PHP 8.1+ | Menyediakan Apache, MySQL/MariaDB, dan PHP. Tim menggunakan PHP 8.5. |
| [Composer](https://getcomposer.org/) | 2.x | Untuk memasang Dompdf (satu-satunya library pihak ketiga). |
| Git | — | Untuk menarik kode dari repositori. |

Cek instalasi di terminal:

```bash
php -v          # minimal PHP 8.1
composer -V
```

> Jika `php` tidak dikenali di terminal, gunakan PHP bawaan XAMPP/Laragon dengan path lengkap (contoh ada di langkah 7).

**Path penting yang berbeda antar stack:**

| Hal | XAMPP | Laragon |
|-----|-------|---------|
| Folder web root | `C:\xampp\htdocs` | `C:\laragon\www` |
| PHP | `C:\xampp\php\php.exe` | `C:\laragon\bin\php\php-8.x.x\php.exe` |
| MySQL client | `C:\xampp\mysql\bin\mysql.exe` | `C:\laragon\bin\mysql\mysql-8.0.x-winx64\bin\mysql.exe` |
| Panel kontrol | XAMPP Control Panel | Laragon (Full/Mini) |
| phpMyAdmin | `http://localhost/phpmyadmin` | `http://localhost/phpmyadmin` |

Kredensial database bawaan keduanya sama: user `root`, password kosong.

## 2. Kloning repositori

Letakkan proyek di folder web root agar bisa diakses via Apache:

```bash
# XAMPP:
cd C:\xampp\htdocs

# Laragon:
cd C:\laragon\www

git clone https://github.com/MRaynardAlif/Git-Kelompok4.git
cd Git-Kelompok4
```

## 3. Pasang dependensi (Composer)

Folder `vendor/` tidak ikut di-commit, jadi langkah ini wajib:

```bash
composer install
```

Ini memasang Dompdf yang dibutuhkan fitur Export Laporan SJH (PDF).

## 4. Konfigurasi koneksi database

File `app/config/config.local.php` berisi kredensial lokal dan **sengaja tidak di-commit**. Buat salinannya:

```bash
copy app\config\config.local.example.php app\config\config.local.php
```

Buka file tersebut dan sesuaikan bila perlu. Nilai bawaan cocok untuk XAMPP maupun Laragon standar:

```php
<?php
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'halalchain',
    'db_user' => 'root',
    'db_pass' => '',
];
```

> Jika MySQL Anda memakai password root, isi `db_pass` sesuai milik Anda.

## 5. Nyalakan Apache dan MySQL

**XAMPP:** buka **XAMPP Control Panel** → klik **Start** pada **Apache** dan **MySQL**. Pastikan keduanya bertanda hijau.

**Laragon:** buka **Laragon** → klik **Start All**. Apache dan MySQL akan menyala bersama (ikon Laragon di tray berubah merah/hijau menandakan aktif).

## 6. Impor skema dan data contoh

**Penting:** `01_skema.sql` otomatis membuat database `halalchain` sendiri — Anda **tidak perlu** membuat database manual. Perhatikan juga bahwa file ini menjalankan `DROP DATABASE` — jika database `halalchain` sudah ada, **isinya akan terhapus** dan diganti dengan data baru.

Jalankan tiga file SQL **berurutan** (urutan ini penting). Perhatikan bahwa file pertama **tanpa** nama database, sedangkan dua berikutnya **dengan** nama database:

**XAMPP:**

```bash
# dari folder proyek (C:\xampp\htdocs\Git-Kelompok4)
C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 < docs/erd/HalalChain/01_skema.sql
C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 halalchain < docs/erd/HalalChain/seed_dummyPertanyaan.sql
C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 halalchain < docs/erd/HalalChain/02_seed.sql
```

**Laragon:**

```bash
# cek dulu nama folder MySQL Anda (nomor versi bisa berbeda):
dir C:\laragon\bin\mysql\

# lalu jalankan (sesuaikan path; contoh dengan mysql-8.0.30-winx64):
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -u root -h 127.0.0.1 < docs/erd/HalalChain/01_skema.sql
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -u root -h 127.0.0.1 halalchain < docs/erd/HalalChain/seed_dummyPertanyaan.sql
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -u root -h 127.0.0.1 halalchain < docs/erd/HalalChain/02_seed.sql
```

Kenapa file pertama tanpa nama database? Karena `01_skema.sql` sudah berisi `CREATE DATABASE halalchain` dan `USE halalchain`, jadi tidak perlu (tidak boleh) diberi nama database. Dua file berikutnya hanya berisi `INSERT` dan harus diarahkan ke database `halalchain`.

**Alternatif phpMyAdmin (sama untuk XAMPP dan Laragon):**

1. Buka `http://localhost/phpmyadmin` → tab **Import** → impor `docs/erd/HalalChain/01_skema.sql` **tanpa memilih database apa pun** (biarkan "Server: localhost" di kiri atas). File ini membuat database `halalchain` beserta seluruh tabel dan view.
2. Klik database `halalchain` di panel kiri → tab **Import** → impor `seed_dummyPertanyaan.sql`.
3. Masih di database `halalchain` → tab **Import** → impor `02_seed.sql`.

> Jangan mengimpor `seed_dummyPertanyaan.sql` atau `02_seed.sql` tanpa memilih database `halalchain` terlebih dahulu — keduanya akan gagal dengan error "Table doesn't exist" atau "No database selected".

Setelah selesai, verifikasi di phpMyAdmin: database `halalchain` harus berisi 9 tabel + 4 view, dengan 5 baris di tabel `usaha` dan 22 baris di tabel `pertanyaan_sjh`.

## 7. Jalankan aplikasi

**Cara A — via Apache (disarankan):**

Buka di peramban:

```text
XAMPP:   http://localhost/Git-Kelompok4/public/
Laragon: http://localhost/Git-Kelompok4/public/
```

File `public/.htaccess` otomatis mengarahkan semua URL ke front controller.
(Laragon juga bisa membuat virtual host otomatis, misalnya `http://git-kelompok4.test` — fitur **Virtual Hosts** di menu klik kanan Laragon. Jika aktif, akses langsung domain tersebut tanpa `/public`.)

**Cara B — via PHP built-in server (tanpa Apache):**

```bash
cd public

# XAMPP:
C:\xampp\php\php.exe -S localhost:8099

# Laragon:
C:\laragon\bin\php\php-8.2.14\php.exe -S localhost:8099
```

Lalu buka `http://localhost:8099`. Jangan menambahkan nama file router setelah port — biarkan PHP menyajikan `index.php` dan aset statis secara langsung.

## 8. Akun demo

Setelah import data contoh, login dengan akun berikut:

| Peran | Email | Password |
|-------|-------|----------|
| Pemilik UMKM | `test1@dapurnusantara.id` | `DapurNusantara001` |
| Pemilik UMKM (akun testing) | `test2@kopisenja.id` s/d `test5@sateklathak.id` | `KopiSenja002`, `MieJogja003`, `ManisRasa004`, `SateKlathak005` |
| Admin sistem | `admin@halalchain.test` | `HalalChainAdmin001` |

Pemilik UMKM: dashboard, bahan baku, pemasok, checklist SJH, laporan.
Admin: pengelolaan bank pertanyaan checklist.

## 9. Struktur proyek

```
public/          Front controller (index.php), .htaccess, assets, folder uploads
app/
  config/        Konfigurasi aplikasi & database (config.local.php tidak di-commit)
  core/          Router, Auth, Csrf, Upload
  controllers/   Controller per modul
  models/        Model (akses database via PDO)
views/           Tampilan per modul
docs/erd/        ERD, skema SQL, dan data contoh
vendor/          Dependensi Composer (tidak di-commit)
```

## 10. Troubleshooting

| Gejala | Penyebab | Solusi |
|--------|----------|--------|
| `Terjadi kesalahan pada server.` saat membuka halaman | `config.local.php` belum dibuat, atau kredensial database salah | Ulangi langkah 4; cek MySQL sudah Start |
| `Fatal error: Failed opening required .../vendor/autoload.php` | Dependensi Composer belum dipasang | Jalankan `composer install` (langkah 3) |
| `Unknown database 'halalchain'` | Skema belum diimpor (database dibuat terpisah tapi skema belum masuk) | Ulangi langkah 6 mulai dari `01_skema.sql` |
| Tabel tidak ada atau data pertanyaan kosong | `01_skema.sql` diimpor sambil memberi nama database (file ini membuat databasenya sendiri), atau file SQL diimpor tidak berurutan | Ulangi langkah 6: file pertama **tanpa** nama database, dua berikutnya **dengan** `halalchain` |
| Data lama hilang setelah impor | Memang perilaku `01_skema.sql` (DROP + CREATE) | File ini selalu mengganti seluruh isi database `halalchain`; backup dulu bila ada data penting |
| `Connection refused` / MySQL gagal start | MySQL belum Start, port 3306 dipakai aplikasi lain | **XAMPP:** Start MySQL di Control Panel, cek log. **Laragon:** Start All; pastikan tidak ada MySQL lain (mis. XAMPP) yang jalan bersamaan |
| `'mysql.exe' is not recognized` | Path MySQL salah / nomor versi folder berbeda | Cek nama folder sesungguhnya: `dir C:\laragon\bin\mysql\` atau `dir C:\xampp\mysql\bin\` |
| Halaman login muncul tapi CSS/JS tidak termuat saat pakai `php -S` | Server dijalankan dengan router script yang menelan aset statis | Jalankan `php -S localhost:8099` tanpa nama file router (langkah 7 Cara B) |
| `403 Permission denied` saat `git push` | Akun GitHub Anda belum ditambahkan sebagai collaborator | Minta pemilik repo (MRaynardAlif) menambahkan akun Anda via Settings → Collaborators |
| Gagal unggah foto/sertifikat | Folder `public/uploads/` tidak dapat ditulis | Beri izin tulis pada folder tersebut |
| Login selalu gagal dengan akun demo | Data contoh belum diimpor, atau password salah ketik | Ulangi langkah 6; salin password persis dari tabel di atas (case-sensitive) |

---
