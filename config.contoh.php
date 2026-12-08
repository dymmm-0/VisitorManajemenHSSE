<?php
/* =====================================================================
   Konfigurasi koneksi MySQL + sesi login — Visitor Management HSSE
   TEMPLATE: salin file ini menjadi config.php, lalu isi kredensial sesuai hosting.
   ===================================================================== */

/* --- Lokal (Laragon) --- */
$DB_HOST = '127.0.0.1';
$DB_NAMA = 'visitor_hsse';
$DB_USER = 'root';
$DB_PASS = '';

/* --- InfinityFree: ambil dari Client Area → MySQL Databases, lalu ganti di atas ---
$DB_HOST = 'sqlXXX.infinityfree.com';
$DB_NAMA = 'if0_xxxxx_visitor_hsse';
$DB_USER = 'if0_xxxxx';
$DB_PASS = 'GANTI_PASSWORD';
*/

date_default_timezone_set('Asia/Jakarta');   // jam_masuk/jam_keluar memakai waktu PHP

/* Bab 10: sesi login prototipe (cookie HttpOnly). Produksi: HTTPS + SameSite + MFA. */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    global $DB_HOST, $DB_NAMA, $DB_USER, $DB_PASS;

    $dsn = 'mysql:host=' . $DB_HOST . ';dbname=' . $DB_NAMA . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    // samakan zona waktu sesi MySQL dengan PHP supaya NOW() dan waktu PHP konsisten.
    // Beberapa hosting gratis menolak SET time_zone; aplikasi tetap jalan karena
    // semua waktu kunjungan diambil dari date() PHP (Asia/Jakarta), bukan NOW().
    try {
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (Throwable $e) {
        error_log('SET time_zone dilewati: ' . $e->getMessage());
    }
    return $pdo;
}

function balas(array $data, int $kode = 200): void
{
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function galat(string $pesan, int $kode = 400): void
{
    balas(['ok' => false, 'galat' => $pesan], $kode);
}

/* badan permintaan (JSON atau form) */
function masukan(): array
{
    $mentah = file_get_contents('php://input');
    $json = json_decode($mentah ?: '', true);
    if (is_array($json)) return $json;
    return $_POST ?: $_GET;
}

/* ------------------------------------------------------- Bab 4 & 10: peran */

function ip_client(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '');
}

function pengguna(): ?array
{
    $u = $_SESSION['pengguna'] ?? null;
    return is_array($u) ? $u : null;
}

function peran(): string
{
    $u = pengguna();
    return $u ? (string)$u['peran'] : 'publik';
}

/* hentikan permintaan bila peran tidak diizinkan */
function wajib_peran(array $boleh): void
{
    if (!in_array(peran(), $boleh, true)) {
        galat('Akses ditolak. Silakan masuk sesuai peran.', 403);
    }
}

/* ------------------------------------------------------------------ utils */

function ambil_setting(string $kunci, string $bawaan = ''): string
{
    $st = db()->prepare("SELECT nilai FROM pengaturan WHERE kunci = ?");
    $st->execute([$kunci]);
    $v = $st->fetchColumn();
    return $v === false ? $bawaan : (string)$v;
}

function simpan_setting(string $kunci, string $nilai): void
{
    db()->prepare("INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)")->execute([$kunci, $nilai]);
}

/* Bab 7.6: audit log semua aksi penting */
function catat_audit(string $aksi, string $objek = '', string $detail = ''): void
{
    $u = pengguna();
    try {
        db()->prepare("INSERT INTO audit_logs (pelaku, peran, aksi, objek, detail, ip, waktu)
                       VALUES (?,?,?,?,?,?,?)")
            ->execute([
                $u ? $u['nama'] : 'publik',
                peran(),
                $aksi,
                $objek,
                mb_substr($detail, 0, 255),
                ip_client(),
                date('Y-m-d H:i:s'),
            ]);
    } catch (Throwable $e) {
        error_log('audit gagal: ' . $e->getMessage());   // audit tidak boleh menggagalkan aksi
    }
}

/* Bab 7.6: catat notifikasi (simulasi WhatsApp) */
function catat_notif(string $visitId, string $penerima, string $jenis): void
{
    db()->prepare("INSERT INTO notifications (visit_id, penerima, kanal, jenis, status, dikirim_pada)
                   VALUES (?,?,?,?,?,?)")
        ->execute([$visitId ?: null, $penerima, 'whatsapp', $jenis, 'terkirim', date('Y-m-d H:i:s')]);
}

/* Bab 10: NIK disamarkan di tampilan; 4 digit terakhir saja */
function samar_nik(string $nik): string
{
    return '••••••••••••' . substr($nik, -4);
}
