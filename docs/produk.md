# Produk

## Masalah
Mahasiswa tergabung di banyak grup WhatsApp kuliah. File dan percakapan penting tenggelam di antara chat lain. File lama juga bisa tidak bisa diakses lagi dari WhatsApp. Hasilnya: sulit menemukan materi, dan deadline bisa terlewat.

## Pengguna utama
Mahasiswa yang aktif di banyak grup WhatsApp kuliah. Asumsi ini masih perlu dikonfirmasi lewat wawancara pengguna (lihat panduan wawancara).

## Cara kerja singkat
Pengguna scan QR untuk menghubungkan WhatsApp lewat WAHA. WAHA mengirim setiap pesan ke Laravel lewat webhook. Laravel menyimpan pesan dan file ke database dan storage. Pengguna menelusurinya di dashboard.

## Fitur inti (prioritas 1)
- Simpan file otomatis saat masuk.
- Pilih grup atau kontak yang dilacak.
- Folder per mata kuliah (satu atau beberapa grup dipetakan ke satu mata kuliah).
- Pencarian dan filter berdasarkan chat, pengirim, tanggal, dan jenis file.
- Tandai pesan atau file penting.
- Dashboard bergaya WhatsApp Web, hanya baca.

## Nilai tambah (prioritas 2)
- Deteksi deadline dari pesan (kata seperti "dikumpul", "deadline", tanggal). Pengguna mengonfirmasi sebelum jadi tugas.
- Halaman "Perlu Ditindaklanjuti" berisi deadline dan pesan penting (bisa tampil sebagai Kanban).
- Pengingat dan peringatan session WhatsApp terputus.
- Deteksi file duplikat atau revisi.
- Pencarian semantik (berdasarkan makna) untuk isi chat, lalu isi file. Dikerjakan setelah pencarian kata kunci berjalan.

## Layar
1. Login dua langkah: nomor WhatsApp lalu OTP (6 digit, dikirim lewat WhatsApp).
2. Koneksi WhatsApp: scan QR, pilih grup, status session.
3. Chat: tiga kolom (daftar chat, percakapan, info chat dengan tab Media, Dokumen, Link).
4. Semua File: tabel file lintas grup dengan filter dan unduh ZIP.
5. Perlu Ditindaklanjuti: deadline terdeteksi, deadline aktif, pesan penting.
6. Versi ponsel: satu kolom bergantian.

## Yang sengaja tidak dibuat
- Mengirim atau membalas pesan dari dashboard.
- Menjanjikan riwayat chat sebelum akun terhubung.
- Penyimpanan S3/MinIO.

## Risiko dan keputusan terbuka
- WAHA tidak resmi, nomor bisa diblokir. Uji dengan nomor cadangan dan batasi pengiriman otomatis (OTP).
- Privasi: aplikasi menyimpan pesan orang lain di grup. Sediakan hapus data, batas lama penyimpanan, dan akses hanya untuk pemilik data.
- Login OTP memerlukan satu nomor bot milik sistem untuk mengirim kode.
- Ringkasan dengan AI berarti isi chat dikirim ke pihak ketiga, jadi butuh persetujuan pengguna.
