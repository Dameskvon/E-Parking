<?php
header("Content-Type: application/json; charset=utf-8");

// Koneksi Database
$host = "localhost";
$dbname = "parkir_db";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    echo json_encode(["ok" => false, "error" => "DB gagal: " . $e->getMessage()]);
    exit;
}

// Fungsi respon JSON
function response($ok, $extra = []) {
    echo json_encode(array_merge(["ok" => $ok], $extra));
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

/* ------------------- LIST ACTIVE ------------------- */
if ($action === "list_active") {
    $stmt = $pdo->prepare("SELECT 
        tiket_id, plat_nomor, jenis, 
        DATE_FORMAT(waktu_masuk, '%d-%m-%Y %H:%i') as waktu_masuk,
        DATE_FORMAT(waktu_keluar, '%d-%m-%Y %H:%i') as waktu_keluar,
        status
        FROM tiket ORDER BY waktu_masuk DESC");
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    response(true, ["data" => $data]);
}

/* ------------------- CLOSE TICKET ------------------- */
if ($action === "close_ticket" && $method === "POST") {
    $tiket_id = intval($_POST['tiket_id'] ?? 0);

    if ($tiket_id <= 0) {
        response(false, ["error" => "ID tiket tidak valid"]);
    }

    $stmt = $pdo->prepare("SELECT jenis, waktu_masuk FROM tiket WHERE tiket_id = ? AND status='aktif'");
    $stmt->execute([$tiket_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        response(false, ["error" => "Tiket tidak ditemukan atau sudah keluar"]);
    }

    // Hitung durasi
    $waktu_masuk = new DateTime($row['waktu_masuk']);
    $waktu_keluar = new DateTime();
    $durasi = $waktu_masuk->diff($waktu_keluar);
    $jam = $durasi->h + ($durasi->days * 24);
    if ($durasi->i > 0 || $durasi->s > 0) $jam++;

    // Tarif dari settings
    $tarif = $pdo->query("SELECT tarif_motor, tarif_mobil FROM settings WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    $tarif_motor = $tarif['tarif_motor'] ?? 2000;
    $tarif_mobil = $tarif['tarif_mobil'] ?? 5000;

    // Hitung biaya
    $biaya = ($row['jenis'] === 'motor') ? max($tarif_motor, $jam * $tarif_motor) : max($tarif_mobil, $jam * $tarif_mobil);

    // Update tiket
    $upd = $pdo->prepare("UPDATE tiket SET waktu_keluar = NOW(), biaya = ?, status='selesai' WHERE tiket_id=?");
    if ($upd->execute([$biaya, $tiket_id])) {
        response(true, ["biaya" => "Rp " . number_format($biaya, 0, ',', '.')]);
    } else {
        response(false, ["error" => "Gagal update tiket"]);
    }
}

/* ------------------- DEFAULT ------------------- */
response(false, ["error" => "Aksi tidak dikenali"]);
