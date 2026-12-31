# WAhRapi
Website yang melacak chat dan file dari akun WhatsApp yang dikoneksi oleh pengguna dengan menggunakan bot Unofficial yaitu WAHA (WhatsApp HTTP API) yang dijalankan di server terpisah. Website Dashboard adalah halaman web utama yang menjadi antarmuka bagi pengguna untuk menggunakan fitur-fitur yang disediakan.

## Daftar Isi
- [Kelompok](#kelompok)
- [Rumusan Masalah](#rumusan-masalah)
- [Fitur Utama](#fitur-utama)
- [Stack](#stack)
- [Server](#server)
- [Instalasi](#instalasi)

## Kelompok

Dikarenakan ide ini digunakan untuk tugas akhir dua mata kuliah, akan ada dua kelompok yang mengembangkan ide ini.

### Pengembangan Aplikasi Website

- M. Yahdi Ilhamfahmi (**108052500129**)
- Adam Riyanto Albana (**108052500080**)
- Ken Mada Bintang Mahaputra (**108052500147**)
- Rayindarari Damba Bijaksana (**102062400028**)

### Perancangan Interaksi

- M. Yahdi Ilhamfahmi (**108052500129**)
- I Nyoman Arya Purnadhi Djaya (**108052500040**)

## Rumusan Masalah

Ide ini muncul karena M. Yahdi Ilhamfahmi kesusahan untuk mengatur chat WhatsApp beliau (eits sudah tua aja) ketika mendapati banyak file ataupun percakapan penting yang keluar dari banyaknya grup kuliah. Masalah ini sudah membuat orang ini kewalahan, ditambah lagi chat WhatsApp yang membuat file lama tidak dapat diakses kembali. Dia pun frustasi dan mencoba membuat aplikasi yang dapat membantu menyelesaikan masalah ini.

## Fitur Utama

WAhRapi membantu pengguna mengumpulkan dan menelusuri percakapan serta file dari chat WhatsApp yang dipilih. Fitur yang telah tersedia antara lain:

- **Login dengan OTP WhatsApp** - kode sekali pakai dikirim lewat WAHA untuk masuk ke aplikasi.
- **Koneksi WhatsApp bertahap** - hubungkan akun dengan QR, sinkronkan daftar chat, lalu pilih grup atau kontak yang ingin dilacak. Chat dapat dicari, difilter, dan diberi tingkat prioritas.
- **Dashboard percakapan hanya-baca** - lihat daftar chat dan riwayat pesan yang tersimpan, serta panel media, dokumen, dan tautan. Aplikasi tidak menyediakan pengiriman atau balasan pesan.
- **Penyimpanan pesan dan media otomatis** - pesan baru dari chat yang dilacak diproses melalui webhook. Pengunduhan media dapat diatur dari halaman pengaturan; file disimpan di storage lokal aplikasi.
- **Manajer file** - telusuri lampiran dan tautan lintas chat, cari berdasarkan kata kunci, pratinjau atau unduh lampiran, dan unduh beberapa file sekaligus sebagai ZIP. Pencarian semantik tersedia jika layanan Ollama dan model embedding telah disiapkan.
- **Deteksi dan pengelolaan tugas** - aplikasi dapat mendeteksi pesan yang mungkin berisi tugas. Hasil deteksi perlu dikonfirmasi pengguna sebelum masuk ke papan Kanban; tugas juga bisa dikelola secara manual.
- **Pengaturan dan pengelolaan data** - atur unduhan media, deteksi tugas, notifikasi sesi terputus, serta masa retensi. Pengguna dapat menghapus data percakapan/tugas atau menghapus akun.
- **Status koneksi waktu nyata** - perubahan status sesi WhatsApp dapat ditampilkan di aplikasi dan memberi notifikasi jika opsi terkait diaktifkan.

### Batasan penting

- Data hanya dikumpulkan setelah akun terhubung; riwayat sebelum koneksi tidak dijanjikan.
- Hanya chat yang dipilih untuk dilacak yang diproses. Pastikan pilihan chat dan pengaturan unduhan sesuai kebutuhan.
- WAHA adalah integrasi WhatsApp tidak resmi dan penggunaannya memiliki risiko terhadap akun WhatsApp.
- Pencarian semantik dan tahap semantik deteksi tugas memerlukan Ollama. Tanpa Ollama, pencarian kata kunci dan deteksi berbasis kata kunci tetap dapat digunakan.
- Deteksi otomatis apakah pengirim merupakan dosen, deteksi file duplikat/revisi, dan penandaan pesan/file penting belum tersedia sebagai alur pengguna yang lengkap.

## Stack

### 1. Docker

Server Laravel, database MariaDB, beserta WAHA, semua akan dijalankan didalam sebuah container agar ketika proses pengembangan dan deployment dapat dilakukan dengan lebih mudah. Terutama untuk proses pengembangan, di mana banyak laptop dari anggota kelompok memiliki konfigurasi yang berbeda untuk stack yang digunakan (terutama untuk PHP). Maka dari itu, Docker adalah pilihan yang pas untuk ini di mana setupnya lebih mudah dipahami dan ringan untuk digunakan.

### 2. Laravel 13 + PHP 8.3

Tentu saja kita menggunakan Laravel, terutama Laravel 13 (versi terbaru per 13 Desember 2026) menggunakan PHP 8.3 minimum (PHP 8.4+ seharusnya masih bisa digunakan). Kita akan menggunakan storage lokal yang disediakan Laravel dan tidak menggunakan S3 seperti MinIO.

### 3. TailwindCSS

Bootstrap walaupun bagus dan dapat mempermudah pekerjaan, akan memberi kita batasan ketika mendesain UI berdasarkan visi yang sudah dibayangkan.

### 4. Blade + Livewire

Kita tidak akan menjauhi Laravel Blade, di mana syntax masih sama dengan HTML. Tapi, kita masih membutuhkan Livewire untuk mempersiapkan jika ada komponen UI yang butuh live data.

### 5. MariaDB

Database SQL yang akan digunakan. Awalnya, penulis berpikiran untuk menggunakan PostgreSQL karena query yang digunakan tidak jauh beda dengan MySQL pada umumnya. Akan tetapi, MariaDB adalah pilihan yang tepat untuk project pemula dan dapat diakses dengan mudah menggunakan phpMyAdmin.

### 6. WAHA (WhatsApp HTTP API)

Komponen utama yang membuat website ini bekerja. WAHA akan menjalankan bot menggunakan akun yang telah disambungkan untuk membaca chat dan file yang dikirim beserta pengirimnya (kontak individu atau grup). WAHA akan disambungkan dengan Laravel menggunakan Webhook, di mana setiap chat yang didapatkan oleh WAHA akan disampaikan ke Laravel yang kemudian diproses ke database.

## Server

Tentu saja menggunakan stack seperti ini, website hosting aplikasi statis tidak dapat mengatasinya. Jadi, kita memerlukan VPS atau server yang dapat menjalankan Docker dan dilakukan konfigurasi Nginx untuk Reverse Proxy. Semua stack akan dijalankan dalam satu server ini.

## Instalasi

Semua perintah dijalankan dari folder utama project menggunakan `docker.sh`.

### Prasyarat
- Git
- Docker beserta plugin Docker Compose
- Bash dan OpenSSL (Linux, macOS, atau Windows dengan WSL2)
- Khusus produksi: VPS dengan Nginx dan domain yang sudah diarahkan ke server

PHP, Composer, Node.js, dan MariaDB tidak perlu dipasang di komputer karena sudah disediakan oleh Docker.

### Pengembangan

#### Setup
```sh
git clone https://github.com/yahdee2702/wahrapi wahrapi
cd wahrapi
./docker.sh dev:setup
./docker.sh dev:migrate
./docker.sh dev:seed
```

Saat pertama kali dijalankan, file `.env.docker` dibuat otomatis beserta password dan key acak. File ini berisi rahasia, jadi jangan di-commit.

| Layanan | Alamat |
|---|---|
| Website | http://localhost:8080 |
| Dashboard WAHA | http://127.0.0.1:3000/dashboard |
| MariaDB | 127.0.0.1:3306 |

Login dashboard WAHA ada di `.env.docker` (`WAHA_DASHBOARD_USERNAME` dan `WAHA_DASHBOARD_PASSWORD`).

Perubahan kode langsung terlihat tanpa build ulang.

#### Perintah

| Perintah | Fungsi |
|---|---|
| `./docker.sh dev:setup` | Build image dan menjalankan semua container |
| `./docker.sh dev:migrate` | Menjalankan migration |
| `./docker.sh dev:migrate fresh` | Menghapus semua tabel lalu migration ulang |
| `./docker.sh dev:seed` | Menjalankan `DatabaseSeeder` |
| `./docker.sh dev:seed NamaSeeder` | Menjalankan seeder tertentu |
| `./docker.sh dev:delete` | Menghapus container, image hasil build, dan volume (database serta sesi WhatsApp) |

Perintah Artisan atau Composer lainnya dijalankan di dalam container:
```sh
docker exec -it -u www-data laravelapp-dev-app-1 php artisan make:model Chat -m
docker exec -it -u www-data -e HOME=/tmp laravelapp-dev-app-1 composer require nama/paket
```

#### Jika port bentrok
Ubah nilainya di `.env.docker`, lalu jalankan `dev:setup` lagi.

| Variabel | Default |
|---|---|
| `DEV_HTTP_PORT` | 8080 |
| `DB_FORWARD_PORT` | 3306 |
| `WAHA_PORT` | 3000 |
| `VITE_PORT` | 5173 |

#### Memakai MariaDB yang sudah ada
Agar tidak menjalankan container MariaDB tambahan, isi `.env.docker`:
```env
DEV_DB_HOST=host.docker.internal
DEV_DB_PORT=3306
```
Lalu sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan database yang sudah dibuat di MariaDB tersebut.

#### Catatan testing
Sebelum menjalankan `php artisan test` di dalam container, tambahkan `force="true"` pada `DB_CONNECTION`, `DB_DATABASE`, dan `DB_URL` di `phpunit.xml`. Tanpa itu, test dapat menghapus database pengembangan.

### Menghubungkan WhatsApp
1. Buka dashboard WAHA dan login.
2. Jalankan session `default`.
3. Scan QR code dari WhatsApp melalui menu **Perangkat Tertaut**.
4. Atur webhook session ke endpoint Laravel, contohnya `http://app:8080/api/webhook/waha`, dengan event `message`.

Alamat `app:8080` adalah alamat Laravel di jaringan internal Docker.

### Produksi

#### Setup
```sh
git clone <url-repository> wahrapi
cd wahrapi
cp .env.docker.example .env.docker
```
Isi `APP_DOMAIN` di `.env.docker`, lalu jalankan:
```sh
./docker.sh prod:setup
./docker.sh prod:migrate
```

`prod:setup` membuat konfigurasi Nginx di `docker/nginx/<domain>.conf`. Pasang di server dengan perintah yang ditampilkan di terminal.

#### HTTPS
```sh
sudo certbot --nginx -d domain-anda
```
Setelah itu isi `APP_URL=https://domain-anda` di `.env.docker` dan jalankan `./docker.sh prod:setup` lagi.

#### Update aplikasi
```sh
git pull
./docker.sh prod:setup
./docker.sh prod:migrate
```

Dashboard WAHA di server hanya bisa diakses dari server itu sendiri. Untuk membukanya dari laptop, gunakan SSH tunnel:
```sh
ssh -L 3000:127.0.0.1:3000 user@ip-server
```
