<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Koneksi Database Localhost (XAMPP)
$host = "127.0.0.1";
$user = "root";
$pass = "";
$db   = "ai_caregiver_baru";
$port = 3307;

$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["success" => false, "message" => "Koneksi Gagal"]));
}

$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';
$nama = trim($data['nama'] ?? '');

// 1. Cek Status VIP
if ($action === 'check') {
    if ($nama === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Nama user wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("SELECT is_premium FROM users WHERE nama = ?");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode(["success" => true, "is_premium" => $row['is_premium']]);
    } else {
        echo json_encode(["success" => false, "message" => "User tidak ditemukan"]);
    }
}

// 2. Simulasi Pembayaran / Upgrade VIP
elseif ($action === 'upgrade') {
    if ($nama === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Nama user wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("UPDATE users SET is_premium = 1 WHERE nama = ?");
    $stmt->bind_param("s", $nama);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Pembayaran Berhasil! Anda sekarang VIP."]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal upgrade VIP."]);
    }
}
?>