<?php
header("Content-Type: application/json; charset=utf-8");
session_start();

/* ====================================================
   KONFIGURASI DATABASE
   ==================================================== */
$DB_HOST = 'localhost';
$DB_USER = "root";
$DB_PASS = ""; // kosongkan jika phpMyAdmin tanpa password
$DB_NAME = "parkir_db";
$DB_PORT = 3306;

try {
    $pdo = new PDO("mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8", $DB_USER, $DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    echo json_encode(["ok" => false, "error" => "Koneksi DB gagal: " . $e->getMessage()]);
    exit;
}

/* ====================================================
   FUNGSI UMUM UNTUK RESPONSE JSON
   ==================================================== */
function response($ok, $extra = []) {
    echo json_encode(array_merge(["ok" => $ok], $extra));
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

/* ====================================================
   REGISTER USER
   ==================================================== */
if ($action === 'register' && $method === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $role     = $_POST['role'] ?? '';

    if (!$username || !$password || !$nama || !$role) {
        response(false, ["error" => "Semua field wajib diisi"]);
    }

    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$username, $hashedPassword, $nama, $role]);
        response(true, ["message" => "User berhasil diregistrasi"]);
    } catch (Exception $e) {
        if ($e->getCode() == '23000' && strpos($e->getMessage(), '1062') !== false) {
            response(false, ["error" => "Username sudah digunakan."]);
        }
        response(false, ["error" => "Gagal menyimpan ke database."]);
    }
}

/* ====================================================
   LOGIN USER (KOMPATIBEL PASSWORD LAMA)
   ==================================================== */
if ($action === 'login' && $method === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        response(false, ["error" => "Username tidak ditemukan"]);
    }

    // kompatibilitas: password_verify atau plain text
    if (password_verify($password, $user['password']) || $password === $user['password']) {

        $_SESSION['user'] = [
            "user_id" => $user['user_id'],
            "username" => $user['username'],
            "nama_lengkap" => $user['nama_lengkap'],
            "role" => $user['role']
        ];

        // jika login dengan password plain text, update otomatis ke hash
        if ($password === $user['password']) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password=?, last_login=NOW() WHERE user_id=?")
                ->execute([$newHash, $user['user_id']]);
        } else {
            $pdo->prepare("UPDATE users SET last_login=NOW() WHERE user_id=?")
                ->execute([$user['user_id']]);
        }

        response(true, ["user" => $_SESSION['user']]);
    } else {
        response(false, ["error" => "Password salah"]);
    }
}

/* ====================================================
   HAPUS USER (KHUSUS ADMIN)
   ==================================================== */
if ($action === 'delete_user' && $method === 'POST') {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        response(false, ["error" => "Akses ditolak"]);
    }

    $userId = $_POST['user_id'] ?? 0;

    if ($userId == $_SESSION['user']['user_id']) {
        response(false, ["error" => "Anda tidak bisa menghapus akun Anda sendiri."]);
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        if ($stmt->rowCount() > 0) {
            response(true, ["message" => "Pengguna berhasil dihapus"]);
        } else {
            response(false, ["error" => "Pengguna tidak ditemukan"]);
        }
    } catch (Exception $e) {
        response(false, ["error" => "Gagal menghapus pengguna dari database."]);
    }
}

/* ====================================================
   LIST USERS
   ==================================================== */
if ($action === 'list_users') {
    $stmt = $pdo->query("SELECT user_id, username, nama_lengkap, role, DATE_FORMAT(created_at, '%d-%m-%Y %H:%i') as created_at FROM users ORDER BY created_at DESC");
    response(true, ["data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

/* ====================================================
   STATUS LOGIN
   ==================================================== */
if ($action === 'status') {
    if (!isset($_SESSION['user'])) response(false, ["error" => "Belum login"]);
    response(true, ["user" => $_SESSION['user']]);
}

/* ====================================================
   LOGOUT
   ==================================================== */
if ($action === 'logout') {
    session_destroy();
    response(true, ["message" => "Logout berhasil"]);
}

/* ====================================================
   PENGATURAN (SETTINGS)
   ==================================================== */
if ($action === 'get_settings') {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    response(true, ["settings" => $stmt->fetch(PDO::FETCH_ASSOC)]);
}

if ($action === 'update_tarif' && $method === 'POST') {
    $stmt = $pdo->prepare("UPDATE settings SET tarif_motor=?, tarif_mobil=? WHERE id=1");
    $stmt->execute([$_POST['tarif_motor'], $_POST['tarif_mobil']]);
    response(true);
}

if ($action === 'update_kapasitas' && $method === 'POST') {
    $stmt = $pdo->prepare("UPDATE settings SET kapasitas_motor=?, kapasitas_mobil=? WHERE id=1");
    $stmt->execute([$_POST['kapasitas_motor'], $_POST['kapasitas_mobil']]);
    response(true);
}

if ($action === 'update_info' && $method === 'POST') {
    $stmt = $pdo->prepare("UPDATE settings SET nama_sistem=?, deskripsi=? WHERE id=1");
    $stmt->execute([$_POST['nama_sistem'], $_POST['deskripsi']]);
    response(true);
}

if ($action === 'reset_data' && $method === 'POST') {
    $pdo->query("DELETE FROM tiket");
    response(true);
}

/* ====================================================
   DASHBOARD STATISTIK & LAPORAN
   ==================================================== */
if ($action === "dashboard_stats" || $action === "vehicle_stats") {
    $stmt = $pdo->query("
        SELECT 
            COUNT(CASE WHEN DATE(waktu_masuk) = CURDATE() THEN 1 END) as total_masuk,
            COUNT(CASE WHEN status = 'aktif' THEN 1 END) as total_aktif,
            COUNT(CASE WHEN DATE(waktu_keluar) = CURDATE() THEN 1 END) as total_keluar,
            COALESCE(SUM(CASE WHEN DATE(waktu_keluar) = CURDATE() THEN biaya ELSE 0 END), 0) as pendapatan_hari_ini
        FROM tiket
    ");
    response(true, $stmt->fetch(PDO::FETCH_ASSOC));
}

if ($action === "daily_report") {
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(waktu_masuk, '%d-%m-%Y') as tanggal,
               COUNT(*) as jumlah_masuk,
               SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as jumlah_keluar,
               COALESCE(SUM(biaya), 0) as pendapatan
        FROM tiket 
        GROUP BY DATE(waktu_masuk)
        ORDER BY DATE(waktu_masuk) DESC
        LIMIT 7
    ");
    response(true, ["data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === "monthly_report") {
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(waktu_masuk, '%M %Y') as bulan,
               COUNT(*) as total_masuk,
               SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as total_keluar,
               COALESCE(SUM(biaya), 0) as total_pendapatan
        FROM tiket 
        GROUP BY DATE_FORMAT(waktu_masuk, '%Y-%m')
        ORDER BY DATE_FORMAT(waktu_masuk, '%Y-%m') DESC
        LIMIT 6
    ");
    response(true, ["data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

/* ====================================================
   TIKET (AKTIF, SELESAI, BUAT, TUTUP)
   ==================================================== */
if ($action === "list_active") {
    $stmt = $pdo->query("
        SELECT tiket_id, plat_nomor, jenis, 
               DATE_FORMAT(waktu_masuk, '%d-%m-%Y %H:%i') as waktu_masuk,
               DATE_FORMAT(waktu_keluar, '%d-%m-%Y %H:%i') as waktu_keluar,
               status
        FROM tiket ORDER BY waktu_masuk DESC
    ");
    response(true, ["data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === "list_completed_tiket") {
    $stmt = $pdo->query("
        SELECT tiket_id, plat_nomor, jenis,
               DATE_FORMAT(waktu_masuk, '%d-%m-%Y %H:%i') as waktu_masuk,
               DATE_FORMAT(waktu_keluar, '%d-%m-%Y %H:%i') as waktu_keluar,
               biaya
        FROM tiket 
        WHERE status = 'selesai' AND DATE(waktu_keluar) = CURDATE()
        ORDER BY waktu_keluar DESC
    ");
    response(true, ["data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === "create_ticket" && $method === 'POST') {
    $plat  = trim($_POST['plat'] ?? '');
    $jenis = $_POST['jenis'] ?? '';

    if (!$plat || !in_array($jenis, ['motor', 'mobil'])) {
        response(false, ["error" => "Plat & jenis wajib diisi"]);
    }

    $stmt = $pdo->prepare("INSERT INTO tiket (plat_nomor, jenis, waktu_masuk, status) VALUES (?, ?, NOW(), 'aktif')");
    if ($stmt->execute([$plat, $jenis])) {
        response(true, ["tiket_id" => $pdo->lastInsertId()]);
    } else {
        response(false, ["error" => "Gagal membuat tiket"]);
    }
}

if ($action === "close_ticket" && $method === "POST") {
    $tiket_id = intval($_POST['tiket_id'] ?? 0);
    if ($tiket_id <= 0) response(false, ["error" => "ID tiket tidak valid"]);

    $stmt = $pdo->prepare("SELECT jenis, waktu_masuk FROM tiket WHERE tiket_id = ? AND status='aktif'");
    $stmt->execute([$tiket_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) response(false, ["error" => "Tiket tidak ditemukan atau sudah selesai"]);

    $waktu_masuk = new DateTime($row['waktu_masuk']);
    $waktu_keluar = new DateTime();
    $durasi = $waktu_masuk->diff($waktu_keluar);
    $jam = $durasi->h + ($durasi->days * 24);
    if ($durasi->i > 0 || $durasi->s > 0) $jam++;

    $tarif = $pdo->query("SELECT tarif_motor, tarif_mobil FROM settings WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    $tarif_motor = $tarif['tarif_motor'] ?? 2000;
    $tarif_mobil = $tarif['tarif_mobil'] ?? 5000;
    $biaya = ($row['jenis'] === 'motor')
        ? max($tarif_motor, $jam * $tarif_motor)
        : max($tarif_mobil, $jam * $tarif_mobil);

    $upd = $pdo->prepare("UPDATE tiket SET waktu_keluar = NOW(), biaya = ?, status='selesai' WHERE tiket_id = ?");
    if ($upd->execute([$biaya, $tiket_id])) {
        response(true, ["biaya" => "Rp " . number_format($biaya, 0, ',', '.')]);
    } else {
        response(false, ["error" => "Gagal update tiket"]);
    }
}

/* === DASHBOARD ADMIN - RINGKASAN DATA REAL === */
if (isset($_GET['action']) && $_GET['action'] === 'summary_today') {
    header("Content-Type: application/json; charset=utf-8");

    try {
        $today = date('Y-m-d');

        $kendaraan_masuk = $pdo->query("SELECT COUNT(*) FROM tiket WHERE DATE(waktu_masuk) = '$today'")->fetchColumn();
        $kendaraan_keluar = $pdo->query("SELECT COUNT(*) FROM tiket WHERE DATE(waktu_keluar) = '$today'")->fetchColumn();
        $pendapatan = $pdo->query("SELECT IFNULL(SUM(biaya),0) FROM tiket WHERE DATE(waktu_keluar) = '$today'")->fetchColumn();
        $total_user = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

        echo json_encode([
            "ok" => true,
            "kendaraan_masuk" => $kendaraan_masuk,
            "kendaraan_keluar" => $kendaraan_keluar,
            "pendapatan" => $pendapatan,
            "total_user" => $total_user
        ]);
    } catch (Exception $e) {
        echo json_encode(["ok" => false, "error" => $e->getMessage()]);
    }
    exit;
}

/* === DASHBOARD ADMIN - AKTIVITAS TERBARU === */
if (isset($_GET['action']) && $_GET['action'] === 'recent_activity') {
    header("Content-Type: application/json; charset=utf-8");

    try {
        $sql = "SELECT aktivitas, status, waktu FROM aktivitas_log ORDER BY waktu DESC LIMIT 10";
        $stmt = $pdo->query($sql);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(["ok" => true, "data" => $data]);
    } catch (Exception $e) {
        echo json_encode(["ok" => false, "error" => $e->getMessage()]);
    }
    exit;
}
if ($action === 'get_user') {
    if (!isset($_SESSION['user'])) {
        response(false, ["error" => "Belum login"]);
    }
    response(true, ["user" => $_SESSION['user']]);
}


/* ====================================================
   DEFAULT: AKSI TIDAK DIKENALI
   ==================================================== */
response(false, ["error" => "Aksi tidak dikenali atau metode salah"]);
?>
