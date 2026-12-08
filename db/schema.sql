-- Sistem Visitor Management Digital HSSE — skema MySQL (prototipe)
-- Mengikuti model data Bab 8: visitors (master) + visits (per kunjungan) + inductions.
-- Cara pakai: import file ini lewat phpMyAdmin (InfinityFree) atau CLI:
--   mysql -u root visitor_hsse < db/schema.sql
-- Data contoh visitor dibuat otomatis oleh api.php saat dashboard pertama dibuka.
-- File ini boleh dihapus dari hosting setelah import.
--
-- PENTING: file ini MENGHAPUS dulu tabel/view lama di database tujuan.
-- Import ulang = seluruh data di database itu HILANG (dibuat ulang jadi data contoh).
-- Pastikan database tujuan sudah benar sebelum menjalankan import.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

/* ===================== Bersih-bersih dulu ===================== */
-- Supaya file ini bisa di-import berkali-kali tanpa error #1050 (table already exists).
-- Urutan urut: view dulu, baru tabel. Foreign key check dimatikan, jadi tabel bebas dihapus.
DROP VIEW  IF EXISTS visits_v;
DROP TABLE IF EXISTS inductions, induction_materials, signatures, notifications,
  audit_logs, id_cards, visits, visitors, blacklist, users, safety_officers,
  hosts, areas, keperluan, pengaturan;

/* ===================== Bab 6: keperluan ===================== */
CREATE TABLE keperluan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(60) NOT NULL UNIQUE,
  batas_menit INT NOT NULL,                       -- batas waktu kunjungan per keperluan
  field_tambahan VARCHAR(20) NULL,                -- kp | pekerjaan | keterangan
  masa_induction_bulan INT NULL,                  -- Bab 6/7.4: NULL = per kunjungan; 6/12 = berlaku N bulan
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO keperluan (id, nama, batas_menit, field_tambahan, masa_induction_bulan, urutan) VALUES
  (1, 'Visitor',                240, NULL,         NULL, 1),
  (2, 'Kerja Praktik',          480, 'kp',         NULL, 2),
  (3, 'Pekerjaan Kontraktor',   480, 'pekerjaan',     6, 3),
  (4, 'Lainnya',                240, 'keterangan', NULL, 4);

/* ===================== Bab 7.5: area + kapasitas ===================== */
CREATE TABLE areas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(60) NOT NULL UNIQUE,
  kapasitas INT NOT NULL DEFAULT 0,
  butuh_induction_khusus TINYINT(1) NOT NULL DEFAULT 0,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO areas (id, nama, kapasitas, butuh_induction_khusus) VALUES
  (1, 'Kantor Utama',   25, 0),
  (2, 'Workshop',       12, 0),
  (3, 'Area Produksi',  20, 0),
  (4, 'Area Tangki',    10, 1),
  (5, 'Lab',             8, 0),
  (6, 'Kantin',         30, 0);

/* ===================== Bab 7.6: host ===================== */
CREATE TABLE hosts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL,
  fungsi VARCHAR(60) NULL,
  nomor_wa VARCHAR(20) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO hosts (id, nama, fungsi, nomor_wa) VALUES
  (1, 'Budi Santoso',    'HSSE',        '6281200000001'),
  (2, 'Rina Wati',       'Produksi',    '6281200000002'),
  (3, 'Agus Priyanto',   'Maintenance', '6281200000003'),
  (4, 'Dewi Lestari',    'HRD',         '6281200000004'),
  (5, 'Slamet Riyadi',   'Logistik',    '6281200000005'),
  (6, 'Andi Kurniawan',  'Mine Plan',   '6281200000006');

/* ===================== Bab 7.4: petugas safety (safety_officers) ===================== */
CREATE TABLE safety_officers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL,
  nama_panggilan VARCHAR(40) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO safety_officers (id, nama, nama_panggilan) VALUES
  (1, 'Budi Santoso',  'Budi'),
  (2, 'Rina Wati',     'Rina'),
  (3, 'Agus Priyanto', 'Agus'),
  (4, 'Slamet Riyadi', 'Slamet'),
  (5, 'Dewi Lestari',  'Dewi');

/* ===================== Bab 4 & 10: pengguna + peran ===================== */
-- Kata sandi di-hash password_hash(). Prototipe: sesi PHP, belum RBAC penuh/MFA.
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL,
  username VARCHAR(40) NOT NULL UNIQUE,
  kata_sandi VARCHAR(255) NOT NULL,
  peran ENUM('security','safety','admin') NOT NULL,
  email VARCHAR(120) NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (id, nama, username, kata_sandi, peran, email) VALUES
  (1, 'Admin HSSE',     'admin',    '$2y$12$3FNDJ7HT6sULjym4t2BGD.Dtao3H0jGAY9oYeVQBNU2Y5rI7y1f2S', 'admin',    'admin@contoh.local'),
  (2, 'Petugas Pos',    'security', '$2y$12$z.uiOghRpTQbXFVljLEZCuLeK9uM3QFO/VcAqTrTaxRAYZ2SzRZeC', 'security', 'security@contoh.local'),
  (3, 'Petugas Safety', 'safety',   '$2y$12$90iIAo95zEqcQBur7tVYi.USIA8WWfrsl8oIIZqa2IsZgoI9vz8n2', 'safety',   'safety@contoh.local');

/* ===================== Bab 7.1 & 9: pengaturan + blacklist ===================== */
CREATE TABLE pengaturan (
  kunci VARCHAR(40) PRIMARY KEY,
  nilai VARCHAR(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO pengaturan (kunci, nilai) VALUES
  ('kode_harian',     'HSSE-DEMO'),
  ('jam_tutup_harian','18:00'),
  ('nama_situs',      'Visitor Management HSSE');

CREATE TABLE blacklist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nik CHAR(16) NOT NULL UNIQUE,
  alasan VARCHAR(160) NOT NULL,
  dibuat_pada DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO blacklist (id, nik, alasan, dibuat_pada) VALUES
  (1, '3201012301990099', 'Bawa barang tanpa izin pada kunjungan sebelumnya (contoh demo).', NOW());

/* ===================== Bab 8: visitors (master orang) ===================== */
-- NIK disimpan apa adanya untuk prototipe. Produksi wajib dienkripsi (Bab 10, UU PDP).
-- Status blacklist dikelola di tabel blacklist (Bab 9), tidak diduplikasi di sini.
CREATE TABLE visitors (
  id VARCHAR(24) PRIMARY KEY,
  nik CHAR(16) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  asal VARCHAR(120) NOT NULL,
  alamat VARCHAR(255) NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  INDEX idx_visitor_nik (nik)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ===================== Bab 8: visits (per kunjungan) ===================== */
CREATE TABLE visits (
  id VARCHAR(24) PRIMARY KEY,
  visitor_id VARCHAR(24) NOT NULL,
  keperluan_id INT NOT NULL,
  keperluan_detail VARCHAR(120) NULL,
  host_id INT NULL,                              -- host tidak lagi ditanya saat check-in (boleh NULL)
  area_id INT NULL,
  status ENUM('di_dalam','keluar','melebihi_waktu','ditolak') NOT NULL DEFAULT 'di_dalam',
  jam_masuk DATETIME NOT NULL,
  tanggal_kunjungan DATE NULL,                   -- tanggal yang dipilih visitor di form check-in
  jam_keluar DATETIME NULL,
  batas_menit INT NOT NULL,
  id_card CHAR(2) NULL,
  card_perlu_dicek CHAR(2) NULL,
  tanggal_selesai_kp DATE NULL,                  -- Bab 6: khusus Kerja Praktik
  notif_lewat TINYINT(1) NOT NULL DEFAULT 0,
  dilaporkan TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_visit_visitor (visitor_id),
  INDEX idx_visit_keluar (jam_keluar),
  INDEX idx_visit_status (status),
  CONSTRAINT fk_visit_visitor  FOREIGN KEY (visitor_id)   REFERENCES visitors(id)  ON DELETE CASCADE,
  CONSTRAINT fk_visit_keperluan FOREIGN KEY (keperluan_id) REFERENCES keperluan(id),
  CONSTRAINT fk_visit_host     FOREIGN KEY (host_id)      REFERENCES hosts(id),
  CONSTRAINT fk_visit_area     FOREIGN KEY (area_id)      REFERENCES areas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ===================== Bab 7.3: pool nomor ID card 01–60 ===================== */
CREATE TABLE id_cards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nomor CHAR(2) NOT NULL UNIQUE,
  status ENUM('tersedia','dipakai','hilang') NOT NULL DEFAULT 'tersedia',
  visit_aktif_id VARCHAR(24) NULL,
  terakhir_dipakai DATETIME NULL,
  -- satu visit hanya boleh memegang satu kartu aktif
  UNIQUE KEY uq_visit_aktif (visit_aktif_id),
  CONSTRAINT fk_card_visit FOREIGN KEY (visit_aktif_id) REFERENCES visits(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO id_cards (nomor) VALUES
 ('01'),('02'),('03'),('04'),('05'),('06'),('07'),('08'),('09'),('10'),
 ('11'),('12'),('13'),('14'),('15'),('16'),('17'),('18'),('19'),('20'),
 ('21'),('22'),('23'),('24'),('25'),('26'),('27'),('28'),('29'),('30'),
 ('31'),('32'),('33'),('34'),('35'),('36'),('37'),('38'),('39'),('40'),
 ('41'),('42'),('43'),('44'),('45'),('46'),('47'),('48'),('49'),('50'),
 ('51'),('52'),('53'),('54'),('55'),('56'),('57'),('58'),('59'),('60');

/* ===================== Bab 7.2: tanda tangan digital (append-only) ===================== */
CREATE TABLE signatures (
  id VARCHAR(24) PRIMARY KEY,
  visitor_id VARCHAR(24) NOT NULL,
  visit_id VARCHAR(24) NOT NULL,
  file_url VARCHAR(200) NULL,                    -- disimpan privat di folder tanda_tangan/
  hash_sha256 CHAR(64) NOT NULL,
  versi_pernyataan VARCHAR(10) NOT NULL,
  perangkat_id VARCHAR(60) NULL,
  ip VARCHAR(45) NULL,
  dibuat_pada DATETIME NOT NULL,
  INDEX idx_sig_visit (visit_id),
  CONSTRAINT fk_sig_visit   FOREIGN KEY (visit_id)   REFERENCES visits(id)   ON DELETE CASCADE,
  CONSTRAINT fk_sig_visitor FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ===================== Bab 7.4: inductions (konfirmasi per visit) ===================== */
CREATE TABLE inductions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id VARCHAR(24) NOT NULL UNIQUE,          -- satu konfirmasi per visit
  petugas_id INT NULL,                           -- NULL = nama tidak dikenali
  nama_diketik VARCHAR(80) NOT NULL,
  status ENUM('selesai','perlu_dicek') NOT NULL,
  berlaku_sampai DATE NULL,
  sumber ENUM('konfirmasi','warisan') NOT NULL DEFAULT 'konfirmasi',
  dikonfirmasi_pada DATETIME NOT NULL,
  CONSTRAINT fk_ind_visit   FOREIGN KEY (visit_id)   REFERENCES visits(id) ON DELETE CASCADE,
  CONSTRAINT fk_ind_petugas FOREIGN KEY (petugas_id) REFERENCES safety_officers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ===================== Bab 7.4: materi induction ===================== */
CREATE TABLE induction_materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(120) NOT NULL,
  tipe ENUM('teks','tautan','gambar') NOT NULL DEFAULT 'teks',
  konten TEXT NULL,
  konten_url VARCHAR(255) NULL,
  keperluan_target INT NULL,                     -- NULL = semua keperluan
  area_target INT NULL,                          -- NULL = semua area
  versi VARCHAR(10) NOT NULL DEFAULT 'v1',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_mat_keperluan FOREIGN KEY (keperluan_target) REFERENCES keperluan(id) ON DELETE SET NULL,
  CONSTRAINT fk_mat_area      FOREIGN KEY (area_target)      REFERENCES areas(id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO induction_materials (id, judul, tipe, konten, versi) VALUES
  (1, 'Titik kumpul (muster point)', 'teks', 'Titik kumpul utama berada di lapangan parkir depan gerbang. Saat alarm berbunyi, segera menuju titik kumpul tanpa berlari dan tunggu arahan petugas.', 'v1'),
  (2, 'APD wajib di area produksi',  'teks', 'Helm, sepatu safety, dan kacamata pelindung wajib dipakai di Area Produksi dan Workshop.', 'v1'),
  (3, 'Jalur evakuasi',              'teks', 'Ikuti rambu hijau menuju pintu keluar terdekat. Jangan menggunakan lift saat evakuasi.', 'v1'),
  (4, 'Nomor darurat',               'teks', 'Darurat internal: 1111. Pos security gerbang: 1112. Petugas HSSE: 1113.', 'v1'),
  (5, 'Larangan selama di area',     'teks', 'Dilarang merokok, memotret area produksi, dan menyentuh peralatan tanpa izin operator.', 'v1');

/* ===================== Bab 7.6: log notifikasi (simulasi WhatsApp) ===================== */
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_id VARCHAR(24) NULL,
  penerima VARCHAR(80) NULL,
  kanal VARCHAR(20) NOT NULL DEFAULT 'whatsapp',
  jenis VARCHAR(40) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'terkirim',
  dikirim_pada DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ===================== Bab 7.6: audit log ===================== */
CREATE TABLE audit_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  pelaku VARCHAR(60) NOT NULL,
  peran VARCHAR(20) NOT NULL DEFAULT 'publik',
  aksi VARCHAR(40) NOT NULL,
  objek VARCHAR(60) NULL,
  detail VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  waktu DATETIME NOT NULL,
  INDEX idx_audit_waktu (waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* ===================== Catatan: view visits_v dihapus ===================== */
-- Versi sebelumnya membuat view `visits_v`, tetapi hosting gratis (InfinityFree) menolak
-- CREATE VIEW dengan error #1142 (CREATE VIEW command denied to user ...). Sebab itu view
-- tidak lagi dibuat di sini. api.php sekarang menggabungkan tabel-tabelnya langsung
-- (JOIN visits + visitors + keperluan + hosts + areas + inductions) lewat konstanta SQL_KUNJUNGAN.
-- Baris `DROP VIEW IF EXISTS visits_v` di atas tetap ada hanya untuk membersihkan database
-- lama yang sempat memiliki view ini; aman gagal karena memakai IF EXISTS.

SET FOREIGN_KEY_CHECKS = 1;