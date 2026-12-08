<?php
/* =====================================================================
   API prototipe — Sistem Visitor Management Digital HSSE
   Semua aksi lewat satu file. Ada login ringan + peran (Bab 4 & 10).
   Publik : saya, masuk, keluar, cek_nik, checkin, materi, opsi
   Internal: data, muster, ganti_nomor, tindak_lanjut, blacklist*, nik_penuh,
             admin_*, kartu_status, pengaturan_simpan, laporan, audit
   Campuran: checkout & induction — dipanggil petugas (peran) atau tamu sendiri
             dari halaman visitor (tanpa login, dibatasi id kunjungan).
   ===================================================================== */

require __DIR__ . '/config.php';

try {
    db();
} catch (Throwable $e) {
    galat('Database belum siap. Import db/schema.sql lalu periksa config.php.', 500);
}

/* tabel & kolom yang boleh dikelola panel admin (Bab 7.6) — mencegah injeksi nama kolom */
const SKEMA_ADMIN = [
    'keperluan'           => ['nama', 'batas_menit', 'field_tambahan', 'masa_induction_bulan', 'aktif', 'urutan'],
    'areas'               => ['nama', 'kapasitas', 'butuh_induction_khusus', 'aktif'],
    'hosts'               => ['nama', 'fungsi', 'nomor_wa', 'aktif'],
    'safety_officers'     => ['nama', 'nama_panggilan', 'aktif'],
    'induction_materials' => ['judul', 'tipe', 'konten', 'konten_url', 'keperluan_target', 'area_target', 'versi', 'aktif'],
    'blacklist'           => ['nik', 'alasan'],
    'users'               => ['nama', 'username', 'peran', 'email', 'aktif'],
];
const KUNCI_SETTING = ['kode_harian', 'jam_tutup_harian', 'nama_situs'];

/* Bab 8: sumber data kunjungan (satu baris per kunjungan + data orang + status induction).
   Dulu berupa view `visits_v`, tetapi hosting gratis (InfinityFree) menolak CREATE VIEW
   (#1142 command denied), jadi digabung langsung sebagai JOIN di sini.
   Alias tetap: v = visits, p = visitors, i = inductions. */
const SQL_KUNJUNGAN = "
    SELECT v.id, p.nik, p.nama, p.asal, p.alamat,
           v.keperluan_id, k.nama AS keperluan, v.keperluan_detail,
           k.field_tambahan, k.masa_induction_bulan,
           v.host_id, h.nama AS host, h.fungsi AS host_fungsi, h.nomor_wa,
           v.area_id, a.nama AS area, a.butuh_induction_khusus,
           v.batas_menit, v.id_card, v.id_card AS card, v.card_perlu_dicek,
           v.jam_masuk, v.jam_keluar, v.tanggal_selesai_kp, v.tanggal_kunjungan, v.notif_lewat, v.dilaporkan,
           v.status AS status_visit,
           CASE
             WHEN i.id IS NULL THEN 'Belum'
             WHEN i.status = 'perlu_dicek' THEN 'Perlu dicek'
             WHEN i.berlaku_sampai IS NOT NULL AND i.berlaku_sampai >= CURDATE() THEN 'Berlaku s.d.'
             WHEN i.berlaku_sampai IS NOT NULL AND i.berlaku_sampai <  CURDATE() THEN 'Belum'
             ELSE 'Selesai'
           END AS induction_status,
           i.nama_diketik AS induction_petugas,
           i.berlaku_sampai AS induction_sampai
    FROM visits v
    JOIN visitors p ON p.id = v.visitor_id
    LEFT JOIN keperluan k ON k.id = v.keperluan_id
    LEFT JOIN hosts h ON h.id = v.host_id
    LEFT JOIN areas a ON a.id = v.area_id
    LEFT JOIN inductions i ON i.visit_id = v.id";

$aksi = $_GET['aksi'] ?? 'data';

try {
    switch ($aksi) {
        /* ---------- publik ---------- */
        case 'saya':        balas(aksiSaya());          break;
        case 'masuk':       balas(aksiMasuk());         break;
        case 'keluar':      balas(aksiKeluar());        break;
        case 'cek_nik':     balas(aksiCekNik());        break;
        case 'checkin':     balas(aksiCheckin());       break;
        case 'materi':      balas(aksiMateri());        break;
        case 'opsi':        balas(aksiOpsi());          break;

        /* ---------- internal ---------- */
        case 'data':             balas(aksiData());            break;
        case 'muster':           balas(aksiMuster());          break;
        case 'checkout':         balas(aksiCheckout());        break;
        case 'ganti_nomor':      balas(aksiGantiNomor());      break;
        case 'induction':        balas(aksiInduction());       break;
        case 'tindak_lanjut':    balas(aksiTindakLanjut());    break;
        case 'blacklist':        balas(aksiBlacklist());       break;
        case 'blacklist_simpan': balas(aksiBlacklistSimpan()); break;
        case 'blacklist_hapus':  balas(aksiBlacklistHapus());  break;
        case 'nik_penuh':        balas(aksiNikPenuh());        break;
        case 'admin_lihat':      balas(aksiAdminLihat());      break;
        case 'admin_simpan':     balas(aksiAdminSimpan());     break;
        case 'admin_hapus':      balas(aksiAdminHapus());      break;
        case 'kartu_status':     balas(aksiKartuStatus());     break;
        case 'pengaturan_simpan': balas(aksiPengaturanSimpan()); break;
        case 'laporan':          balas(aksiLaporan());         break;
        case 'audit':            balas(aksiAudit());           break;

        default: galat('Aksi tidak dikenal: ' . $aksi, 404);
    }
} catch (PDOException $e) {
    error_log('DB error: ' . $e->getMessage());
    galat('Terjadi masalah pada database. Coba lagi.', 500);
}

/* -------------------------------------------------------- Bab 4: sesi & peran */

function aksiSaya(): array
{
    return [
        'ok'      => true,
        'masuk'   => pengguna() !== null,
        'pengguna' => pengguna(),
        'situs'   => ambil_setting('nama_situs', 'Visitor Management HSSE'),
    ];
}

function aksiMasuk(): array
{
    $in = masukan();
    $username = trim((string)($in['username'] ?? ''));
    $sandi = (string)($in['kata_sandi'] ?? '');
    if ($username === '' || $sandi === '') galat('Username dan kata sandi wajib diisi.');

    $st = db()->prepare("SELECT id, nama, username, kata_sandi, peran FROM users WHERE username = ? AND aktif = 1");
    $st->execute([$username]);
    $u = $st->fetch();
    if (!$u || !password_verify($sandi, $u['kata_sandi'])) {
        catat_audit('masuk_gagal', $username);
        galat('Username atau kata sandi salah.', 401);
    }

    $_SESSION['pengguna'] = ['id' => (int)$u['id'], 'nama' => $u['nama'], 'username' => $u['username'], 'peran' => $u['peran']];
    catat_audit('masuk', $username, 'peran ' . $u['peran']);
    return ['ok' => true, 'pengguna' => $_SESSION['pengguna']];
}

function aksiKeluar(): array
{
    if (pengguna()) catat_audit('keluar', pengguna()['username']);
    $_SESSION = [];
    session_destroy();
    return ['ok' => true];
}

/* -------------------------------------------------------- Bab 5: cek NIK */

function normalNama(string $s): string
{
    $s = strtolower($s);
    $s = preg_replace('/[^a-z\s]/', ' ', $s);
    $s = preg_replace('/\b(pak|bu|bapak|ibu|mr|mrs|ms)\b/', ' ', $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

/* Bab 7.4: pencocokan nama petugas safety secara longgar */
function cocokPetugas(string $nama): ?array
{
    $n = normalNama($nama);
    if ($n === '') return null;
    foreach (db()->query("SELECT id, nama, nama_panggilan FROM safety_officers WHERE aktif = 1")->fetchAll() as $p) {
        $a = normalNama($p['nama']);
        $panggilan = normalNama((string)$p['nama_panggilan']);
        if ($a === $n || str_contains($a, $n) || str_contains($n, $a)
            || ($panggilan !== '' && str_contains($n, $panggilan))) {
            return $p;
        }
    }
    return null;
}

function visitTerakhir(string $nik): ?array
{
    $st = db()->prepare(
        SQL_KUNJUNGAN . "
         WHERE p.nik = ? AND v.status <> 'ditolak'
         ORDER BY v.jam_masuk DESC LIMIT 1"
    );
    $st->execute([$nik]);
    return $st->fetch() ?: null;
}

/* Bab 5 & 7.4: induction berlaku untuk visitor berulang?
   - status Selesai / Berlaku s.d. dari kunjungan sebelumnya
   - Kerja Praktik: berlaku sampai tanggal selesai KP yang belum lewat
   - Area berisiko tinggi: induction tetap diulang */
function statusInductionBerulang(?array $lama, string $fieldTambahan, string $detail, bool $areaRisiko): array
{
    $hasil = ['berlaku' => false, 'status' => 'Belum', 'sampai' => null];
    if (!$lama) return $hasil;

    if (in_array($lama['induction_status'], ['Selesai', 'Berlaku s.d.'], true)) {
        $hasil = ['berlaku' => true, 'status' => $lama['induction_status'], 'sampai' => $lama['induction_sampai']];
    }
    // Bab 6: Kerja Praktik berlaku sampai tanggal selesai KP yang belum lewat
    $kp = ($fieldTambahan === 'kp' && $detail !== '') ? $detail : ($lama['tanggal_selesai_kp'] ?? null);
    if ($fieldTambahan === 'kp' && $kp) {
        $tgl = strtotime($kp);
        if ($tgl !== false && $tgl >= strtotime(date('Y-m-d'))) {
            $hasil = ['berlaku' => true, 'status' => 'Berlaku s.d.', 'sampai' => date('Y-m-d', $tgl)];
        }
    }
    if ($areaRisiko) $hasil['berlaku'] = false;
    return $hasil;
}

function aksiCekNik(): array
{
    $nik = trim((string)($_GET['nik'] ?? ''));
    if (!preg_match('/^\d{16}$/', $nik)) galat('NIK harus 16 digit angka.');

    if (nikBlacklist($nik)) {
        return ['ok' => true, 'dikenal' => false, 'blacklist' => true];
    }

    $lama = visitTerakhir($nik);
    if (!$lama) return ['ok' => true, 'dikenal' => false];

    $st = db()->prepare(
        "SELECT COUNT(*) FROM visits vs JOIN visitors p ON p.id = vs.visitor_id
         WHERE p.nik = ? AND vs.status <> 'ditolak'"
    );
    $st->execute([$nik]);

    // Bab 7.4: masa berlaku induction mengikuti keperluan kunjungan terakhir.
    // shortcut: area berisiko tinggi hanya diperiksa saat check-in (server), bukan di langkah cek NIK.
    $induksi = statusInductionBerulang($lama, (string)($lama['field_tambahan'] ?? ''), (string)$lama['keperluan_detail'], false);

    return [
        'ok' => true,
        'dikenal' => true,
        'kunjungan_ke' => (int)$st->fetchColumn() + 1,
        'visitor' => [
            'nama' => $lama['nama'], 'asal' => $lama['asal'], 'alamat' => $lama['alamat'],
            'keperluan_id' => (int)$lama['keperluan_id'], 'keperluan_detail' => $lama['keperluan_detail'],
            'host_id' => (int)$lama['host_id'], 'area_id' => $lama['area_id'] ? (int)$lama['area_id'] : null,
        ],
        'induction_status' => $induksi['status'],
        'induction_sampai' => $induksi['sampai'],
        'lewati_tanda_tangan' => $induksi['berlaku'],
    ];
}

function nikBlacklist(string $nik): ?array
{
    $st = db()->prepare("SELECT nik, alasan FROM blacklist WHERE nik = ?");
    $st->execute([$nik]);
    return $st->fetch() ?: null;
}

/* ---------------------------------------------------------------- Bab 7.1: check-in */

function aksiCheckin(): array
{
    $in = masukan();
    $nik    = trim((string)($in['nik'] ?? ''));
    $nama   = trim((string)($in['nama'] ?? ''));
    $asal   = trim((string)($in['asal'] ?? ''));
    $alamat = trim((string)($in['alamat'] ?? ''));
    $detail = trim((string)($in['keperluan_detail'] ?? ''));
    $keperluanId = (int)($in['keperluan_id'] ?? 0);
    // Tanggal kunjungan dipilih visitor lewat date picker; kosong = hari ini.
    $tanggal = trim((string)($in['tanggal'] ?? ''));
    if ($tanggal === '') $tanggal = date('Y-m-d');

    if (!preg_match('/^\d{16}$/', $nik)) galat('NIK harus 16 digit angka.');
    if ($nama === '')   galat('Nama lengkap wajib diisi.');
    if ($asal === '')   galat('Asal instansi/fungsi wajib diisi.');
    if ($alamat === '') galat('Alamat wajib diisi.');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) galat('Tanggal kunjungan tidak valid.');

    $st = db()->prepare("SELECT id, nama, batas_menit, field_tambahan FROM keperluan WHERE id = ? AND aktif = 1");
    $st->execute([$keperluanId]);
    $keperluan = $st->fetch();
    if (!$keperluan) galat('Keperluan tidak valid.');

    $field = (string)($keperluan['field_tambahan'] ?? '');
    if ($field === 'kp') {
        $tgl = strtotime($detail);
        if ($detail === '' || $tgl === false) galat('Tanggal selesai KP wajib diisi.');
        if ($tgl < strtotime(date('Y-m-d')))  galat('Tanggal selesai KP tidak boleh sudah lewat.');
    }
    if ($field === 'keterangan' && $detail === '') galat('Keterangan wajib diisi.');

    // Bab 9: NIK blacklist tidak dapat menyelesaikan check-in. Pesan ke visitor netral.
    if ($bl = nikBlacklist($nik)) {
        // Bab 8: percobaan ditolak tetap tercatat sebagai visit berstatus 'ditolak'
        try {
            $visitorId = simpanVisitor($nik, $nama, $asal, $alamat, false);
            db()->prepare(
                "INSERT INTO visits (id, visitor_id, keperluan_id, keperluan_detail, host_id, area_id,
                                     status, jam_masuk, batas_menit, tanggal_kunjungan)
                 VALUES (?,?,?,?,NULL,NULL,'ditolak',?,?,?)"
            )->execute(['v' . bin2hex(random_bytes(6)), $visitorId, $keperluanId, ($detail ?: null),
                        date('Y-m-d H:i:s'), (int)$keperluan['batas_menit'], $tanggal]);
        } catch (Throwable $e) {
            error_log('visit ditolak gagal dicatat: ' . $e->getMessage());
        }
        catat_audit('checkin_ditolak', 'nik ' . samar_nik($nik), 'nama dicoba: ' . $nama . ' | alasan: ' . $bl['alasan']);
        catat_notif('', 'security', 'checkin ditolak');
        balas(['ok' => false, 'ditolak' => true, 'galat' => 'Check-in tidak dapat diproses. Silakan hubungi petugas security.'], 200);
    }

    $lama = visitTerakhir($nik);
    $induksi = statusInductionBerulang($lama, $field, $detail, false);
    $kpDate = $field === 'kp' ? date('Y-m-d', strtotime($detail)) : null;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Bab 7.3: satu nomor ID card hanya untuk satu visit aktif (dikunci FOR UPDATE)
        $kartu = $pdo->query("SELECT nomor FROM id_cards WHERE status = 'tersedia' ORDER BY nomor LIMIT 1 FOR UPDATE")->fetchColumn();
        if (!$kartu) {
            $pdo->rollBack();
            balas(['ok' => false, 'galat' => 'Kartu habis'], 200);
        }

        $id = 'v' . bin2hex(random_bytes(6));
        $visitorId = simpanVisitor($nik, $nama, $asal, $alamat);
        $pdo->prepare(
            "INSERT INTO visits (id, visitor_id, keperluan_id, keperluan_detail, host_id, area_id, status,
                                 jam_masuk, batas_menit, id_card, tanggal_selesai_kp, tanggal_kunjungan)
             VALUES (?,?,?,?,NULL,NULL,'di_dalam',?,?,?,?,?)"
        )->execute([
            $id, $visitorId, $keperluanId, ($detail ?: null),
            date('Y-m-d H:i:s'), (int)$keperluan['batas_menit'], $kartu, $kpDate, $tanggal,
        ]);

        $pdo->prepare("UPDATE id_cards SET status = 'dipakai', visit_aktif_id = ?, terakhir_dipakai = ? WHERE nomor = ?")
            ->execute([$id, date('Y-m-d H:i:s'), $kartu]);

        // Bab 7.4: visitor berulang tidak mengulang induction, statusnya diwarisi
        if ($induksi['berlaku']) {
            $pdo->prepare(
                "INSERT INTO inductions (visit_id, petugas_id, nama_diketik, status, berlaku_sampai, sumber, dikonfirmasi_pada)
                 VALUES (?, NULL, 'otomatis: induction masih berlaku', 'selesai', ?, 'warisan', ?)
                 ON DUPLICATE KEY UPDATE status = 'selesai', berlaku_sampai = VALUES(berlaku_sampai), sumber = 'warisan'"
            )->execute([$id, $induksi['sampai'] ?: null, date('Y-m-d H:i:s')]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    // Bab 7.2: tanda tangan digital (PNG + hash SHA-256) — tidak diulang bila induction masih berlaku
    if (!$induksi['berlaku']) {
        $hash = simpanTandaTangan(
            $id,
            $visitorId,
            (string)($in['tanda_tangan'] ?? ''),
            (string)($in['versi_pernyataan'] ?? 'v1'),
            (string)($in['perangkat_id'] ?? '')
        );
        if ($hash === null) {
            catat_audit('ttd_gagal', $id, 'tanda tangan tidak tersimpan (data kosong / format salah)');
        }
    } else {
        catat_audit('ttd_dilewati', $id, 'induction masih berlaku');
    }

    // Bab 7.6: notifikasi tamu tiba ke security (host tidak lagi diminta saat check-in)
    catat_notif($id, 'security', 'tamu tiba');
    catat_audit('checkin', $id, $nama . ' kartu ' . $kartu);

    return ['ok' => true, 'visitor' => ambilVisit($id), 'lewati_tanda_tangan' => $induksi['berlaku'], 'kode_kartu' => $kartu];
}

/* Bab 8: satu baris visitors per NIK. $perbarui=false dipakai untuk check-in yang ditolak
   supaya data orang yang sah tidak tertimpa percobaan masuk. */
function simpanVisitor(string $nik, string $nama, string $asal, string $alamat, bool $perbarui = true): string
{
    $st = db()->prepare("SELECT id FROM visitors WHERE nik = ?");
    $st->execute([$nik]);
    $id = $st->fetchColumn();
    if ($id) {
        if ($perbarui) {
            db()->prepare("UPDATE visitors SET nama = ?, asal = ?, alamat = ? WHERE id = ?")
                ->execute([$nama, $asal, $alamat, $id]);
        }
        return (string)$id;
    }
    $id = 'p' . bin2hex(random_bytes(6));
    db()->prepare("INSERT INTO visitors (id, nik, nama, asal, alamat, dibuat_pada) VALUES (?,?,?,?,?,?)")
        ->execute([$id, $nik, $nama, $asal, $alamat, date('Y-m-d H:i:s')]);
    return $id;
}

function simpanTandaTangan(string $visitId, string $visitorId, string $dataUrl, string $versi, string $perangkat): ?string
{
    if (!preg_match('#^data:image/(?:png|jpeg);base64,#', $dataUrl)) return null;
    $bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($bin === false || strlen($bin) < 50 || strlen($bin) > 900000) return null;

    $dir = __DIR__ . '/tanda_tangan';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return null;

    $nama = $visitId . '.png';
    if (@file_put_contents($dir . '/' . $nama, $bin) === false) return null;

    $hash = hash('sha256', $bin);
    db()->prepare("INSERT INTO signatures (id, visitor_id, visit_id, file_url, hash_sha256, versi_pernyataan, perangkat_id, ip, dibuat_pada)
                   VALUES (?,?,?,?,?,?,?,?,?)")
        ->execute(['s' . bin2hex(random_bytes(6)), $visitorId, $visitId, 'tanda_tangan/' . $nama, $hash,
                   $versi, mb_substr($perangkat, 0, 60), ip_client(), date('Y-m-d H:i:s')]);
    return $hash;
}

/* ------------------------------------------------------------------ Bab 7.5: data & muster */

function aksiData(): array
{
    wajib_peran(['security', 'safety', 'admin']);
    seedDemo();
    periksaBatasWaktu();

    return [
        'ok'        => true,
        'pengguna'  => pengguna(),
        'visitors'  => qVisitors(),
        'kartu'     => db()->query("SELECT nomor, status FROM id_cards ORDER BY nomor")->fetchAll(),
        'keperluan' => db()->query("SELECT id, nama, batas_menit, field_tambahan FROM keperluan WHERE aktif = 1 ORDER BY urutan")->fetchAll(),
        'hosts'     => db()->query("SELECT id, nama, fungsi, nomor_wa FROM hosts WHERE aktif = 1 ORDER BY nama")->fetchAll(),
        'areas'     => db()->query("SELECT id, nama, kapasitas, butuh_induction_khusus FROM areas WHERE aktif = 1 ORDER BY id")->fetchAll(),
        'pengaturan' => [
            'jam_tutup_harian' => ambil_setting('jam_tutup_harian', '18:00'),
            'kode_harian'      => ambil_setting('kode_harian', ''),
            'nama_situs'       => ambil_setting('nama_situs', 'Visitor Management HSSE'),
        ],
        'ditolak'   => qDitolak(),
    ];
}

function qVisitors(): array
{
    $rows = db()->query(
        SQL_KUNJUNGAN . "
         WHERE v.status <> 'ditolak'
         ORDER BY v.jam_masuk DESC"
    )->fetchAll();

    // Bab 10: NIK disamarkan di dashboard
    foreach ($rows as &$r) {
        $r['nik'] = samar_nik((string)$r['nik']);
    }
    return $rows;
}

function qDitolak(): array
{
    // Bab 8/9: percobaan ditolak tersimpan sebagai visit berstatus 'ditolak'
    $rows = db()->query(
        "SELECT vs.jam_masuk AS waktu, p.nama, p.nik
         FROM visits vs JOIN visitors p ON p.id = vs.visitor_id
         WHERE vs.status = 'ditolak' ORDER BY vs.jam_masuk DESC LIMIT 5"
    )->fetchAll();
    foreach ($rows as &$r) {
        $r['detail'] = $r['nama'] . ' · NIK ' . samar_nik((string)$r['nik']) . ' · ditolak (blacklist)';
        unset($r['nama'], $r['nik']);
    }
    return $rows;
}

/* Bab 7.6 & 9: notifikasi melebihi batas + daftar akhir hari (dijalankan saat dashboard dibuka) */
function periksaBatasWaktu(): void
{
    $sekarang = date('Y-m-d H:i:s');
    $jamTutup = ambil_setting('jam_tutup_harian', '18:00');
    $lewatTutup = date('H:i') >= $jamTutup;

    $rows = db()->query(
        SQL_KUNJUNGAN . "
         WHERE v.jam_keluar IS NULL AND v.status <> 'ditolak'"
    )->fetchAll();

    foreach ($rows as $v) {
        $menit = (int)round((strtotime($sekarang) - strtotime($v['jam_masuk'])) / 60);
        if ($menit > (int)$v['batas_menit'] && !(int)$v['notif_lewat']) {
            catat_notif($v['id'], 'security', 'melebihi batas waktu');
            db()->prepare("UPDATE visits SET notif_lewat = 1, status = 'melebihi_waktu' WHERE id = ?")->execute([$v['id']]);
        }
        if ($lewatTutup && !(int)$v['dilaporkan']) {
            catat_notif($v['id'], 'security', 'akhir hari belum keluar');
            db()->prepare("UPDATE visits SET dilaporkan = 1 WHERE id = ?")->execute([$v['id']]);
        }
    }
}

/* Bab 7.5: daftar muster = semua visitor berstatus Di dalam */
function aksiMuster(): array
{
    wajib_peran(['security', 'safety', 'admin']);
    $rows = db()->query(
        SQL_KUNJUNGAN . "
         WHERE v.jam_keluar IS NULL AND v.status <> 'ditolak'
         ORDER BY v.jam_masuk"
    )->fetchAll();
    foreach ($rows as &$r) $r['nik'] = samar_nik((string)$r['nik']);
    return ['ok' => true, 'daftar' => $rows, 'dicetak_pada' => date('Y-m-d H:i:s')];
}

/* ------------------------------------------------------------------ Bab 7.2 & laporan */

function aksiMateri(): array
{
    $rows = db()->query("SELECT id, judul, tipe, konten, konten_url, versi FROM induction_materials WHERE aktif = 1 ORDER BY id")->fetchAll();
    return ['ok' => true, 'materi' => $rows];
}

/* pilihan form check-in (publik: daftar keperluan/host/area, bukan data pribadi) */
function aksiOpsi(): array
{
    seedDemo();
    return [
        'ok'        => true,
        'keperluan' => db()->query("SELECT id, nama, batas_menit, field_tambahan FROM keperluan WHERE aktif = 1 ORDER BY urutan")->fetchAll(),
        'hosts'     => db()->query("SELECT id, nama, fungsi FROM hosts WHERE aktif = 1 ORDER BY nama")->fetchAll(),
        'areas'     => db()->query("SELECT id, nama, kapasitas, butuh_induction_khusus FROM areas WHERE aktif = 1 ORDER BY id")->fetchAll(),
        'kartu_tersedia' => (int)db()->query("SELECT COUNT(*) FROM id_cards WHERE status = 'tersedia'")->fetchColumn(),
        // kunjungan aktif milik halaman visitor ini (id kunjungan disimpan di localStorage tamu)
        'kunjungan' => qKunjunganAktif((string)($_GET['visit_id'] ?? '')),
    ];
}

/* kunjungan tamu yang masih di dalam, dicari lewat id kunjungan (token perangkat tamu) */
function qKunjunganAktif(string $id): ?array
{
    if ($id === '') return null;
    $st = db()->prepare(
        SQL_KUNJUNGAN . "
         WHERE v.id = ? AND v.jam_keluar IS NULL AND v.status <> 'ditolak'
         LIMIT 1"
    );
    $st->execute([$id]);
    $v = $st->fetch();
    if (!$v) return null;
    $v['nik'] = samar_nik((string)$v['nik']);   // halaman publik: NIK tetap disamarkan
    return $v;
}

/* ---------------------------------------------------------------- check-out */

function aksiCheckout(): array
{
    $in = masukan();
    $id = trim((string)($in['id'] ?? ''));
    $v = ambilVisit($id);
    if (!$v) galat('Visit tidak ditemukan.', 404);

    // Tamu boleh check-out sendiri dari halaman visitor; petugas (security/admin) tetap seperti dulu.
    // shortcut: akses tamu dibatasi HANYA oleh id kunjungan (12 hex acak, disimpan di HP tamu) —
    // naikkan ke token/QR bertanda tangan bila kelak dipakai di produksi.
    $mandiri = peran() === 'publik';
    if (!$mandiri) wajib_peran(['security', 'admin']);

    if ($v['jam_keluar']) galat('Visitor sudah check-out.');

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare("UPDATE visits SET jam_keluar = ?, status = 'keluar' WHERE id = ?")->execute([date('Y-m-d H:i:s'), $id]);
        $pdo->prepare("UPDATE id_cards SET status = 'tersedia', visit_aktif_id = NULL, terakhir_dipakai = ? WHERE nomor = ?")
            ->execute([date('Y-m-d H:i:s'), $v['id_card']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    catat_audit('checkout', $id, $v['nama'] . ' card ' . $v['id_card'] . ($mandiri ? ' (mandiri)' : ''));
    return ['ok' => true, 'visitor' => ambilVisit($id)];
}

/* ------------------------------------------- Bab 7.3: ganti nomor / kartu hilang */

function aksiGantiNomor(): array
{
    wajib_peran(['security', 'admin']);
    $in = masukan();
    $id = trim((string)($in['id'] ?? ''));
    $hilang = !empty($in['hilang']);

    $v = ambilVisit($id);
    if (!$v) galat('Visit tidak ditemukan.', 404);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare("SELECT nomor FROM id_cards WHERE status = 'tersedia' AND nomor <> ? ORDER BY nomor LIMIT 1 FOR UPDATE");
        $st->execute([$v['id_card']]);
        $baru = $st->fetchColumn();
        if (!$baru) {
            $pdo->rollBack();
            balas(['ok' => false, 'galat' => 'Kartu habis'], 200);
        }

        $pdo->prepare("UPDATE id_cards SET status = ?, visit_aktif_id = NULL WHERE nomor = ?")
            ->execute([$hilang ? 'hilang' : 'tersedia', $v['id_card']]);
        $pdo->prepare("UPDATE id_cards SET status = 'dipakai', visit_aktif_id = ?, terakhir_dipakai = ? WHERE nomor = ?")
            ->execute([$id, date('Y-m-d H:i:s'), $baru]);
        $pdo->prepare("UPDATE visits SET id_card = ?, card_perlu_dicek = ? WHERE id = ?")
            ->execute([$baru, $v['id_card'], $id]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    catat_audit('ganti_nomor', $id, $v['id_card'] . ' → ' . $baru . ($hilang ? ' (hilang)' : ''));
    return ['ok' => true, 'visitor' => ambilVisit($id), 'nomor_lama' => $v['id_card'], 'hilang' => $hilang];
}

/* ------------------------------------------------------ Bab 7.4: induction & tindak lanjut */

function aksiInduction(): array
{
    $in = masukan();
    $id = trim((string)($in['id'] ?? ''));
    $namaPetugas = trim((string)($in['petugas'] ?? ''));
    $v = ambilVisit($id);
    if (!$v) galat('Visit tidak ditemukan.', 404);

    // Tamu boleh menyelesaikan induction sendiri dari halaman visitor (id kunjungan tersimpan) — tanpa nama petugas.
    $mandiri = peran() === 'publik';
    if ($mandiri) {
        if ($v['induction_status'] !== 'Belum') galat('Safety induction sudah tercatat.');
        $namaPetugas = 'Mandiri (tamu)';
    } else {
        wajib_peran(['security', 'safety', 'admin']);
        if ($namaPetugas === '') galat('Nama petugas safety wajib diisi.');
    }

    $petugas = $mandiri ? null : cocokPetugas($namaPetugas);
    $status = $mandiri ? 'Selesai' : ($petugas ? 'Selesai' : 'Perlu dicek');
    // enum inductions.sumber hanya 'konfirmasi'/'warisan'; aksi tamu ditandai lewat nama_diketik.
    $sumber = 'konfirmasi';

    // Bab 7.4: masa berlaku — KP sampai tanggal selesai KP, kontraktor N bulan, lainnya per kunjungan
    $sampai = null;
    if ((string)($v['field_tambahan'] ?? '') === 'kp' && !empty($v['tanggal_selesai_kp'])) {
        $sampai = $v['tanggal_selesai_kp'];
    } elseif ((int)($v['masa_induction_bulan'] ?? 0) > 0) {
        $sampai = date('Y-m-d', strtotime('+' . (int)$v['masa_induction_bulan'] . ' months'));
    }

    db()->prepare(
        "INSERT INTO inductions (visit_id, petugas_id, nama_diketik, status, berlaku_sampai, sumber, dikonfirmasi_pada)
         VALUES (?,?,?,?,?,?,?)
         ON DUPLICATE KEY UPDATE petugas_id = VALUES(petugas_id), nama_diketik = VALUES(nama_diketik),
             status = VALUES(status), berlaku_sampai = VALUES(berlaku_sampai),
             sumber = VALUES(sumber), dikonfirmasi_pada = VALUES(dikonfirmasi_pada)"
    )->execute([$id, $petugas['id'] ?? null, $namaPetugas, $mandiri ? 'selesai' : ($petugas ? 'selesai' : 'perlu_dicek'),
                $sampai, $sumber, date('Y-m-d H:i:s')]);
    catat_audit('induction', $id, $v['nama'] . ' → ' . $status . ' (' . $namaPetugas . ')');

    return [
        'ok' => true,
        'cocok' => (bool)$petugas,
        'status' => $status,
        'petugas_dikenali' => $petugas['nama'] ?? null,
        'visitor' => ambilVisit($id),
    ];
}

/* Bab 7.4: tim safety menindaklanjuti status Perlu dicek */
function aksiTindakLanjut(): array
{
    wajib_peran(['safety', 'admin']);
    $in = masukan();
    $id = trim((string)($in['id'] ?? ''));
    $catatan = trim((string)($in['catatan'] ?? ''));
    $v = ambilVisit($id);
    if (!$v) galat('Visit tidak ditemukan.', 404);
    if ($v['induction_status'] !== 'Perlu dicek') galat('Status induction bukan Perlu dicek.');

    db()->prepare("UPDATE inductions SET status = 'selesai' WHERE visit_id = ?")->execute([$id]);
    catat_audit('tindak_lanjut', $id, $v['nama'] . ' | ' . ($catatan ?: 'dinyatakan selesai oleh tim safety'));
    return ['ok' => true, 'visitor' => ambilVisit($id)];
}

/* ------------------------------------------------------ Bab 9: blacklist */

function aksiBlacklist(): array
{
    wajib_peran(['security', 'admin', 'safety']);
    return ['ok' => true, 'baris' => db()->query("SELECT id, nik, alasan, dibuat_pada FROM blacklist ORDER BY dibuat_pada DESC")->fetchAll()];
}

function aksiBlacklistSimpan(): array
{
    wajib_peran(['admin']);
    $in = masukan();
    $nik = trim((string)($in['nik'] ?? ''));
    $alasan = trim((string)($in['alasan'] ?? ''));
    if (!preg_match('/^\d{16}$/', $nik)) galat('NIK harus 16 digit angka.');
    if ($alasan === '') galat('Alasan blacklist wajib diisi.');

    $st = db()->prepare("INSERT INTO blacklist (nik, alasan, dibuat_pada) VALUES (?,?,?)
                         ON DUPLICATE KEY UPDATE alasan = VALUES(alasan)");
    $st->execute([$nik, $alasan, date('Y-m-d H:i:s')]);
    catat_audit('blacklist_simpan', 'nik ' . samar_nik($nik), $alasan);
    return ['ok' => true];
}

function aksiBlacklistHapus(): array
{
    wajib_peran(['admin']);
    $id = (int)(masukan()['id'] ?? 0);
    db()->prepare("DELETE FROM blacklist WHERE id = ?")->execute([$id]);
    catat_audit('blacklist_hapus', 'id ' . $id);
    return ['ok' => true];
}

/* Bab 10: NIK penuh hanya untuk admin berwenang, dan tercatat di audit log */
function aksiNikPenuh(): array
{
    wajib_peran(['admin']);
    $id = trim((string)(masukan()['id'] ?? ''));
    $st = db()->prepare(
        "SELECT p.nik, p.nama FROM visits vs JOIN visitors p ON p.id = vs.visitor_id WHERE vs.id = ?"
    );
    $st->execute([$id]);
    $v = $st->fetch();
    if (!$v) galat('Visit tidak ditemukan.', 404);
    catat_audit('lihat_nik', $id, $v['nama']);
    return ['ok' => true, 'nik' => $v['nik']];
}

/* ------------------------------------------------------ Bab 7.6: panel admin HSSE */

function aksiAdminLihat(): array
{
    wajib_peran(['admin']);
    $tabel = (string)($_GET['tabel'] ?? '');
    if (!isset(SKEMA_ADMIN[$tabel])) galat('Tabel tidak dikenal.');
    $urut = $tabel === 'blacklist' ? 'dibuat_pada DESC' : 'id';
    // users: jangan pernah kirim hash kata sandi ke klien
    $sql = $tabel === 'users'
        ? "SELECT id, nama, username, peran, email, aktif FROM users ORDER BY id"
        : "SELECT * FROM `$tabel` ORDER BY $urut";
    return ['ok' => true, 'tabel' => $tabel, 'kolom' => SKEMA_ADMIN[$tabel], 'baris' => db()->query($sql)->fetchAll()];
}

function aksiAdminSimpan(): array
{
    wajib_peran(['admin']);
    $in = masukan();
    $tabel = (string)($in['tabel'] ?? '');
    if (!isset(SKEMA_ADMIN[$tabel])) galat('Tabel tidak dikenal.');
    $id = (int)($in['id'] ?? 0);
    $isi = is_array($in['isi'] ?? null) ? $in['isi'] : [];

    // users: kata sandi ditangani terpisah (di-hash)
    $sandi = trim((string)($in['isi']['kata_sandi'] ?? ''));

    $bersih = [];
    foreach (SKEMA_ADMIN[$tabel] as $k) {
        if (array_key_exists($k, $isi)) {
            $val = trim((string)$isi[$k]);
            // biarkan kosong = tidak disimpan, supaya DEFAULT kolom dipakai
            if ($val !== '') $bersih[$k] = $val;
        }
    }
    if (!$bersih && $sandi === '') galat('Tidak ada data untuk disimpan.');

    if ($tabel === 'blacklist' && !preg_match('/^\d{16}$/', (string)($bersih['nik'] ?? ''))) {
        galat('NIK harus 16 digit angka.');
    }
    if ($tabel === 'users' && $sandi !== '') {
        $bersih['kata_sandi'] = password_hash($sandi, PASSWORD_DEFAULT);
    }
    if ($tabel === 'users' && $id === 0 && empty($bersih['kata_sandi'])) {
        galat('Kata sandi wajib diisi untuk pengguna baru.');
    }

    try {
        if ($id > 0) {
            $set = implode(', ', array_map(function ($k) { return "`$k` = ?"; }, array_keys($bersih)));
            $st = db()->prepare("UPDATE `$tabel` SET $set WHERE id = ?");
            $st->execute(array_merge(array_values($bersih), [$id]));
            catat_audit('admin_ubah', $tabel . ' #' . $id, $set);
        } else {
            if ($tabel === 'blacklist') {
                $bersih['dibuat_pada'] = date('Y-m-d H:i:s');
            }
            $kolom = implode(', ', array_map(function ($k) { return "`$k`"; }, array_keys($bersih)));
            $tanda = implode(', ', array_fill(0, count($bersih), '?'));
            db()->prepare("INSERT INTO `$tabel` ($kolom) VALUES ($tanda)")->execute(array_values($bersih));
            catat_audit('admin_tambah', $tabel, json_encode($bersih, JSON_UNESCAPED_UNICODE));
        }
    } catch (PDOException $e) {
        $kode = (int)($e->errorInfo[1] ?? 0);
        if ($kode === 1062) galat('Data duplikat: nama / NIK / username sudah dipakai.');
        if ($kode === 1048 || $kode === 1364) galat('Kolom wajib belum diisi.');
        throw $e;
    }
    return ['ok' => true];
}

function aksiAdminHapus(): array
{
    wajib_peran(['admin']);
    $in = masukan();
    $tabel = (string)($in['tabel'] ?? '');
    $id = (int)($in['id'] ?? 0);
    if (!isset(SKEMA_ADMIN[$tabel]) || $id === 0) galat('Data tidak valid.');
    try {
        db()->prepare("DELETE FROM `$tabel` WHERE id = ?")->execute([$id]);
    } catch (PDOException $e) {
        galat('Tidak dapat dihapus: data sudah dipakai kunjungan lain.');
    }
    catat_audit('admin_hapus', $tabel . ' #' . $id);
    return ['ok' => true];
}

/* Bab 7.3: pulihkan / tandai kartu dari panel admin */
function aksiKartuStatus(): array
{
    wajib_peran(['admin']);
    $in = masukan();
    $nomor = trim((string)($in['nomor'] ?? ''));
    $status = (string)($in['status'] ?? '');
    if (!preg_match('/^\d{2}$/', $nomor)) galat('Nomor kartu harus 2 digit.');
    if (!in_array($status, ['tersedia', 'hilang'], true)) galat('Status tidak valid.');

    db()->prepare("UPDATE id_cards SET status = ?, visit_aktif_id = NULL WHERE nomor = ?")->execute([$status, $nomor]);
    catat_audit('kartu_status', $nomor, $status);
    return ['ok' => true];
}

function aksiPengaturanSimpan(): array
{
    wajib_peran(['admin']);
    $in = masukan();
    $kunci = (string)($in['kunci'] ?? '');
    if (!in_array($kunci, KUNCI_SETTING, true)) galat('Kunci pengaturan tidak dikenal.');
    simpan_setting($kunci, trim((string)($in['nilai'] ?? '')));
    catat_audit('pengaturan_simpan', $kunci, (string)($in['nilai'] ?? ''));
    return ['ok' => true];
}

/* ------------------------------------------------------ Bab 7.6: laporan & audit */

function aksiLaporan(): array
{
    wajib_peran(['admin']);
    $dari = (string)($_GET['dari'] ?? date('Y-m-01'));
    $sampai = (string)($_GET['sampai'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) {
        galat('Format tanggal tidak valid.');
    }

    $st = db()->prepare(
        SQL_KUNJUNGAN . "
         WHERE DATE(v.jam_masuk) BETWEEN ? AND ? AND v.status <> 'ditolak'
         ORDER BY v.jam_masuk"
    );
    $st->execute([$dari, $sampai]);
    $baris = $st->fetchAll();

    $perKeperluan = [];
    $melebihi = 0;
    $perluDicek = 0;
    $masihDalam = 0;
    $totalMenit = 0; $adaDurasi = 0;
    foreach ($baris as &$b) {
        $b['nik'] = samar_nik((string)$b['nik']);
        $perKeperluan[$b['keperluan']] = ($perKeperluan[$b['keperluan']] ?? 0) + 1;
        if ($b['induction_status'] === 'Perlu dicek') $perluDicek++;
        $akhir = $b['jam_keluar'] ? strtotime($b['jam_keluar']) : time();
        $mnt = max(0, (int)round(($akhir - strtotime($b['jam_masuk'])) / 60));
        if (!$b['jam_keluar']) $masihDalam++;
        else { $totalMenit += $mnt; $adaDurasi++; }
        if ($mnt > (int)$b['batas_menit']) $melebihi++;
        $b['durasi_menit'] = $mnt;
    }

    $ditolak = (int)db()->query("SELECT COUNT(*) FROM visits WHERE status = 'ditolak'")->fetchColumn();
    if (isset($_GET['ekspor'])) catat_audit('ekspor_laporan', $dari . ' s.d. ' . $sampai, (string)$_GET['ekspor']);

    return [
        'ok' => true,
        'dari' => $dari, 'sampai' => $sampai,
        'rekap' => [
            'total'        => count($baris),
            'masih_dalam'  => $masihDalam,
            'melebihi'     => $melebihi,
            'perlu_dicek'  => $perluDicek,
            'ditolak'      => $ditolak,
            'rata_menit'   => $adaDurasi ? (int)round($totalMenit / $adaDurasi) : 0,
            'per_keperluan' => $perKeperluan,
        ],
        'baris' => $baris,
    ];
}

function aksiAudit(): array
{
    wajib_peran(['admin']);
    return ['ok' => true, 'baris' => db()->query(
        "SELECT pelaku, peran, aksi, objek, detail, ip, waktu FROM audit_logs ORDER BY waktu DESC LIMIT 200"
    )->fetchAll()];
}

function ambilVisit(string $id): ?array
{
    $st = db()->prepare(
        SQL_KUNJUNGAN . "
         WHERE v.id = ? AND v.status <> 'ditolak'"
    );
    $st->execute([$id]);
    $v = $st->fetch();
    return $v ?: null;
}

/* --------------------------------------------- data contoh (sekali saat kosong) */

function seedDemo(): void
{
    $pdo = db();
    if ((int)$pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn() > 0) return;

    // id + batas_menit keperluan dicari lewat nama, supaya aman walau id berbeda urutannya
    $ref = [];
    foreach ($pdo->query("SELECT id, nama, batas_menit FROM keperluan")->fetchAll() as $k) {
        $ref[$k['nama']] = [(int)$k['id'], (int)$k['batas_menit']];
    }

    $contoh = [
        // nik, nama, asal, alamat, keperluan, detail, menit_lalu, induction, petugas, keluar
        ['3271012301990001', 'Hendra Gunawan', 'PT Mitra Teknik', 'Bandung', 'Pekerjaan Kontraktor', null, 95, 'Selesai', 'Budi Santoso', false],
        ['3271012301990002', 'Siti Nurhaliza', 'PT Sumber Rejeki', 'Cikarang', 'Visitor', null, 35, 'Selesai', 'Rina Wati', false],
        ['3271012301990003', 'Rudi Hartono', 'CV Karya Abadi', 'Bekasi', 'Pekerjaan Kontraktor', 'Perbaikan conveyor line 2', 520, 'Perlu dicek', 'Pak Rudi', false],
        ['3271012301990004', 'Maya Anggraini', 'Dinas ESDM', 'Jakarta', 'Lainnya', 'Audit keselamatan lingkungan', 150, 'Belum', null, false],
        ['3271012301990005', 'Bayu Pratama', 'PT Logistik Nusantara', 'Tangerang', 'Visitor', null, 45, 'Selesai', 'Slamet Riyadi', false],
        ['3271012301990006', 'Aldi Nugraha', 'SMK Negeri 2', 'Cikarang', 'Kerja Praktik', date('Y-m-d', strtotime('+40 days')), 200, 'Berlaku s.d.', 'Rina Wati', false],
        ['3271012301990007', 'Lestari Widya', 'PT Konsultan HSE', 'Semarang', 'Lainnya', 'Inspeksi dokumen HSE', 275, 'Perlu dicek', 'Ibu Wati', true],
        ['3271012301990008', 'Yusuf Maulana', 'PT Sinar Baja', 'Karawang', 'Visitor', null, 520, 'Selesai', 'Slamet Riyadi', true],
    ];

    $pdo->beginTransaction();
    try {
        $insP = $pdo->prepare(
            "INSERT INTO visitors (id, nik, nama, asal, alamat, dibuat_pada) VALUES (?,?,?,?,?,?)"
        );
        $insV = $pdo->prepare(
            "INSERT INTO visits (id, visitor_id, keperluan_id, keperluan_detail, host_id, area_id, status,
                                 jam_masuk, jam_keluar, batas_menit, id_card, tanggal_selesai_kp, tanggal_kunjungan)
             VALUES (?,?,?,?,NULL,NULL,?,?,?,?,?,?,?)"
        );
        $insI = $pdo->prepare(
            "INSERT INTO inductions (visit_id, petugas_id, nama_diketik, status, berlaku_sampai, sumber, dikonfirmasi_pada)
             VALUES (?,?,?,?,?,?,?)"
        );
        $petugasId = ['Budi Santoso' => 1, 'Rina Wati' => 2, 'Slamet Riyadi' => 4];

        foreach ($contoh as $i => $c) {
            $visitorId = 'pseed' . ($i + 1);
            $id = 'seed' . ($i + 1);
            $kartu = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
            $masuk = date('Y-m-d H:i:s', time() - $c[6] * 60);
            $keluar = $c[9] ? date('Y-m-d H:i:s', time() - 10 * 60) : null;
            [$keperluanId, $batas] = $ref[$c[4]] ?? [1, 240];
            $status = $keluar ? 'keluar' : ($c[6] > $batas ? 'melebihi_waktu' : 'di_dalam');
            $kp = ($c[4] === 'Kerja Praktik' && $c[5]) ? $c[5] : null;

            $insP->execute([$visitorId, $c[0], $c[1], $c[2], $c[3], $masuk]);
            $insV->execute([$id, $visitorId, $keperluanId, $c[5], $status,
                            $masuk, $keluar, $batas, $kartu, $kp, substr($masuk, 0, 10)]);

            if ($c[7] === 'Selesai') {
                $insI->execute([$id, $petugasId[$c[8]] ?? null, $c[8], 'selesai', null, 'konfirmasi', $masuk]);
            } elseif ($c[7] === 'Perlu dicek') {
                $insI->execute([$id, null, $c[8], 'perlu_dicek', null, 'konfirmasi', $masuk]);
            } elseif ($c[7] === 'Berlaku s.d.') {
                $insI->execute([$id, null, 'otomatis: induction masih berlaku', 'selesai',
                                $c[5] ?: date('Y-m-d', strtotime('+40 days')), 'warisan', $masuk]);
            }

            if (!$keluar) {
                $pdo->prepare("UPDATE id_cards SET status = 'dipakai', visit_aktif_id = ?, terakhir_dipakai = ? WHERE nomor = ?")
                    ->execute([$id, $masuk, $kartu]);
            }
        }
        // satu kartu sengaja hilang untuk demo
        $pdo->exec("UPDATE id_cards SET status = 'hilang' WHERE nomor = '15'");
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
