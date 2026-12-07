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
    $sql = "SELECT j.*, p.nama as nama_pasien FROM journals j JOIN patients p ON j.patient_id = p.id ORDER BY j.id DESC";
    $result = $conn->query($sql);
    $arr = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $arr[] = $row;
        }
    }
    echo json_encode(["success" => true, "data" => $arr]);
} elseif ($method === 'POST') {
    $id = $data['id'] ?? null;
    $patient_id = (int)($data['patient_id'] ?? 0);
    $tanggal = $data['tanggal'] ?? '';
    $aktivitas = $data['aktivitas'] ?? '';
    $catatan = $data['catatan'] ?? '';

    if ($id) {
        $stmt = $conn->prepare("UPDATE journals SET patient_id=?, tanggal=?, aktivitas=?, catatan=? WHERE id=?");
        $stmt->bind_param("isssi", $patient_id, $tanggal, $aktivitas, $catatan, $id);
        $msg = "Jurnal diupdate!";
    } else {
        $stmt = $conn->prepare("INSERT INTO journals (patient_id, tanggal, aktivitas, catatan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $patient_id, $tanggal, $aktivitas, $catatan);
        $msg = "Jurnal disimpan!";
    }

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => $msg]);
    } else {
        echo json_encode(["success" => false, "message" => $stmt->error]);
    }
} elseif ($method === 'DELETE') {
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID jurnal wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM journals WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Dihapus"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal"]);
    }
}
?>