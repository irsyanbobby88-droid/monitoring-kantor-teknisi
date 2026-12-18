# Fieldstats Kantor — Kerangka Laravel

Proyek Laravel 13 + Inertia/React (Breeze) untuk menggantikan aplikasi monitoring & Teknisi yang sebelumnya berbasis React + localStorage.

## Yang sudah terpasang

- Laravel 13.46, PHP 8.3.37 (portabel), Composer 2.11
- Breeze (React/Inertia) + Ziggy, autentikasi daftar/login/logout
- MariaDB 10.4, database `monitoring_kantor` (migrasi awal sudah jalan)
- Aset frontend sudah di-build ke `public/build`

## Menjalankan

```bat
cd "D:\BOBBY\WEB KANTOR\laravel"
"C:\Users\840008\.config\freebuff-desktop\local-projects\0b65145a-2d03-4186-b801-0ababbab18f1\threads\210ea22c3c460150578f3b474b3a3e675b7240b355a7a1ba468de38ef875f2f3\.tools\php83\php.exe" artisan serve --host=127.0.0.1 --port=8000
```

Buka http://127.0.0.1:8000 — akun uji (semua password `Rahasia123!`):

| Email | Peran | Dibuka |
| --- | --- | --- |
| `bayu@kantor.test` | teknisi | `/lapangan/order` |
| `hd@kantor.test` | operator | `/hd` |
| `admin@kantor.test` | admin | `/dashboard` |

**Ganti/hapus akun ini sebelum dipakai sungguhan.**

Data demo diisi dengan:

```bat
php artisan migrate
php artisan db:seed --class=DemoAlurSeeder
```

## Catatan lingkungan

- PHP & Composer proyek ada di `.tools/` pada folder kerja agen, bukan di XAMPP. XAMPP tetap PHP 8.0 dan tidak diubah.
- `node_modules` tidak disalin. Untuk mengubah tampilan: `npm install` lalu `npm run dev` (aset build yang ada tetap dipakai kalau `npm run dev` tidak jalan).
- GitHub diblokir dari mesin ini, jadi Composer diarahkan ke mirror Tencent (`COMPOSER_HOME` lokal). Kalau suatu paket 404, pakai mirror Huawei atau unduh manual.
- `.env` berisi kunci aplikasi dan kredensial DB lokal; jangan di-commit.

## Alur order & HD yang sudah jalan

1. Teknisi menerima order, berangkat, mulai pengerjaan, lalu selesai (tahap tidak bisa dilompati).
2. Di tahap pengerjaan, teknisi mengajukan HD **PSB / LOGIC / DAMAN**. Tiket dimulai sebagai draf.
3. Bukti diunggah berurutan (foto atau titik GPS); tiket baru bisa dikirim ke HD setelah semua bukti lengkap.
4. Tim HD (`/hd`) mengambil tiket, lalu menyelesaikan dengan keterangan atau membatalkannya dengan alasan.
5. Status dan keterangan HD tampil di kartu order teknisi. Order tidak bisa ditutup selama tiket HD masih draf/dikirim/diproses.

## Halaman order & HD versi kaca (Fase 0 lanjutan)

- `resources/js/Layouts/LapanganLayout.jsx` kini memakai kerangka `.tkn-halaman`
  + `.tkn-latar` + `.tkn-ponsel` dari aplikasi lama. Lonceng membuka `Sheet`
  notifikasi; atribut `data-app="lapangan"` dipasang saat layout aktif.
- `resources/js/Pages/Lapangan/Order.jsx` memakai `.tkn-kartu`, `.tkn-ringkasan`,
  `.tkn-chip`, `.tkn-order-progres`, `Bar`/`Pill`/`Sheet`/`Kosong`. Semua aksi
  server tetap: tahap berurutan, draf HD + unggah bukti berurutan, kirim/hapus
  draf, tanya HD, dan pembatalan dengan alasan.
- `resources/js/Layouts/DashboardLayout.jsx` baru: shell gelap `.app-shell`,
  ambient blur, sidebar ikon, dan topbar untuk tim HD.
- `resources/js/Pages/Hd/Index.jsx` memakai `glass-card`, `card-header`, `chip`,
  `pill`, `btn`, dan `empty-state`; foto/GPS bukti tetap tampil.
- `resources/css/glass-helper.css` berisi kelas baru yang meneruskan token lama
  (`.tkn-bukti*`, `.tkn-tiga-kolom`, `.hd-daftar`, `.hd-bukti*`, `.hd-filter`).

Tangkapan layar hasilnya: `docs/baseline/glass-order.png`,
`glass-order-sheet.png` (bila ada), `glass-hd.png`, `glass-hd-semua.png`,
`glass-notif-sheet.png`.

Belum dipindahkan: bottom nav 5 tab (Performance, HD, About, Profil belum punya
rute), halaman login bergaya kaca, dan halaman dashboard Breeze.

## Notifikasi teknisi

Saat tim HD mengambil, menyelesaikan, atau membatalkan tiket, teknisi pemilik
tiket menerima notifikasi dalam aplikasi (tabel `notifications`, channel
`database`). Lonceng di header aplikasi lapangan menampilkan jumlah yang belum
dibaca; panelnya berisi judul, uraian beserta keterangan/alasan HD, dan waktu.
Mengklik satu kabar menandainya terbaca lalu membuka halaman order; tersedia juga
"Tandai semua dibaca". Notifikasi tetap tersimpan walau teknisi sedang menutup
aplikasi (bukan push, muncul saat halaman dibuka/dimuat ulang).

Rute: `POST /lapangan/notifikasi/{notification}/baca` dan
`POST /lapangan/notifikasi/baca-semua`, keduanya hanya untuk pemilik notifikasi
(teknisi lain mendapat 403). Props dibagikan lewat `HandleInertiaRequests`
(`notifikasi.daftar` 15 terakhir, `notifikasi.baru` jumlah belum dibaca).

Bukti disimpan di disk privat `storage/app/private/bukti/{tiket}` dan disajikan lewat rute ber-otorisasi `/bukti/{bukti}`. Titik GPS diambil dari koordinat perangkat/manual; bila kosong, server membaca GPS dari EXIF foto.

## Uji

```bat
php artisan test --filter=AlurOrderHdTest
```

## Fase 0 — baseline & salinan CSS (berjalan)

Tangkapan layar pembanding ada di `docs/baseline/`: `monitoring-login.png`,
`monitoring-dashboard.png`, `teknisi-beranda.png`, dan `laravel-login-setelah-css.png`.
Skrip pengambilnya: `tools/baseline-shots.mjs` (Playwright + Chrome lokal, mengisi
login demo dan sesi teknisi id 9 di aplikasi lama).

CSS lama disalin apa adanya sesuai `docs/RENCANA-PINDAH-UI.md`:

- `resources/css/base.css` — `src/index.css` (token gelap, reset, font).
- `resources/css/dashboard.css` — `src/App.css` (shell gelap, sidebar, kartu kaca).
- `resources/css/lapangan.css` — `src/teknisi/teknisi.css`. Hanya aturan global
  `html/body` yang dibatasi menjadi `html[data-app='lapangan']`, sesuai rencana;
  semua `.tkn-*` tetap utuh.

Ketiganya diimpor di `resources/js/app.jsx` setelah `css/app.css`, dan font
`Plus Jakarta Sans` + `Instrument Serif` dipasang di `resources/views/app.blade.php`.

Komponen yang tidak bergantung data ikut disalin: `Components/ui.jsx`
(`StatCard`, `StatusPill`, `Chips`, `SearchField`, `Initials`, `Switch`,
`PanelHead`), `Components/icons.jsx`, dan `Components/Lapangan/bits.jsx`
(`Pill`, `Ring`, `Bar`, `Kosong`, `Sheet`, `Inisial`).

Sisa Fase 0: membuat `DashboardLayout` dan `LapanganLayout` berisi markup statis,
lalu membandingkan shell dengan `docs/baseline/` pada 1440 dan 390 px.

## Langkah berikutnya

1. Pindahkan UI glassmorphism penuh (Performance, Order, HD, About, Profil) mengikuti `docs/RENCANA-PINDAH-UI.md`.
2. Pindahkan daftar order/dashboard monitoring ke MariaDB (impor spreadsheet).
3. Baca EXIF GPS di server (saat ini titik GPS dikirim dari browser/isi manual) dan kompres foto sebelum unggah.
4. Arahkan DocumentRoot Apache/Virtual Host ke folder `public` saat siap dipakai di kantor.
