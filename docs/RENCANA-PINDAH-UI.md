# Rencana Pemindahan UI ke Laravel + Inertia

Tujuan: memindahkan dua antarmuka yang sudah ada — **dashboard monitoring**
(gelap, sidebar) dan **aplikasi Teknisi** (terang, bingkai ponsel) — ke Laravel +
Inertia **tanpa mengubah tampilan glassmorphism**. Yang berubah hanya sumber data
dan navigasinya: `localStorage` diganti controller, validasi, dan session Laravel.

Dokumen ini adalah rencana kerja, bukan hasil implementasi. Skema database yang
menjadi tujuan sudah ada di `database/DESAIN-SKEMA.md`.

## 1. Prinsip

1. **CSS lama adalah sumber kebenaran visual.** Tidak ada penulisan ulang gaya
   dari nol. Class, token warna, bayangan, dan blur dipertahankan.
2. **Markup React lama dipindahkan apa adanya bila memungkinkan.** Perubahan
   hanya pada pengambilan data, event handler, dan nama props.
3. **Paritas diukur, bukan dirasa.** Setiap fase dibandingkan dengan tangkapan
   layar versi lama pada ukuran layar yang sama.
4. **Satu perubahan = satu alasan.** Tidak merapikan CSS atau mengganti nama
   class di tengah pemindahan; itu mempersulit pembuktian "tampilan tidak
   berubah".

## 2. Inventaris yang dipindahkan

Sumber UI ada di proyek Vite (folder `src/` pada workspace ini); hasil build
lamanya ada di `D:\BOBBY\WEB KANTOR\assets` dan masih bisa dipakai sebagai
pembanding visual.

### Dashboard monitoring (9 menu, satu shell gelap)

| Bagian lama | Baris | Tujuan di Laravel |
| --- | --- | --- |
| `src/App.jsx` shell, sidebar, menu, tema | 628 | `Layouts/DashboardLayout.jsx` + halaman Inertia |
| `src/App.css` | 6.938 | `resources/css/dashboard.css` (global, dipertahankan) |
| `src/index.css` | 104 | `resources/css/base.css` |
| `src/pages/MonitoringPage.jsx` | 614 | `Pages/Monitoring/Index.jsx` |
| `src/pages/HdPage.jsx` | 785 | `Pages/Hd/Index.jsx` (PSB/LOGIC/DAMAN/DAMAN) |
| `src/pages/UploadPage.jsx` | 719 | `Pages/Unggah/Index.jsx` |
| `src/pages/UsersPage.jsx` | 213 | `Pages/Pengguna/Index.jsx` |
| `src/pages/TelegramPage.jsx` | 138 | `Pages/Telegram/Index.jsx` |
| `src/pages/TeknisiPage.jsx` (menu tim) | 909 | `Pages/Teknisi/Index.jsx` |
| `src/pages/LoginPage.jsx` | 284 | Halaman login Breeze yang di-re-skin |
| `src/components/*` (dialog, tabel, ikon, UI) | ±2.500 | `resources/js/Components/*` |
| `src/store/*Provider.jsx` | ±1.200 | diganti props Inertia + `useForm` |
| `src/api/dashboard.js` | 292 | `app/Services/RingkasanDashboard.php` |
| `src/utils/*` (tanggal, foto, GPS, spreadsheet) | ±800 | tetap di klien, sebagian pindah ke server |

### Aplikasi Teknisi (5 tab, shell ponsel terang)

| Bagian lama | Baris | Tujuan |
| --- | --- | --- |
| `src/teknisi/main.jsx` + `App.jsx` | 17 + 295 | `Layouts/LapanganLayout.jsx` |
| `src/teknisi/teknisi.css` | 2.548 | `resources/css/lapangan.css` |
| `src/teknisi/pages/Performance.jsx` | 212 | `Pages/Lapangan/Performance.jsx` |
| `src/teknisi/pages/Order.jsx` | 336 | `Pages/Lapangan/Order.jsx` |
| `src/teknisi/pages/Hd.jsx` + `components/HdForm.jsx` | 133 + 404 | `Pages/Lapangan/Hd.jsx` |
| `src/teknisi/pages/About.jsx`, `Profil.jsx` | 143 + 151 | `Pages/Lapangan/About.jsx`, `Profil.jsx` |
| `src/teknisi/components/bits.jsx` | 148 | `Components/Lapangan/bits.jsx` |
| `src/teknisi/sesi.js` | 40 | dihapus, diganti session Laravel |

Catatan penting: **"Teknisi" muncul dua kali** dengan bentuk berbeda — menu
Teknisi di dashboard (tabel tim, untuk admin/operator) dan aplikasi Teknisi
ponsel (untuk akun peran teknisi). Keduanya dipertahankan; jangan digabung.

## 3. Keputusan arsitektur

### Satu root Inertia, dua layout

Rekomendasi: **satu entry** (`resources/js/app.jsx`) dengan dua layout:

- `DashboardLayout` — membungkus `.app-shell`, ambient blur, sidebar gelap.
- `LapanganLayout` — membungkus `.tkn-halaman`, bingkai ponsel, bottom nav.

Alasan: satu sesi Laravel, satu bundle bersama, tidak ada duplikasi provider, dan
navigasi antarperan cukup redirect. Alternatif dua entry Vite (seperti
`index.html` + `teknisi.html` sekarang) ditolak karena menggandakan
`createInertiaApp`, middleware, dan halaman login.

Konsekuensi yang harus ditangani: kedua CSS memakai aturan `html/body` yang
berbeda (dashboard gelap, lapangan `#eaeef5`). Solusi tanpa mengubah tampilan:
tambahkan atribut pada `<html>` per layout (`data-app="dashboard"` /
`data-app="lapangan"`), lalu ubah **hanya empat aturan global** di
`lapangan.css` agar memakai `html[data-app="lapangan"] body`. Aturan `.tkn-*`
lainnya tidak disentuh.

### Rute

| Rute | Nama | Controller | Akses |
| --- | --- | --- | --- |
| `/login`, `/register` | `login` | Breeze (di-re-skin) | tamu |
| `/` | `dashboard` | `DashboardController@index` | admin, operator, viewer |
| `/monitoring` | `monitoring.index` | `MonitoringController@index` | admin, operator, viewer |
| `/monitoring/impor` | `monitoring.impor` | `MonitoringController@impor` | admin, operator |
| `/teknisi` | `teknisi.index` | `TechnicianController@index` | admin, operator |
| `/teknisi/{technician}` | `teknisi.show` | `TechnicianController@show` | admin, operator |
| `/hd/{jenis}` | `hd.index` | `HdTicketController@index` | admin, operator |
| `/pengguna` | `pengguna.index` | `UserController@index` | admin |
| `/unggah` | `unggah.index` | `UploadController@index` | admin, operator |
| `/telegram` | `telegram.index` | `TelegramController@index` | admin |
| `/lapangan` | `lapangan.performance` | `LapanganController@performance` | teknisi |
| `/lapangan/order` | `lapangan.order` | `LapanganController@order` | teknisi |
| `/lapangan/hd` | `lapangan.hd` | `LapanganController@hd` | teknisi |
| `/lapangan/profil` | `lapangan.profil` | `LapanganController@profil` | teknisi |

Aksi tulis:

| Aksi | Rute | Request yang sudah ada |
| --- | --- | --- |
| Terima/berangkat/mulai/selesai order | `POST /order/{order}/tahap` | `AdvanceOrderRequest` |
| Batalkan order | `POST /order/{order}/batal` | request baru (alasan wajib) |
| Simpan/kirim tiket HD | `POST /hd-tiket` | `StoreHdTicketRequest` |
| Unggah bukti + GPS | `POST /hd-tiket/{hd_ticket}/bukti` | `UploadHdEvidenceRequest` |
| Ambil/selesaikan/batalkan tiket | `POST /hd-tiket/{hd_ticket}/status` | request baru |
| Kelola teknisi | `POST /teknisi` | `StoreTechnicianRequest` |
| Impor order | `POST /monitoring/impor` | `StoreOrderRequest` per baris |

Tab aplikasi Teknisi sebaiknya menjadi URL nyata (`/lapangan/order`) agar tombol
Back ponsel bekerja. Untuk menjaga animasi/scroll seperti sekarang, transisi tab
memakai `router.visit(..., { preserveScroll: true, preserveState: true })`.

## 4. Pemetaan data (localStorage → Laravel)

### Order

| Lama | Baru |
| --- | --- |
| `orders[].id` = WONUM | `orders.wonum` |
| `done` 0–5 | `orders.tahap` (`terkirim`…`selesai`); log → `order_steps` |
| `log[].at` | `order_steps.terjadi_at` |
| `batal` + alasan | `tahap = dibatalkan`, `batal_alasan` |
| `teknisi` (nama) | `technician_id` |
| `pelanggan`, `paket`, `odp`, `sto`, `scOrder` | kolom senama |
| `order.hd` (jenis HD diminta) | `orders.hd` — salinan ringkas jenis HD terakhir, diisi saat tiket dibuat dan dikosongkan saat tiket terakhir dihapus; rincian tetap di `hd_tickets` |
| monitoring `fotoLaporan` (tautan) | `orders.foto_laporan_url` — hanya http/https; sel kosong atau "-" menjadi null |

### Tiket HD

| Lama | Baru |
| --- | --- |
| `nomor`, `hd`, `scOrder`, `data` | kolom + JSON `data` |
| `pemilik` | `technician_id` |
| `dibuat` | `created_at` |
| `pickup {oleh, at}` | `diambil_at`, `diambil_oleh_user_id` |
| `selesai {oleh, at}` | `selesai_at`, `selesai_oleh_user_id` |
| `batal {oleh, at, alasan}` | `batal_at`, `batal_alasan`, `status` |
| `sinkron` + `statusManual` | `order_id` + `status_manual` |
| `bukti[jenis] = {foto, lokasi, waktu}` | baris `hd_ticket_evidences` |
| foto base64 | berkas di disk + `foto_path` |

### Performa

`closed`, `sla`, `punctuality`, `tti`, `score`, `target` → `performance_targets`
dan `performance_snapshots`. Rumus skor (40/35/15/10) dipindah ke
`app/Services/PerformaService.php`; dashboard dan aplikasi Teknisi membaca
snapshot yang sama supaya angkanya tidak berbeda.

### Pengguna & sesi

`users[].peran` (`Admin`, `Operator`, `Viewer`, `Teknisi`) → `users.peran`
huruf kecil. Sesi ganda di `localStorage` (dashboard `fieldstats.pengguna.v1`,
ponsel `fieldstats.teknisi-sesi.v1`) diganti session Laravel; login teknisi
diarahkan ke `/lapangan`, peran lain ke `/`. Akun demo dihapus; admin awal
dibuat lewat seeder.

## 5. Strategi CSS & aset

1. Salin `App.css`, `index.css`, `teknisi.css` ke `resources/css/` **tanpa
   mengubah aturan**, lalu impor berurutan: Tailwind (untuk halaman Breeze),
   `base.css`, `dashboard.css`, `lapangan.css` — atau impor per layout.

   Catatan: menjadikan `dashboard.css` dan `lapangan.css` impor statis di root
   membuat keduanya selalu termuat; itu dapat diterima (≈350 KB sebelum gzip)
   dan paling kecil risikonya. Optimasi pemisahan CSS per halaman ditunda.
2. Samakan font: `Plus Jakarta Sans` (400–800) dan `Instrument Serif` (untuk
   dashboard) dipasang di Blade `<head>` lewat partial, bukan di HTML terpisah.
3. Aset gambar: `src/assets/hero.png` dan `login-daun-navy.jpg` disalin ke
   `resources/js/assets/` dan diimpor seperti sebelumnya; periksa `url()` di CSS
   bila ada path absolut.
4. Meta per halaman: `<meta name="theme-color">` dashboard (gelap/terang) dan
   lapangan (`#eaeef7`) lewat komponen `<Head>` Inertia.
5. Jangan membungkus `.tkn-sheet`/dialog dengan transform atau `filter` baru —
   komentar di kode lama sudah mencatat bahwa `backdrop-filter` panel menjadi
   containing block dan dialog sengaja dirender lewat portal.
6. Tailwind Preflight dapat mengubah tombol/heading. Periksa lima komponen
   dasar (tombol, input, tabel, heading, list) setelah Tailwind dimuat; bila ada
   geseran, batasi Preflight dengan `corePlugins: { preflight: false }` pada
   halaman lama, bukan menambal per komponen.

## 6. Fase kerja

### Fase 0 — Baseline & kerangka (1–2 hari)

- Jalankan aplikasi lama, ambil tangkapan layar seluruh halaman:
  dashboard 9 menu × (1440, 1024, 390 px), aplikasi Teknisi 5 tab × (390×844,
  360×740), termasuk keadaan kosong, dialog, dan galat.
- Simpan di `docs/baseline/` beserta versi build yang dipakai.
- Salin CSS, komponen, ikon, dan halaman ke `resources/js` (belum diubah).
- Buat `DashboardLayout` dan `LapanganLayout` dengan props statis.
- **Selesai bila:** kedua shell tampil identik pada tangkapan layar pembanding.

### Fase 1 — Autentikasi & peran (2–3 hari)

- Re-skin halaman login Breeze memakai markup `LoginPage` lama (kaca, titik
  cahaya, toggle tema); email/password asli, hapus daftar akun demo.
- Middleware peran + redirect (`teknisi` → `/lapangan`).
- Policy: teknisi hanya order/tiket miliknya; viewer hanya baca; operator
  mengelola data; admin semua.
- **Selesai bila:** login, logout, redirect peran, dan 403 halaman terlarang
  berjalan; tampilan login identik.

### Fase 2 — Halaman baca (3–4 hari)

- Dashboard, Monitoring (filter, pencarian, pagination server), daftar Teknisi,
  daftar Pengguna, daftar tiket HD, Performance lapangan.
- Props Inertia dibentuk controller; hapus provider yang hanya membaca demo.
- **Selesai bila:** semua halaman menampilkan data MariaDB tanpa `localStorage`,
  angka dashboard sama dengan hitungan manual.

### Fase 3 — Alur order (2–3 hari)

- Terima, berangkat, mulai, selesai lewat `AdvanceOrderRequest`; batalkan dengan
  alasan; penugasan teknisi.
- Sinkronisasi tiket: order selesai menutup tiket terkait (ganti
  `sinkronkanTiket` di provider dengan aturan server).
- **Selesai bila:** urutan tahap tidak bisa dilompati di UI maupun server, dan
  riwayat tampil dari `order_steps`.

### Fase 4 — Tiket HD + bukti (3–4 hari)

- Form per HD memakai `HdSkema` dari server sebagai props (field, wajib, urutan
  bukti), sehingga JS dan validasi PHP tidak bisa berbeda.
- Unggah bukti: kompresi `foto.js` tetap di klien, kirim multipart; simpan di
  disk privat `bukti/{tiket}/`, tampilkan lewat route ber-otorisasi.
- Tombol Kirim mati selama bukti kurang; tampilkan daftar bukti yang belum
  lengkap dari server.
- **Selesai bila:** tiket tanpa bukti lengkap ditolak server (bukan hanya UI),
  foto + GPS tampil di lembar detail, dan jarak ODP–rumah tetap dihitung.

### Fase 5 — Unggah data & pengelolaan (3–4 hari)

- Impor spreadsheet: parsing tetap di klien (`bacaSpreadsheet.js`), kirim baris
  terparse per batch; server memvalidasi tiap baris dan mengembalikan galat per
  nomor baris.
- CRUD teknisi + akun, pengaturan Telegram.
- **Selesai bila:** unggahan 1.000 baris selesai tanpa timeout, baris ganda
  ditolak dengan pesan jelas.

### Fase 6 — Pembersihan & rilis (1–2 hari)

- Hapus provider `localStorage`, data demo, `resetData`, tombol "Reset antrean".
- Hapus entry Vite lama; `storage:link`; konfigurasi queue untuk notifikasi.
- Uji regresi visual akhir terhadap baseline Fase 0.
- **Selesai bila:** tidak ada kunci `fieldstats.*` yang dibaca, dan checklist
  paritas di bawah lulus.

Total perkiraan: **15–22 hari kerja** untuk satu orang yang menguasai React dan
Laravel. Fase 2 dan 4 paling berisiko; jangan digabung.

## 7. Checklist paritas tampilan

- [ ] Latar ambient, blur, dan bayangan dashboard sama pada 1440/1024/390 px.
- [ ] Sidebar, menu aktif, badge jumlah, dan menu pengguna identik.
- [ ] Tabel monitoring: lebar kolom, sticky header, pager, dan state kosong.
- [ ] Semua dialog (WO, tiket, teknisi, akun, konfirmasi) muncul di tengah,
      dapat ditutup Esc/klik latar, dan fokus terkunci.
- [ ] Aplikasi Teknisi: bingkai ponsel, tinggi `100dvh`, safe-area bawah,
      strip tanggal, kartu kaca, bottom nav, badge notifikasi.
- [ ] Lembar bawah (Sheet) tetap menempel di bawah dan tidak terpotong.
- [ ] Font, ketebalan, dan ukuran tidak bergeser (Plus Jakarta Sans termuat).
- [ ] Tema gelap/terang halaman login berjalan seperti sebelumnya.
- [ ] Tidak ada scroll horizontal baru di 360 px.

## 8. Risiko & mitigasi

| Risiko | Mitigasi |
| --- | --- |
| CSS global bertabrakan (dashboard & lapangan) | Atribut `data-app` pada `<html>`, ubah hanya aturan body; pertahankan awalan `.tkn-` |
| Tailwind Preflight menggeser gaya lama | Matikan preflight untuk halaman lama bila perlu; uji lima komponen dasar |
| Dua UI "Teknisi" tertukar | Pisahkan rute dan layout; dokumentasikan siapa penggunanya |
| Field JSON HD berbeda antara JS dan PHP | Kirim `HdSkema` sebagai props; hapus salinan aturan di klien |
| Foto besar / kuota | Kompresi klien + disk privat + batas 8 MB di server; hapus base64 |
| Impor lambat/timeout | Batch + transaksi per batch + indeks `wonum` unik |
| Data lama hilang saat migrasi | Skrip impor sekali jalan dari `localStorage`/JSON contoh ke tabel, dijalankan sebelum rilis |
| Peran lama kapital vs baru huruf kecil | Normalisasi saat impor; tes login tiap peran |
| `backdrop-filter` rusak karena wrapper baru | Jangan menambah `transform`/`filter` pada leluhur; portal tetap dipakai |

## 9. Indeks database yang perlu ditambah sebelum Fase 2

Skema sudah punya indeks `wonum`, `tahap`, `sc_order`, `nomor`, status tiket, dan
`jenis` bukti. Untuk halaman dan dashboard, tambahkan:

- `orders (technician_id, tahap)` — daftar tugas teknisi.
- `orders (selesai_at)` — tren dan capaian periode.
- `orders (sto_id, tanggal)` — filter monitoring.
- `hd_tickets (technician_id, status)` — antrean tiket lapangan.

## 10. Langkah pertama yang disarankan

1. Ambil baseline tangkapan layar (Fase 0) sebelum satu file pun diubah.
2. Salin CSS + komponen ke `resources/js`, buat kedua layout dengan data statis,
   lalu buktikan paritas visual.
3. Baru setelah shell identik, sambungkan halaman baca pertama (Monitoring).
