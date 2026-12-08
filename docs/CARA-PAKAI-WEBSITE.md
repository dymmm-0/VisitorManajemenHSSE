# Cara Pakai Website — Visitor Management HSSE

Panduan ini untuk **pemakai** website (tamu, security, safety, admin HSSE). Isinya urutan
klik dari awal sampai akhir. Tidak ada bagian teknis/hosting di sini — itu ada di
`PANDUAN-PAKAI.md`.

Website dibuka lewat browser HP atau laptop. Tidak perlu instal aplikasi.

---

## 0. Siapa membuka halaman apa

| Halaman | Alamat | Dibuka oleh | Perlu login? |
|---|---|---|---|
| Form Check-in Visitor | `checkin.html` | Tamu, dari HP sendiri | tidak |
| Materi Safety Induction | `materi.html` | Tamu / umum | tidak |
| Masuk | `masuk.html` | Petugas | — |
| Dashboard Security | `index.html` | Security, Safety, Admin | ya |
| Panel Admin HSSE | `admin.html` | Admin | ya (admin) |
| Laporan Kunjungan | `laporan.html` | Admin | ya (admin) |

**Top bar** ada di semua halaman dan isinya sama. Tautan **Dashboard**, **Panel Admin**,
dan **Laporan** baru muncul setelah login. Saat sudah login, tombol **Masuk** berubah
menjadi **Keluar**.

Di HP, daftar tautan disembunyikan di tombol **☰** di kanan atas. Ketuk ☰ untuk membuka,
ketuk **✕** untuk menutup.

Akun demo:

| Username | Kata sandi | Bisa apa |
|---|---|---|
| `security` | `security123` | dashboard, check-out, ganti nomor, isi induction, daftar muster |
| `safety` | `safety123` | dashboard, tindak lanjut induction, daftar muster |
| `admin` | `admin123` | semua di atas + Panel Admin + Laporan |

Halaman yang tidak sesuai peran akan menampilkan pesan
*"Akses ditolak. Silakan masuk sesuai peran."*

---

## 1. Bagi tamu: check-in sendiri

1. Buka link checkin dari QR di pos gerbang, atau minta petugas mengirim linknya.
2. **NIK** — 16 digit angka. Kalau NIK pernah tercatat, muncul catatan
   *"Visitor dikenali (kunjungan ke-N)"* dan data lama terisi otomatis.
3. **Nama Lengkap** — sesuai identitas.
4. **Asal (Instansi / Fungsi)** — misalnya `PT Mitra Teknik`.
5. **Keperluan** — pilih salah satu: **Visitor**, **Kerja Praktik**, **Pekerjaan Kontraktor**,
   atau **Lainnya**. Beberapa pilihan memunculkan kolom tambahan:
   - **Kerja Praktik** → muncul **Tanggal Selesai Kerja Praktik** (wajib, tidak boleh tanggal yang sudah lewat).
   - **Pekerjaan Kontraktor** → muncul **Nama Pekerjaan** (opsional).
   - **Lainnya** → muncul **Keterangan Singkat** (wajib).
6. **Tanggal** — pilih tanggal kunjungan lewat date picker (default hari ini).
7. **Alamat** — alamat lengkap sesuai identitas.
8. **Tanda Tangan Digital** — tanda tangan pakai jari/stylus/mouse di kotak putih.
    Tombol **Hapus Tanda Tangan** untuk mengulang.
9. Centang **dua kotak pernyataan**: aturan keselamatan (HSSE) dan penggunaan data pribadi.
10. Tekan **Selesai & Ambil Nomor ID Card**.

Kalau berhasil, muncul kotak **Check-in Berhasil** dengan **nomor ID card** besar.
Tunjukkan nomor itu ke petugas security. Tombol tambahan:
- **Buka materi induction** — membaca materi keselamatan.
- **Check-in Lagi** — mengosongkan form untuk tamu berikutnya (nomor card yang dipakai
  akan tetap tercatat sampai tamu check-out).

Kalau gagal, yang paling sering:
- **"Kartu habis. Tidak ada nomor ID card tersedia. Hubungi security."** → semua nomor
  sedang dipakai; petugas harus check-out tamu lain / memulihkan nomor yang hilang.
- **"Check-in tidak dapat diproses. Silakan hubungi petugas security."** → NIK masuk
  daftar blacklist. Tamu **tidak** diberi tahu alasannya; security melihat detailnya
  di dashboard.

**Visitor berulang:** kalau induction-nya masih berlaku (misalnya Kerja Praktik yang
belum selesai), tamu tidak perlu tanda tangan dan centang pernyataan lagi — form langsung
lolos ke nomor ID card.

### Panel "Kunjungan Aktif Anda" (check-out & induction mandiri)

Setelah check-in, halaman Check-in menyimpan nomor kunjungan di HP tamu itu. Saat halaman
dibuka lagi di HP yang sama, panel **Kunjungan Aktif Anda** muncul di atas form:

- **Check-out** — satu klik, status langsung **Checked Out**, tombol hilang dan tidak dapat
  diproses ulang. Status yang sama langsung terlihat di dashboard security.
- **Selesaikan Safety Induction** — satu klik untuk menandai induction selesai (tercatat
  petugas *Mandiri (tamu)*); status langsung tampil di dashboard. Tombol hilang bila induction
  sudah selesai atau masih berlaku.
- **Materi Induction** — membuka halaman materi keselamatan.

Kalau security sudah check-out lebih dulu, panel ikut berubah menjadi **Checked Out** dalam
±10 detik (halaman menyegarkan sendiri).

## 2. Halaman Materi Induction

Halaman bebas dibaca siapa saja: daftar materi keselamatan yang menerangkan aturan selama
berada di area perusahaan. Induction tetap diberikan tatap muka oleh tim safety; halaman ini
hanya pendamping.

---

## 3. Bagi petugas: login

1. Buka **Masuk**.
2. Isi **username** dan **kata sandi**, lalu tekan tombol masuk.
3. `admin` dibawa ke **Panel Admin**, peran lain ke **Dashboard**.
4. Untuk keluar, tekan **Keluar** di top bar. Sesi bisa habis sendiri kalau dibiarkan
   lama — kalau halaman tiba-tiba kembali ke Masuk, login lagi.

---

## 4. Membaca Dashboard Security

Dari atas ke bawah:

- **Angka besar** = jumlah visitor yang sedang **di dalam area**. Angka ini yang dipakai
  saat daftar muster dibacakan waktu evakuasi.
- **2 kartu ringkasan**: *belum induction atau perlu dicek* · *sudah keluar hari ini*.
- **Perlu Ditindaklanjuti** — hanya muncul kalau ada yang perlu ditangani: induction
  *Perlu dicek*, melebihi batas waktu, atau belum keluar padahal sudah lewat jam tutup.
  Tombol aksinya menyesuaikan peran yang login (lihat bagian 5).
- **Visitor Di Dalam Area** — tabel utama. Ada kotak **cari** (nama/instansi/nomor card)
  dan **chip filter** per keperluan. Kolom: Nama · Masuk · Durasi · Status Induction ·
  No. ID Card · Aksi.
  - Durasi berwarna **oranye + "Melebihi waktu"** = sudah lewat batas kunjungan.
  - Batas waktu mengikuti keperluan (Visitor 4 jam, Kontraktor/Kerja Praktik 8 jam).
  - Kode harian gerbang ditampilkan di samping judul tabel — untuk dicocokkan dengan poster.
- **Status ID Card** — grid nomor 01–60. Kuning = sedang dipakai, merah = hilang.
- **Percobaan Check-in Ditolak** — muncul kalau ada NIK blacklist yang mencoba masuk.
  NIK-nya disamarkan; detail ada di audit log.
- **Baru Keluar** — riwayat check-out terakhir.

Halaman ini **memperbarui sendiri setiap 10 detik**. Tidak perlu refresh manual.

## 5. Aksi di Dashboard (tombol per baris tabel)

| Tombol | Peran | Gunanya |
|---|---|---|
| **Check-out** | security, admin · tamu (mandiri) | Tamu pulang — **cukup satu klik**, tanpa konfirmasi tambahan. Status langsung **Checked Out**, nomor card kembali *tersedia*, dan tamu muncul di **Baru Keluar**. Tombol tidak bisa diproses ulang setelah berhasil. Tamu bisa menekannya sendiri dari panel **Kunjungan Aktif Anda** di halaman Check-in. |
| **Ganti nomor** | security, admin | Nomor card diganti (mis. rak salah ambil). Sistem mengambil nomor berikutnya yang bebas; nomor lama ditandai **perlu dicek di rak**. Centang **"Kartu … hilang"** kalau nomor lama memang hilang, bukan tertukar. |
| **Induction** | security, safety, admin | Isi status induction untuk tamu baru. Masukkan **nama petugas safety**, lalu simpan. Sistem mencocokkan longgar: tulis `Bu Rina` → dikenali sebagai `Rina Wati`. Kalau namanya tidak dikenali, status menjadi **Perlu dicek**. |
| **Tindak lanjut** | safety, admin | Menutup status **Perlu dicek** menjadi **Selesai** + catatan tindak lanjut. |

**Mode darurat / daftar muster** (tombol di atas tabel): menampilkan daftar semua visitor
yang masih di dalam, untuk dicocokkan di titik kumpul. Ada tombol **Cetak / Simpan PDF** —
bisa langsung diprint atau disimpan sebagai PDF.

Arti status induction:

| Status | Arti |
|---|---|
| Belum | tamu baru, belum ada konfirmasi induction |
| Selesai | petugas safety dikenali |
| Perlu dicek | nama petugas tidak dikenali → tim safety menindaklanjuti |
| Berlaku s.d. `<tanggal>` | masih berlaku (mis. Kerja Praktik), tidak diulang |

---

## 6. Panel Admin (admin)

Di atas panel ada baris tab. Klik tab untuk pindah:

| Tab | Isinya |
|---|---|
| **Keperluan** | daftar keperluan + batas waktu + masa berlaku induction |
| **Petugas Safety** | nama petugas untuk pencocokan induction |
| **Materi Induction** | isi halaman materi; bisa dibatasi ke keperluan/area tertentu |
| **Blacklist** | NIK yang dilarang check-in + alasan |
| **Nomor ID Card** | grid nomor; klik nomor untuk ubah status (tersedia / dipakai / hilang) |
| **Pengguna** | akun petugas + peran + kata sandi |
| **Pengaturan** | kode harian gerbang, jam tutup harian, nama situs |
| **Audit Log** | 200 aksi terakhir (siapa melakukan apa, kapan) |

Cara mengubah data:
- **Ubah** isi kolom pada baris yang sudah ada, lalu tekan **Simpan** di baris itu.
- **Tambah** data: isi baris paling bawah tabel (baris dengan tombol **Tambah**), lalu simpan.
- **Hapus**: tombol **Hapus** di baris, lalu konfirmasi. Data yang masih dipakai kunjungan
  tidak bisa dihapus dan akan muncul pesan error.
- **Kolom dikosongkan = nilai tidak diubah.** Untuk mengosongkan sebuah nilai, perlu ubah
  langsung di database — belum disediakan dari panel.
- Tab **Blacklist** dan **Pengaturan** punya bentuk sendiri: Blacklist memakai baris **Tambah**
  di bawah tabel (NIK + alasan), sedangkan Pengaturan berupa form dengan tombol
  **Simpan Pengaturan** di bagian bawah.

Catatan per tab:
- **Materi Induction**: kolom `keperluan_target` / `area_target` membatasi materi ke
  keperluan/area tertentu. Kosong = berlaku untuk semua. Materi yang tampil di
  `materi.html` ikut dari sini.
- **Pengguna**: kolom kata sandi selalu dikosongkan saat ditampilkan (hash tidak pernah
  dikirim ke browser). Isi hanya kalau ingin mengganti kata sandi.
- **Pengaturan**: **kode harian gerbang** tampil di dashboard security sebagai pengingat
  kode poster. Form check-in tidak lagi meminta kode ini.

## 7. Laporan Kunjungan (admin)

1. Pilih tanggal **Dari** dan **s.d.**.
2. Tekan **Tampilkan**.
3. Muncul rekap: total kunjungan, masih di dalam, melebihi batas, perlu dicek, ditolak,
   rata-rata durasi — lalu tabel rincian per kunjungan.
4. **Ekspor CSV** untuk dibuka di Excel, atau **Cetak / PDF** untuk arsip.

Kalau rentang tanggal tidak ada datanya, muncul *"Tidak ada kunjungan pada rentang
tanggal ini."*

---

## 8. Urutan kerja harian (ringkas)

**Pagi**
1. Admin: **Panel Admin → Pengaturan** → pastikan **jam tutup harian** dan **nama situs** benar.
   (Kode harian gerbang hanya tampil di dashboard; form check-in tidak memintanya.)
2. Petugas: pastikan kartu di rak lengkap (tab **Nomor ID Card**).

**Saat ada tamu**
3. Tamu isi **Check-in Visitor** di HP sendiri → dapat nomor ID card.
4. Security berikan ID card sesuai nomor, **simpan KTP di slot bernomor sama**.
5. Kalau tamu perlu induction, tekan **Induction** di dashboard.
6. Pantau **Dashboard** — durasi oranye / panel **Perlu Ditindaklanjuti** = ada yang lewat batas.

**Saat tamu pulang**
7. Cari nama tamu di tabel → **Check-out** → kembalikan KTP, kartu kembali tersedia.

**Akhir hari**
8. Visitor yang belum keluar setelah **jam tutup** otomatis masuk panel
   **Perlu Ditindaklanjuti**.
9. Admin: kalau perlu rekap, buka **Laporan** → pilih tanggal → **Cetak / PDF**.

**Darurat / latihan evakuasi**
10. Tekan **Mode darurat / daftar muster** → **Cetak / PDF** → cocokkan di titik kumpul.

---

## 9. Pertanyaan yang sering muncul

**Tamu bilang tidak perlu tanda tangan lagi — kenapa?**
Induction-nya masih berlaku (mis. Kerja Praktik yang belum selesai). Sistem mewarisi
status induction dari kunjungan sebelumnya.

**Kenapa tamu tidak bisa check-in tapi tidak ada pesan jelas?**
Kalau NIK ada di blacklist, pesannya memang netral: *"Check-in tidak dapat diproses."*
Lihat panel **Percobaan Check-in Ditolak** di dashboard dan **Audit Log** untuk alasannya.

**Dashboard tidak berubah sendiri, sudah nunggu lama.**
Halaman memperbarui tiap 10 detik. Kalau tetap tidak berubah: cek koneksi, atau refresh
halaman. Kalau muncul *"Tidak dapat terhubung ke server"*, hubungi pengelola hosting.

**Notifikasi WhatsApp-nya tidak masuk.**
Masih simulasi prototipe — notifikasi (tamu tiba / melebihi batas waktu) hanya tercatat
di sistem untuk security, belum benar-benar terkirim.

**Kartu hilang.**
Tekan **Ganti nomor** dan centang **"Kartu … hilang"**. Nomor yang hilang ditandai merah
di grid **Status ID Card**; admin memulihkannya di tab **Nomor ID Card** setelah kartu
ditemukan.

**Tamu salah isi data / ganti keperluan.**
Kunjungan yang sedang berjalan tidak bisa diedit dari dashboard atau panel admin.
Check-out dulu, lalu tamu check-in ulang dengan data yang benar.
