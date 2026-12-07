<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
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

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents("php://input"), true);

if ($method === 'GET') {
    $user_name = $_GET['user_name'] ?? '';
    $stmt = $conn->prepare("SELECT * FROM consultations WHERE user_name = ? ORDER BY id DESC");
    $stmt->bind_param("s", $user_name);
    $stmt->execute();
    $result = $stmt->get_result();
    $arr = [];
    while ($row = $result->fetch_assoc()) {
        $arr[] = $row;
    }
    echo json_encode(["success" => true, "data" => $arr]);
} elseif ($method === 'POST') {
    $user_name = $data['user_name'] ?? '';
    $patient_name = $data['patient_name'] ?? '';
    $tanggal = $data['tanggal'] ?? '';
    $jam = $data['jam'] ?? '';
    $keluhan = $data['keluhan'] ?? '';

    $stmt = $conn->prepare("INSERT INTO consultations (user_name, patient_name, tanggal, jam, keluhan) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $user_name, $patient_name, $tanggal, $jam, $keluhan);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Booking berhasil!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal booking."]);
    }
} elseif ($method === 'PUT') {
    // Logika UPDATE status jadi 'Selesai'
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID konsultasi wajib diisi."]);
        exit;
    }

    $stmt = $conn->prepare("UPDATE consultations SET status = 'Selesai' WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Konsultasi selesai!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal update."]);
    }
}
?>