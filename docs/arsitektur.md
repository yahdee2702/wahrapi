# Arsitektur

## Container (docker-compose)
- `app`: Laravel 13 di PHP 8.3 + Apache (port 8080 di dalam container). Di dev, kode di-mount dari folder project.
- `mariadb`: MariaDB 11.8, volume `db_data`.
- `waha`: `devlikeapro/waha`, sesi di volume `waha_sessions`, media di `waha_media`. Port 127.0.0.1:3000 (dashboard WAHA di `/dashboard`).
- `node` (dev, profil `vite`): Vite dev server untuk hot reload.
- Nginx **tidak** di container: di produksi Nginx server melakukan reverse proxy ke `127.0.0.1:${PROD_APP_PORT}` (default 8000). `./docker.sh prod:setup` membuat file konfigurasi Nginx di `docker/nginx/<domain>.conf`.

Konfigurasi ada di `.env.docker` (dibuat otomatis, jangan di-commit). Dev memakai `docker-compose.yml` + `docker-compose.dev.yml`, produksi memakai `docker-compose.yml` + `docker-compose.prod.yml`. Project compose dibedakan (`-dev`, `-prod`) agar volume tidak tercampur.

Opsi dev: isi `DEV_DB_HOST=host.docker.internal` untuk memakai MariaDB yang sudah ada di komputer dan melewati container MariaDB.

Dari dalam jaringan Docker: Laravel ke WAHA lewat `http://waha:3000`, WAHA ke Laravel lewat `http://app:8080`. Variabel `WAHA_URL` dan `WAHA_API_KEY` diteruskan ke Laravel.

## Alur data
1. Pengguna login (nomor WhatsApp + OTP), lalu scan QR di halaman Koneksi. WAHA menjalankan session untuk pengguna itu.
2. Pengguna memilih chat yang dilacak.
3. WAHA mengirim event `message` ke endpoint webhook Laravel (mis. `POST /api/webhook/waha`).
4. Laravel memverifikasi permintaan (HMAC atau secret), mengabaikan chat yang tidak dilacak, menyimpan pesan, lalu mengunduh file ke storage lokal dan mencatat `attachments`.
5. Dashboard menampilkan data lewat Livewire (daftar chat, percakapan, panel file, Semua File).

Aktifkan route API dengan `php artisan install:api`. Proses berat (unduh file, ekstraksi teks, embedding) dijalankan lewat queue, jadi perlu container queue worker (belum ada di compose).

## Model data awal
- `users`, `whatsapp_sessions` (status session, milik user)
- `chats` (id WhatsApp, nama, tipe grup/kontak, dilacak atau tidak, `course_id`)
- `courses` (folder mata kuliah)
- `messages` (chat, pengirim, isi, waktu, bintang)
- `attachments` (pesan, nama, jenis, ukuran, path storage)
- `tasks` (deadline terdeteksi atau dikonfirmasi, status Kanban, sumber pesan)

Semua tabel data punya kepemilikan per pengguna dan semua query dibatasi ke pengguna yang login.

## Pencarian
1. Tahap awal: kata kunci dengan FULLTEXT di MariaDB, filter chat, pengirim, tanggal, jenis file.
2. Tahap lanjut (opsional): pencarian semantik. Laravel 13.28 ke atas mendukung kolom `vector` dan `whereVectorSimilarTo` untuk MariaDB 11.7 ke atas. Embedding lewat Laravel AI SDK dengan Ollama (`bge-m3` 1024 dimensi atau `embeddinggemma` 768 dimensi). Ekstraksi teks PDF/DOCX/PPTX dengan Apache Tika. Gabungkan pesan berdekatan sebelum dibuat embedding, dan tetap sediakan pencarian kata kunci. Uji model dengan chat berbahasa Indonesia.

## Catatan teknis
- Laravel di dev memakai user `www-data` yang UID/GID-nya disamakan dengan user host.
- Produksi: `APP_DEBUG=false`, log ke stderr, volume `app_storage` untuk `storage/`.
- Seeder di produksi tidak bisa memakai Faker (dependency dev).
- Jika `composer.lock` dibuat dengan PHP 8.4+, set `composer config platform.php 8.3.0` lalu `composer update`.
- Batasi pengiriman OTP (masa berlaku sekitar 5 menit, batas percobaan, simpan dalam bentuk hash) dan pakai nomor bot khusus.
