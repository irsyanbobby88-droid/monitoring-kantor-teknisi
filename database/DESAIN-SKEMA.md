# Desain Skema Database

Skema ini mengikuti data yang sudah dipakai aplikasi monitoring dan teknisi:
order dari Data monitoring, tiket permintaan ke HD dengan bukti foto + titik
GPS, serta performa bulanan per teknisi.

## Diagram relasi

```
users 1 ──── 1 technicians ────< orders >──── 1 stos
                    │               │
                    │               └────< order_steps >──── users
                    │
                    └────< hd_tickets >──── 1 orders (nullable)
                              │
                              └────< hd_ticket_evidences >──── users

technicians >──── technician_sto ────< stos

performance_targets 1 ────< performance_snapshots >──── 1 technicians
```

Legenda: `1 ────` satu-ke-satu, `<────` satu-ke-banyak.

## Tabel

### users (diperluas)

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| peran | string(20), default `viewer` | `admin`, `operator`, `viewer`, `teknisi` |
| aktif | boolean, default true | akun nonaktif tidak boleh masuk |
| login_terakhir_at | timestamp nullable | untuk kolom "terakhir aktif" |

Kolom bawaan Laravel (`name`, `email`, `password`) tetap dipakai.

### stos

Acuan sektor kerja: `kode` unik (KTM, PKL, TEG, ...) dan `nama`.

### technicians

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| user_id | FK users, unik, nullable | akun login teknisi |
| kode | string(30) unik | kode internal, mis. `CREW-04` |
| nama | string(120) | |
| wilayah | string(120) nullable | teks tampilan, mis. "Kebumen · KTM/BTG" |
| telepon | string(30) nullable | |
| status | string(20) | `bertugas`, `standby`, `offline` |
| rating | decimal(2,1) nullable | 0–5 |
| catatan | text nullable | |

`user_id` unik: satu akun hanya boleh menjadi satu teknisi. Bila akun dihapus,
profil teknisi tetap ada (`nullOnDelete`).

### technician_sto (pivot)

`technician_id`, `sto_id`, `utama` (boolean). Unik per pasangan. Teknisi dengan
lebih dari empat STO dianggap cadangan dan tidak punya sektor utama.

### orders

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| wonum | string(40) unik | kunci order dari BIMA |
| sto_id | FK stos nullable | |
| technician_id | FK technicians nullable | pemegang order |
| customer_name | string(150) | wajib saat input |
| package_name | string(80) nullable | |
| sc_order | string(60) nullable, index | penghubung ke tiket HD |
| service_num, tsel | string nullable | |
| odp | string(100) nullable, index | |
| lat_odp, lng_odp | decimal(10,7) nullable | |
| sumber | string(30), default `Data monitoring` | asal data |
| tahap | string(20), default `terkirim`, index | posisi pengerjaan |
| hd | string(20) nullable, index | jenis HD terakhir yang diajukan (`PSB`, `ASSURANCE`, `LOGIC`, `DAMAN`). Salinan ringkas untuk tabel monitoring; isi & status sebenarnya ada di `hd_tickets` |
| foto_laporan_url | string(2048) nullable | tautan kolom "Foto & Laporan" dari Data monitoring (http/https) |
| status_bima, status_date, tanggal, engineer_memo, durasi_tti | | kolom asli monitoring |
| batal_alasan | string(255) nullable | |
| diterima_at, selesai_at | timestamp nullable | dipakai menghitung TTI/punctuality |

`tahap`: `terkirim` → `diterima` → `berangkat` → `pengerjaan` → `selesai`, atau
`dibatalkan` di luar urutan.

### order_steps

Riwayat perpindahan tahap: `order_id`, `step`, `oleh_user_id`, `catatan`,
`terjadi_at`. Unik `(order_id, step)` mencegah tahap tercatat dua kali.

### hd_tickets

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| nomor | string(40) unik | `TKT-DAMAN-20261211-001` |
| hd | string(20), index | `PSB`, `ASSURANCE`, `LOGIC`, `DAMAN` |
| sc_order | string(60), index | wajib, kunci pencocokan ke order |
| order_id | FK orders nullable | diisi setelah SC ORDER cocok |
| technician_id | FK technicians nullable | pemilik/penanggung jawab |
| status | string(20), default `draft`, index | `draft` → `terkirim` → `diproses` → `selesai`, atau `dibatalkan` |
| data | JSON | isian formulir sesuai jenis HD |
| status_manual | boolean | true bila admin melepas status dari sinkronisasi order |
| dikirim_at, diambil_at, selesai_at, batal_at | timestamp nullable | jejak waktu |
| diambil_oleh_user_id, selesai_oleh_user_id | FK users nullable | pelaku aksi HD |
| batal_alasan | string(255) nullable | wajib saat dibatalkan |

`data` menyimpan field yang berbeda per HD (PSB punya 24 field, DAMAN hanya 6).
Field yang boleh masuk dibatasi `App\Support\HdSkema`, sehingga isian asing tidak
terbawa ke JSON.

### hd_ticket_evidences

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| hd_ticket_id | FK hd_tickets, cascade | |
| jenis | string(40) | id bukti, mis. `odp-terbuka`, `lokasi-ont` |
| foto_path | string(255) nullable | path di storage, bukan data URL |
| nama_file, mime, ukuran | | metadata berkas |
| lat, lng | decimal(10,7) nullable | titik GPS |
| akurasi | decimal(8,2) nullable | meter |
| sumber_gps | string(20) nullable | `exif`, `device`, `manual` |
| diambil_at | timestamp nullable | waktu foto/titik diambil |
| oleh_user_id | FK users nullable | pengunggah |

Unik `(hd_ticket_id, jenis)`: satu langkah bukti hanya punya satu baris, dan
mengunggah ulang memperbarui baris yang sama.

### performance_targets

Satu baris per bulan: `periode` (`YYYY-MM`, unik), `target_wo`,
`target_tti_menit`, `target_sla_persen`, `target_tepat_waktu_persen`.

### performance_snapshots

Angka dasar dan hasil hitung per teknisi per periode: `performance_target_id`,
`technician_id`, `closed_wo`, `sla_persen`, `tepat_waktu_persen`,
`rata_tti_menit`, `skor`, `peringkat`, `dihitung_at`. Unik per
`(performance_target_id, technician_id)`.

Skor 0–100 mengikuti bobot dashboard: capaian WO 40%, SLA 35%, tepat waktu 15%,
kecepatan TTI 10%. Predikat: ≥90 Sangat baik, ≥80 Baik, ≥70 Cukup, sisanya
Perlu pendampingan.

## Aturan integritas lintas tabel

1. Order hanya boleh diterima bila sudah punya teknisi.
2. Order tidak boleh melompati tahap; hanya tahap berikutnya yang diterima.
3. Order selesai/dibatalkan tidak bisa dimajukan lagi.
4. Teknisi berstatus `offline` tidak boleh ditugaskan order baru.
5. Tiket HD baru boleh berstatus `terkirim` bila semua isian wajib terisi dan
   seluruh bukti pada `HdSkema::bukti($hd)` sudah lengkap.
6. Bukti foto wajib punya berkas gambar; bukti lokasi wajib punya `lat` dan `lng`.
7. Bukti diunggah berurutan; langkah sebelumnya harus lengkap lebih dulu.
8. Jenis bukti harus dikenal untuk HD tiket tersebut.
9. `order_id` pada tiket harus memakai SC ORDER yang sama dengan `data.scOrder`.
10. `user_id` teknisi dan `kode` teknisi unik; `wonum` dan `nomor` tiket unik.

## Aturan validasi (Form Request)

| Request | Dipakai untuk | Aturan penting |
| --- | --- | --- |
| `StoreTechnicianRequest` | tambah/ubah teknisi | nama 3–120, kode unik, telepon regex, status ∈ 3 nilai, minimal 1 `sto_ids`, `utama_sto_id` harus termasuk pilihan, `user_id` unik |
| `StoreOrderRequest` | input/unggah order | `wonum` unik wajib, `customer_name` wajib, lat/long dalam rentang bumi, tanggal valid, teknisi harus tidak offline |
| `AdvanceOrderRequest` | majukan tahap order | `step` hanya tahap berikutnya, order belum tuntas, teknisi wajib ada saat diterima |
| `StoreHdTicketRequest` | simpan/kirim tiket HD | `hd` ∈ 4 jenis, `sc_order` wajib, isian wajib per HD, `kirim=true` menolak bila bukti kurang, `order_id` harus cocok SC ORDER |
| `UploadHdEvidenceRequest` | unggah satu bukti | jenis harus milik HD tiket dan belum ada, foto gambar ≤8 MB, koordinat berpasangan dan dalam rentang, urutan langkah dijaga |

Pesan validasi ditulis dalam bahasa Indonesia agar bisa langsung ditampilkan di
formulir.

## Catatan desain

- **JSON untuk isian HD**, bukan tabel per jenis HD. Empat formulir berbeda
  bentuknya dan terus berubah; kolom yang dipakai mencari (`sc_order`, `hd`,
  `status`) tetap kolom biasa dan berindeks.
- **Riwayat tahap terpisah** dari posisi terakhir supaya audit tidak hilang saat
  `orders.tahap` diperbarui.
- **Bukti menyimpan path berkas**, bukan data URL seperti versi localStorage;
  berkasnya sendiri disimpan di disk publik/privat oleh controller.
- **Tidak ada kolom hitungan** seperti "tugas aktif" atau "selesai" di teknisi;
  nilainya dihitung dari order dan snapshot agar tidak pernah basi.
- **Peringkat dan skor disimpan** pada snapshot karena dipakai banyak halaman;
  angka dasarnya ikut disimpan agar bisa dihitung ulang.
- **Tanpa soft delete** pada order/tiket agar `unique` (WONUM, nomor tiket)
  tetap sederhana. Bila nanti perlu arsip, tambahkan kolom `arsip_at` dan
  sesuaikan indeks uniknya.

## Menjalankan

```bash
php artisan migrate
php artisan db:seed --class=StoSeeder
```
