<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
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

// 1. Ambil Data (GET)
if ($method === 'GET') {
    $result = $conn->query("SELECT * FROM master_data ORDER BY id DESC");
    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    echo json_encode(["success" => true, "data" => $data]);
}

// 2. Simpan Data Baru (POST)
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    $kategori = trim($input['kategori'] ?? '');
    $nama = trim($input['nama'] ?? '');
    $deskripsi = trim($input['deskripsi'] ?? '');

    $stmt = $conn->prepare("INSERT INTO master_data (kategori, nama, deskripsi) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $kategori, $nama, $deskripsi);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Data disimpan"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal simpan data"]);
    }
}

// 3. Hapus Data (DELETE)
elseif ($method === 'DELETE') {
    $input = json_decode(file_get_contents("php://input"), true);
    $id = $input['id'] ?? null;

    if (!$id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID data wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM master_data WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Data dihapus"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal hapus data"]);
    }
}
?>