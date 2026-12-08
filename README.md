# Visitor Management Digital HSSE

Prototipe pencatatan visitor untuk **Pos Security / HSSE**. Web biasa (PHP + MySQL), tamu
**tanpa instal aplikasi** — cukup buka link di HP sendiri, isi form, tanda tangan digital,
ambil nomor ID card. Petugas memantau lewat dashboard; admin mengelola master data & laporan.

## Fitur

**Untuk tamu (publik, tanpa login)**
- Check-in mandiri: NIK, nama, asal, keperluan (Visitor / Kerja Praktik / Pekerjaan Kontraktor /
  Lainnya + keterangan bebas), tanggal kunjungan, alamat, tanda tangan digital (kanvas).
- Deteksi tamu berulang lewat NIK — data terisi otomatis, tanda tangan/induction tidak diulang
  selama masih berlaku.
- Nomor ID card otomatis dari stok kartu.
- Panel **Kunjungan Aktif Anda**: check-out mandiri & selesaikan safety induction sendiri
  (status sinkron dengan yang dilihat petugas).
- Halaman materi safety induction.

**Untuk security / safety (login)**
- Dashboard kunjungan aktif, refresh tiap 10 detik.
- Check-out satu klik, ganti nomor ID card saat kartu hilang, catat safety induction,
  panel **Perlu Ditindaklanjuti** untuk tamu lewat jam tutup, muster.

**Untuk admin HSSE (login)**
- Panel admin 8 tab: Keperluan, Petugas Safety, Materi Induction, Blacklist, Nomor ID Card,
  Pengguna, Pengaturan, Audit Log.
- Laporan kunjungan + ekspor CSV, lihat NIK penuh (tercatat di audit log).
- Blacklist NIK.

## Teknologi

| Bagian | Dipakai |
|---|---|
| Server | PHP 8+ (PDO MySQL, sesi built-in) |
| Database | MySQL 5.7+ / MariaDB |
| Frontend | HTML + CSS + JavaScript murni, tanpa build step & tanpa framework |
| Hosting | Diuji di InfinityFree (`htdocs/`); juga jalan di Laragon |

Tidak ada dependency Composer/npm. Tidak ada `CREATE VIEW` (InfinityFree menolak `#1142`).

## Halaman

| Halaman | File | Login |
|---|---|---|
| Form Check-in Visitor | `checkin.html` | tidak (publik) |
| Materi Safety Induction | `materi.html` | tidak (publik) |
| Dashboard Security | `index.html` | ya |
| Panel Admin HSSE | `admin.html` | ya (admin) |
| Laporan Kunjungan | `laporan.html` | ya (admin) |
| Masuk | `masuk.html` | — |

`http://domainmu/` langsung membuka `checkin.html` (diatur `DirectoryIndex` di `.htaccess`).

## Akun demo

Dibuat otomatis dari `db/schema.sql`. Kata sandi bisa diganti di tab *Pengguna*.

| Username | Kata sandi | Peran |
|---|---|---|
| `security` | `security123` | security — dashboard, check-out, ganti nomor, induction, muster |
| `safety` | `safety123` | safety — dashboard, tindak lanjut induction, muster |
| `admin` | `admin123` | admin — semua + panel admin, laporan, audit, NIK penuh |

## Struktur folder

```
.htaccess          halaman selalu segar + "/" dibuka ke checkin.html
checkin.html  materi.html  masuk.html
index.html  admin.html  laporan.html          ← halaman
api.php                                       ← seluruh server (satu endpoint)
config.php         kredensial DB + sesi (dibuat manual, TIDAK ikut git)
config.contoh.php  template config.php
assets/            app.js, style.css
tanda_tangan/      hasil tanda tangan tamu (PNG + hash) — buat di hosting
db/schema.sql      skema + data contoh (import sekali)
docs/              PANDUAN-PAKAI.md (pengelola), CARA-PAKAI-WEBSITE.md (pemakai),
                   PDF panduan/prototipe, TemplateDesignWeb (referensi desain)
visitor-hsse-infinityfree.zip   paket update 10 entri (tanpa config.php/db/docs)
```

## Pasang lokal (Laragon / XAMPP)

1. Letakkan folder ini di web root (`www/` atau `htdocs/`).
2. Buat database `visitor_hsse`, lalu import `db/schema.sql`.
3. Salin `config.contoh.php` → `config.php`, isi `$DB_HOST`, `$DB_NAMA`, `$DB_USER`, `$DB_PASS`.
4. Buka `masuk.html` (petugas) atau `checkin.html` (tamu).

## Pasang di InfinityFree

1. Client Area → **MySQL Databases** → catat host (`sqlXXX.infinityfree.com`), nama DB + user
   (`if0_xxxxx_...`), dan password.
2. phpMyAdmin → pilih DB → **Import** → upload `db/schema.sql` (sekali saja).
3. Buat **`config.php`** di `htdocs/` secara manual (file ini **tidak** ada di ZIP), isi kredensial.
4. Ekstrak `visitor-hsse-infinityfree.zip` ke `htdocs/`. Isinya 10 file: `.htaccess`, 6 halaman
   `.html`, `api.php`, `assets/app.js`, `assets/style.css`. Buat folder `tanda_tangan/`.
   `.htaccess` disembunyikan file manager — pakai FTP atau *show hidden files*.
5. **Hapus** `db/schema.sql` dari hosting setelah import. Data contoh dibuat otomatis.

Alur update: setiap ada perubahan, bangun ulang ZIP lalu timpa ke `htdocs/` — **kecuali**
`config.php`.

## API

Semua lewat satu endpoint: `api.php?aksi=<nama>` (POST untuk aksi tulis).
Aksi publik: `opsi` (data form check-in + panel tamu), `checkin`, `cek_nik`, `materi`.
Sisanya perlu login dan dicek peran di sisi server.

| Aksi | Keterangan |
|---|---|
| `saya`, `masuk`, `keluar` | status sesi, login, logout |
| `opsi` | daftar keperluan/kartu untuk form check-in (+ kunjungan aktif tamu) |
| `cek_nik`, `checkin` | cek tamu berulang, simpan kunjungan baru |
| `materi` | materi safety induction (publik) |
| `data`, `muster` | data dashboard kunjungan aktif, daftar muster |
| `checkout`, `ganti_nomor`, `induction` | aksi per baris dashboard |
| `tindak_lanjut` | panel Perlu Ditindaklanjuti |
| `blacklist`, `blacklist_simpan`, `blacklist_hapus` | kelola blacklist |
| `nik_penuh`, `laporan`, `audit` | NIK penuh (tercatat audit), laporan + CSV, audit log |
| `admin_lihat`, `admin_simpan`, `admin_hapus` | CRUD master data panel admin |
| `kartu_status`, `pengaturan_simpan` | stok kartu, pengaturan jam tutup |

Diagnosa: `api.php?aksi=saya` → JSON status login. Self-check logika tampilan:
buka `index.html?test=1` → lihat Console.

## Keamanan & batasan (prototipe)

- **`config.php` tidak boleh di-commit** (sudah di `.gitignore`). Simpan kredensial di hosting saja.
- Login ringan: sesi PHP + `password_hash`. **Belum** RBAC penuh, MFA, HTTPS, atau proteksi brute-force.
- **NIK disimpan plaintext** untuk prototipe; produksi wajib dienkripsi (UU PDP). NIK disamarkan
  di tampilan, NIK penuh hanya untuk admin dan tercatat di audit log.
- Tanda tangan = PNG + hash SHA-256 di `tanda_tangan/`, bukan e-Sign/e-Meterai tersertifikasi.
  Folder itu harus dibuat tidak bisa diakses publik di produksi.
- Check-out & induction mandiri tamu memakai id kunjungan acak (12 karakter) di `localStorage`
  HP tamu — cukup untuk prototipe; produksi perlu token/QR bertanda tangan.
- Notifikasi WhatsApp masih **simulasi** (baris di tabel `notifications`).
- Data mengikuti model `visitors` + `visits` + `inductions`, digabung JOIN oleh `api.php`.
- Tidak ada cron/WebSocket di hosting gratis; dashboard pakai polling 10 detik.

## Dokumentasi

- [`docs/PANDUAN-PAKAI.md`](docs/PANDUAN-PAKAI.md) — untuk pengelola/pemasangan: alur harian,
  migrasi DB, pemasangan, troubleshooting, batasan.
- [`docs/CARA-PAKAI-WEBSITE.md`](docs/CARA-PAKAI-WEBSITE.md) — untuk pemakai: urutan klik per halaman.
