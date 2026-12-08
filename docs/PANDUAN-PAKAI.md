# Visitor Management Digital HSSE — Panduan Pakai

Prototipe pencatatan visitor untuk Pos Security / HSSE. Web biasa (PHP + MySQL), tamu
**tanpa instal aplikasi**. Sudah mencakup seluruh bab 1–13 pada tingkat prototipe.

> Panduan untuk **pemakai** (tamu, security, safety, admin — urutan klik per halaman):
> lihat **`CARA-PAKAI-WEBSITE.md`**. File ini untuk pengelola/pemasangan sistem.

| Halaman | File | Dipakai oleh | Login |
|---|---|---|---|
| Dashboard Security | `index.html` | Security, Safety, Admin | ya |
| Form Check-in Visitor | `checkin.html` | Tamu (di HP sendiri) | tidak (publik) |
| Materi Safety Induction | `materi.html` | Tamu / umum | tidak (publik) |
| Panel Admin HSSE | `admin.html` | Admin HSSE | ya (admin) |
| Laporan Kunjungan | `laporan.html` | Admin HSSE | ya (admin) |
| Masuk | `masuk.html` | petugas | — |

**Akun demo** (dari `db/schema.sql`, kata sandi boleh diganti di tab *Pengguna*):

| Username | Kata sandi | Peran | Bisa apa |
|---|---|---|---|
| `security` | `security123` | security | dashboard, check-out, ganti nomor, induction, muster |
| `safety` | `safety123` | safety | dashboard, tindak lanjut induction, muster |
| `admin` | `admin123` | admin | semua + panel admin, laporan, audit, lihat NIK penuh |

Tamu hanya perlu link `checkin.html` (boleh dicetak jadi QR di pos). Buka `http://domainmu/`
tanpa nama file juga langsung ke `checkin.html` — diatur `DirectoryIndex` di `.htaccess`.

**Struktur folder.** Yang di-upload ke hosting: halaman + `api.php` + `assets/` + `config.php`.
`config.php` dibuat/diedit **manual** di hosting (tidak ikut ZIP), supaya kredensial asli tidak tertimpa.

```
.htaccess          halaman selalu segar + "/" dibuka ke checkin.html
index.html  checkin.html  masuk.html  materi.html  admin.html  laporan.html   ← halaman
api.php                                                                      ← server
config.php         kredensial DB + sesi (dibuat manual di hosting, TIDAK di ZIP)
assets/            app.js, style.css
tanda_tangan/      hasil tanda tangan tamu (PNG) — buat foldernya di hosting
db/                schema.sql          (import sekali, lalu boleh dihapus dari hosting)
docs/              PANDUAN-PAKAI.md (pengelola), CARA-PAKAI-WEBSITE.md (pemakai),
                   PDF panduan/prototipe, TemplateDesignWeb (referensi desain)
visitor-hsse-infinityfree.zip   paket update 10 entri:
                   .htaccess, 6 halaman .html, api.php, assets/app.js, assets/style.css
                   (tanpa config.php / db/schema.sql / docs / tanda_tangan)
```

**Top bar sama di semua halaman.** Urutannya tetap: Dashboard · Check-in Visitor · Materi Induction ·
Panel Admin · Laporan · Masuk/Keluar. Tautan **Dashboard** dan **Laporan/Panel Admin** hanya muncul
setelah masuk (Panel Admin & Laporan khusus peran admin). Saat belum masuk, yang tampil hanya
Check-in, Materi, dan **Masuk**; setelah masuk, **Masuk** berganti **Keluar**.

Di layar HP (≤640px) tautan-tautan itu disembunyikan di balik tombol **☰** di kanan atas;
ketuk ☰ untuk membuka daftar tautan, ketuk lagi (berubah **✕**) untuk menutup. Di laptop/PC
nav tetap tampil memanjang seperti biasa.

---

## 1. Alur pakai harian

**Pagi** — admin buka **Panel Admin → Pengaturan**, pastikan **jam tutup harian** benar.
Kode harian gerbang hanya tampil di dashboard security; form check-in tidak memintanya.

**Saat tamu datang**
1. Tamu buka **Check-in Visitor** (scan QR di pos / dikirim link).
2. Isi **NIK 16 digit**. Tamu berulang: data terisi otomatis; bila induction masih berlaku,
   tanda tangan & persetujuan tidak diulang.
3. Pilih **keperluan** (Visitor / Kerja Praktik / Pekerjaan Kontraktor / Lainnya), isi
   **tanggal kunjungan** (default hari ini), lalu **alamat**. Bila pilih **Lainnya**,
   kolom **keterangan** muncul dan wajib diisi.
4. Tanda tangan di kanvas, centang 2 pernyataan (aturan HSSE + penggunaan data pribadi).
5. Tekan **Selesai & Ambil Nomor ID Card** → muncul nomor card.

**Di pos security**
6. Berikan ID card sesuai nomor, **simpan KTP di slot bernomor sama**.
7. Dashboard ter-refresh tiap 10 detik — pantau siapa masih di dalam & berapa lama.

**Saat tamu pulang**
8. Tabel → **Check-out** (satu klik). Status langsung jadi **Checked Out**; card kembali
   tersedia dan KTP dikembalikan.

   Tamu juga bisa **check-out sendiri** dari HP-nya: buka lagi **Check-in Visitor** → panel
   **Kunjungan Aktif Anda** → **Check-out**. Statusnya sama persis dengan yang dilihat security
   (sinkron lewat database). Panel itu juga punya tombol **Selesaikan Safety Induction**.

**Menjelang/menutup hari**
9. Visitor yang **belum keluar setelah jam tutup** muncul di panel **Perlu Ditindaklanjuti**
   dan dapat notifikasi simulasi ke security.

---

## 2. Membaca Dashboard

- **Angka besar** = jumlah visitor sedang **di dalam area** (dipakai untuk daftar muster).
- **2 kartu ringkasan**: *belum induction/perlu dicek*, *sudah keluar hari ini*.
- **Panel Perlu Ditindaklanjuti** muncul otomatis bila ada visitor: induction *Perlu dicek*,
  melebihi batas waktu, atau belum keluar setelah jam tutup. Tombol aksi sesuai peran.
- **Tabel Visitor Di Dalam Area** — nama, jam masuk, durasi, status induction, card, aksi.
  - Durasi oranye + "Melebihi waktu" = lewat batas (Visitor 4 jam, kontraktor/KP 8 jam).
  - Chip filter per keperluan, kotak cari nama/instansi/nomor card.
- **Status ID Card** — grid 01–60: kuning = dipakai, merah = hilang.
- **Percobaan Check-in Ditolak** — muncul bila ada NIK blacklist mencoba masuk (detail disamarkan).
- **Baru Keluar** — riwayat check-out terbaru.
- **Kode harian gerbang** ditampilkan di samping judul tabel (untuk dicocokkan dengan poster).

**Mode darurat / daftar muster** (tombol di atas tabel) — daftar semua visitor **di dalam** untuk
dicocokkan di titik kumpul, bisa **Cetak / Simpan PDF**.

---

## 3. Status Induction

| Status | Arti |
|---|---|
| Belum | tamu baru, belum ada konfirmasi induction |
| Selesai | petugas safety dikenali |
| Perlu dicek | nama petugas tidak dikenali → tim safety menindaklanjuti |
| Berlaku s.d. <tgl> | masih berlaku (mis. Kerja Praktik), tidak diulang |

- Tombol **Induction** (baris berstatus *Belum*): isi nama petugas, pencocokan longgar
  (`Bu Rina` → cocok `Rina Wati`).
- **Kerja Praktik**: berlaku sampai tanggal selesai KP yang belum lewat.
- Tombol **Tindak lanjut** (peran safety) menutup status *Perlu dicek* → *Selesai* + catatan.
- Tamu dapat menyelesaikan induction sendiri dari panel **Kunjungan Aktif Anda** di halaman
  Check-in (satu klik, tanpa nama petugas) → tercatat petugas **Mandiri (tamu)**, status
  *Selesai* langsung tampil di dashboard. Hanya berlaku untuk status *Belum*.

---

## 4. Visitor berulang

Ketik NIK yang pernah tercatat → catatan **"Visitor dikenali (kunjungan ke-N)"**, data terisi otomatis.
NIK blacklist → pesan netral *"Check-in tidak dapat diproses. Silakan hubungi petugas security."*
(tamu tidak diberi tahu alasan; security melihat detail di dashboard + audit log).

Contoh NIK demo: `3271012301990006` (Aldi Nugraha, Kerja Praktik, induction *Berlaku s.d.*).

---

## 5. Blacklist (Bab 9)

- **Blacklist** (Bab 9): NIK blacklist tidak dapat menyelesaikan check-in. Percobaan ditolak tetap
  dicatat sebagai kunjungan berstatus **ditolak** di tabel `visits` (plus audit log
  `checkin_ditolak`), muncul di dashboard dengan NIK disamarkan.

## 6. Ganti nomor ID card / kartu hilang

Tabel → **Ganti nomor**: sistem ambil nomor berikutnya yang tersedia; nomor lama dicatat
*perlu dicek di rak*. Centang **"Kartu ... hilang"** bila memang hilang → ditandai hilang
(banner kuning). Pulihkan nomor lewat admin → tab **Nomor ID Card**.

## 7. Kartu habis

Bila tidak ada nomor tersedia, check-in ditolak dengan **"Kartu habis"**. Pulihkan nomor
yang benar-benar kembali/hilang lewat tab **Nomor ID Card** (klik nomor untuk ubah status).

---

## 8. Panel Admin HSSE (admin)

Tab: **Keperluan · Petugas Safety · Materi Induction · Blacklist ·
Nomor ID Card · Pengguna · Pengaturan · Audit Log**.

Tab **Area & Kapasitas** dan **Host** sudah dihapus (field Area & Host juga tidak ada di
form check-in). Tabel `areas` dan `hosts` tetap ada di database, tetapi tidak dikelola dari panel.

- Baris lama **diubah lalu Simpan**; baris **Tambah** di baris paling bawah tabel.
- Kosongkan sebuah kolom = nilai tidak diubah (dibiarkan apa adanya).
- **Keperluan**: `masa_induction_bulan` = masa berlaku induction (mis. kontraktor 6 bulan;
  kosong = per kunjungan). **Kerja Praktik** memakai tanggal selesai KP.
- **Materi Induction**: `keperluan_target` / `area_target` membatasi materi ke keperluan/area
  tertentu (kosong = semua).
- **Pengguna**: kolom `email` opsional. Kata sandi baru di-hash; kolom sandi sengaja dikosongkan
  (hash tidak pernah dikirim ke browser).
- **Materi Induction** juga tampil di halaman publik `materi.html`.
- **Audit Log**: 200 aksi terakhir (masuk, check-in, checkout, induction, blacklist, admin, dsb.).

## 9. Laporan Kunjungan (admin)

- Pilih rentang **Dari–s.d.** → **Tampilkan**.
- Rekap: total, masih di dalam, melebihi batas, perlu dicek, check-in ditolak, rata-rata durasi.
- **Ekspor CSV** (buka di Excel) atau **Cetak / PDF**.
- Sumber angka "ditolak" = kunjungan berstatus `ditolak` di tabel `visits`. Ekspor ikut tercatat di audit log.

---

## 10. Bahasa & tema

Antarmuka hanya **Bahasa Indonesia** dengan tema **terang**. Pemilih ID/EN dan Terang/Gelap
sudah dihapus supaya top bar tetap rapi di layar HP. Kalau teks antarmuka perlu diubah, sunting
`KAMUS` di `assets/app.js` dan `data-i18n` di halaman `.html`.

---

## 11. Data contoh & reset

Saat `visitors` kosong, sistem otomatis mengisi **8 visitor contoh** (8 baris `visitors` + 8 `visits`
+ `inductions`). Nomor card 01–06 dipakai, kartu 15 disengaja hilang. NIK `3271012301990001` … `0008`.

**Reset ke kondisi demo bersih** (MySQL) — urutan penting karena ada foreign key:

```sql
DELETE FROM signatures;
DELETE FROM notifications;
DELETE FROM inductions;
DELETE FROM visits;
DELETE FROM visitors;
UPDATE id_cards SET status='tersedia', visit_aktif_id=NULL, terakhir_dipakai=NULL;
UPDATE id_cards SET status='hilang' WHERE nomor='15';
DELETE FROM audit_logs;
```

Buka Dashboard lagi → data contoh dibuat ulang otomatis. File tanda tangan lama di folder
`tanda_tangan/` boleh dihapus manual.

**Import ulang aman, tapi data lama hilang.** `db/schema.sql` diawali `DROP VIEW/TABLE IF EXISTS`,
jadi file yang sama boleh di-import berkali-kali — tidak akan kena error `#1050 table already exists`.
Semua tabel di database tujuan dihapus dulu, lalu dibuat baru + data contoh.
Kalau ingin **mempertahankan data lama**, jangan import ulang — jalankan blok migrasi berikut.

**Migrasi database lama (tanpa hapus data)** — jalankan sekali di phpMyAdmin → tab **SQL**:

```sql
-- 1) host tidak lagi wajib + kolom tanggal kunjungan baru
ALTER TABLE visits
  MODIFY host_id INT NULL,
  ADD COLUMN tanggal_kunjungan DATE NULL AFTER jam_masuk;

-- 2) pindahkan kunjungan lama dulu supaya baris keperluan 5 & 6 bisa dihapus
UPDATE visits SET keperluan_id = 1 WHERE keperluan_id IN (4, 5);
UPDATE visits SET keperluan_id = 4 WHERE keperluan_id = 6;
UPDATE induction_materials SET keperluan_target = 1 WHERE keperluan_target IN (4, 5);
UPDATE induction_materials SET keperluan_target = 4 WHERE keperluan_target = 6;
DELETE FROM keperluan WHERE id IN (5, 6);

-- 3) jadikan 4 pilihan final
UPDATE keperluan SET nama='Visitor',              batas_menit=240, field_tambahan=NULL,         masa_induction_bulan=NULL, urutan=1 WHERE id=1;
UPDATE keperluan SET nama='Kerja Praktik',        batas_menit=480, field_tambahan='kp',         masa_induction_bulan=NULL, urutan=2 WHERE id=2;
UPDATE keperluan SET nama='Pekerjaan Kontraktor', batas_menit=480, field_tambahan='pekerjaan',  masa_induction_bulan=6,    urutan=3 WHERE id=3;
UPDATE keperluan SET nama='Lainnya',              batas_menit=240, field_tambahan='keterangan', masa_induction_bulan=NULL, urutan=4 WHERE id=4;
```

Sesudah migrasi, buka Dashboard sekali supaya perubahan terbaca.

---

## 12. Pasang di InfinityFree (ringkas)

1. Client Area → **MySQL Databases** → catat host (`sqlXXX.infinityfree.com`), nama DB + user
   (`if0_xxxxx_...`), password.
2. phpMyAdmin → pilih DB → **Import** → upload `db/schema.sql` (sekali saja).
3. Siapkan **`config.php`** di `htdocs/` secara manual (file ini **tidak** ada di ZIP):
   salin dari folder proyek, lalu isi `$DB_HOST`, `$DB_NAMA`, `$DB_USER`, `$DB_PASS`.
   **Jangan menimpa** `config.php` yang sudah berisi kredensial benar.
4. Ekstrak `visitor-hsse-infinityfree.zip` ke `htdocs/` — isinya 10 file: `.htaccess`, 6 halaman
   `.html`, `api.php`, `assets/app.js`, `assets/style.css`. Buat folder `tanda_tangan/` bila belum ada.
   `.htaccess` disembunyikan di file manager — pakai FTP atau tombol *show hidden files*.
5. **Hapus** `db/schema.sql` dari hosting setelah import. Data contoh dibuat otomatis saat dibuka.

Lokal (Laragon): import `db/schema.sql`, arahkan web root ke folder ini, buka `masuk.html`.

---

## 13. Troubleshooting

| Gejala | Sebab / solusi |
|---|---|
| "Tidak dapat terhubung ke server" | server/PHP mati, atau salah alamat API |
| "Database belum siap. Import db/schema.sql..." | tabel belum ada → import `db/schema.sql` |
| "Terjadi masalah pada database" | kredensial `config.php` salah / DB belum dibuat |
| Terus balik ke halaman Masuk | sesi habis/ cookie diblokir → masuk lagi |
| "Akses ditolak. Silakan masuk sesuai peran." | peran tidak berhak (mis. safety buka `admin.html`) |
| Tanda tangan tidak tersimpan | folder `tanda_tangan/` tidak bisa ditulis (cek permission) |
| Kartu habis padahal rak kosong | kartu "hilang" belum dipulihkan admin |
| Jam masuk/keluar tidak sesuai | cek `date_default_timezone_set` di `config.php` (Asia/Jakarta) |

Diagnosa cepat: `api.php?aksi=saya` → JSON status login; `api.php?aksi=data` (perlu login) →
JSON `visitors`, `kartu`, `keperluan`, `hosts`, `areas`.
Self-check logika tampilan: buka `index.html?test=1` → lihat Console.

---

## 14. Batasan prototipe (sengaja belum dibuat)

- Login ringan: sesi PHP + `password_hash`. **Belum** RBAC penuh, MFA, HTTPS, atau proteksi brute-force.
- Halaman `.html` publik tersimpan apa adanya; **data** dilindungi di sisi server (`api.php`).
- Tanpa scan QR asli (kartu ditukar manual oleh security; kode gerbang tidak lagi dipakai).
- Notifikasi WhatsApp **simulasi** (baris di tabel `notifications`), belum kirim sungguhan.
- Tanda tangan disimpan sebagai **PNG + hash SHA-256** di `tanda_tangan/`, bukan tanda tangan
  tersertifikasi (e-Sign/e-Meterai). Folder tidak boleh diakses publik di produksi.
- **NIK disimpan apa adanya** (plaintext) untuk prototipe. Produksi wajib dienkripsi (UU PDP, Bab 10).
  NIK disamarkan di tampilan; NIK penuh hanya untuk admin dan tercatat di audit log.
- Dashboard refresh tiap 10 detik (polling), bukan realtime (hosting gratis tanpa WebSocket).
- Data mengikuti model Bab 8: `visitors` (master orang) + `visits` (per kunjungan) + `inductions`.
  Ketiganya digabung langsung (JOIN) oleh `api.php`; tidak memakai view `visits_v` supaya tetap
  bisa jalan di hosting yang menolak `CREATE VIEW` (InfinityFree memberi error `#1142`).
- Satu NIK boleh punya banyak `visits`; induction mengikuti `keperluan` (masa berlaku) atau
  tanggal selesai KP. Field **Area** dihapus, jadi tidak ada lagi induction khusus per area.
- **Check-out & induction mandiri tamu** tidak memakai login tamu: halaman Check-in menyimpan
  id kunjungan (12 karakter acak) di `localStorage` HP tamu dan mengirimnya ke `api.php`.
  Cukup untuk prototipe; produksi perlu token/QR bertanda tangan agar tidak bisa ditebak.
