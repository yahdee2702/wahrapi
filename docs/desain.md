# Desain

Tema: **gelap dengan aksen biru**. Font: **DM Sans**. Referensi bentuk: dashboard file manager gelap (sidebar kiri, area konten, kartu dan tabel dengan sudut membulat).

File Figma: https://www.figma.com/design/6NPNpMjeQgP1izJSNHnxat/WAhRapi-Design
Halaman: `Foundations` (warna, tipografi), `Components`, `Screens` (login desktop dan ponsel).

## Token warna (nama Figma -> variabel CSS)
Nilai berikut diturunkan dari variable di Figma. Jadikan konfigurasi Tailwind atau CSS variables dengan nama yang sama.

| Token | CSS | Nilai |
|---|---|---|
| bg/canvas | --color-bg-canvas | #141518 |
| bg/surface | --color-bg-surface | #1D1F23 |
| bg/raised | --color-bg-raised | #272A30 |
| bg/hover | --color-bg-hover | #32353D |
| border/default | --color-border-default | #32353D |
| border/strong | --color-border-strong | #6B707B |
| text/primary | --color-text-primary | #FFFFFF |
| text/secondary | --color-text-secondary | #C9CCD3 |
| text/muted | --color-text-muted | #9297A2 |
| text/disabled | --color-text-disabled | #6B707B |
| text/link | --color-text-link | #9B9BFF |
| text/on-accent | --color-text-on-accent | #FFFFFF |
| text/on-warning | --color-text-on-warning | #141518 |
| accent/default | --color-accent-default | #2B2BF5 |
| accent/hover | --color-accent-hover | #5C5CFF |
| accent/pressed | --color-accent-pressed | #1F1FD6 |
| accent/subtle | --color-accent-subtle | #1B1D4D |
| focus/ring | --color-focus-ring | #9B9BFF |
| status/danger | --color-status-danger | #FA3440 |
| status/success | --color-status-success | #34C759 |
| status/warning | --color-status-warning | #F0C228 |

## Spacing dan radius
- Spacing: 4, 8, 12, 16, 24, 32 px (`--space-4` dst.)
- Radius: sm 4, md 8, lg 12, full 999 px (`--radius-sm` dst.)
- Tombol, input, dan chip memakai radius md. Kartu dan tabel memakai radius lg. Badge dan avatar memakai full.

## Tipografi (DM Sans)
| Gaya | Ukuran / tinggi baris | Berat |
|---|---|---|
| Display | 32 / 40 | Bold |
| Heading H1 | 24 / 32 | Bold |
| Heading H2 | 20 / 28 | SemiBold |
| Heading H3 | 16 / 24 | SemiBold |
| Body Regular | 14 / 20 | Regular |
| Body Medium | 14 / 20 | Medium |
| Label | 13 / 16 | Medium |
| Caption | 12 / 16 | Regular |

## Komponen (halaman Components)
Pakai komponen ini sebelum membuat yang baru. Nama varian ada di Figma.

| Komponen | Varian / catatan |
|---|---|
| Button | Primary, Secondary, Ghost, Danger; ukuran Medium dan Small; state Default, Hover, Disabled; ikon opsional |
| Icon Button | Secondary, Primary, Ghost |
| Input, Textarea | Default, Filled, Focus, Error, Disabled; label dan teks bantuan |
| Select | Default, Open, Disabled |
| Checkbox | Tidak dicentang, dicentang, sebagian |
| Radio, Toggle | Aktif atau tidak, Disabled |
| Phone Input | Prefiks +62, state Default, Focus, Filled, Error |
| OTP Cell, OTP Input | Enam digit; Empty, Focus, Filled, Error |
| Tab | Aktif atau tidak (Media, Dokumen, Link) |
| Nav Item | Default, Hover, Active; penghitung opsional |
| Table, Table Row | Header, baris Default, Hover, Selected; checkbox di kolom pertama |
| Badge | Neutral, Accent, Success, Warning, Danger |
| Avatar | Small dan Medium, berisi inisial |
| Stat Card, File Card | Ringkasan per jenis file dan pratinjau file |
| Chat List Item | Default, Active, Unread |
| Chat Bubble | Teks atau file |
| Kanban Card, Column, Board | Card Default dan Dragging |
| Modal, Toast | Toast: success, warning, danger |
| Logo | Sementara |

Ikon memakai Lucide (gaya garis, tebal 2). Jangan memakai emoji sebagai ikon.

## Aturan pemakaian
- Satu tombol Primary per area. Danger hanya untuk hapus atau putuskan koneksi.
- Status tidak hanya dibedakan dengan warna: sertakan teks atau ikon.
- Kontras teks minimal 4,5:1. Elemen yang bisa diklik minimal 44 px di ponsel.
- Dashboard hanya baca: jangan menambah kolom ketik pesan.
- Pastikan ada tampilan kosong, memuat, dan error untuk setiap daftar, serta peringatan saat session WhatsApp terputus.
- Ponsel: satu kolom bergantian (daftar chat lalu percakapan), navigasi bawah.

## Wireframe
Wireframe low-fidelity layar Chat, Semua File, Perlu Ditindaklanjuti, Koneksi WhatsApp, dan versi ponsel ada di artifact Design "Wireframe dashboard WAhRapi" (tata letak saja, bukan gaya visual).
