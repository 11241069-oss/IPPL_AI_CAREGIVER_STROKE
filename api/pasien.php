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
$data = json_decode(file_get_contents("php://input"), true);

if ($method === 'GET') {
    $result = $conn->query("SELECT * FROM patients ORDER BY id DESC");
    $patients = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $patients[] = $row;
        }
    }
    echo json_encode(["success" => true, "data" => $patients]);
} elseif ($method === 'POST') {
    $id = $data['id'] ?? null;
    $nama = trim($data['nama'] ?? '');
    $usia = (int)($data['usia'] ?? 0);
    $kondisi = trim($data['kondisi'] ?? '');
    $status = trim($data['status'] ?? '');

    if ($id) {
        $stmt = $conn->prepare("UPDATE patients SET nama=?, usia=?, kondisi=?, status=? WHERE id=?");
        $stmt->bind_param("sissi", $nama, $usia, $kondisi, $status, $id);
        $msg = "Pasien berhasil diupdate!";
    } else {
        $stmt = $conn->prepare("INSERT INTO patients (nama, usia, kondisi, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siss", $nama, $usia, $kondisi, $status);
        $msg = "Pasien berhasil ditambahkan!";
    }

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => $msg]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal: " . $stmt->error]);
    }
} elseif ($method === 'DELETE') {
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID pasien wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM patients WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Pasien dihapus"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal hapus"]);
    }
}
?>