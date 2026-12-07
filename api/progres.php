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
    $sql = "SELECT pr.*, p.nama as nama_pasien FROM progress pr JOIN patients p ON pr.patient_id = p.id ORDER BY pr.id DESC";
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
    $skor = (int)($data['skor'] ?? 0);
    $catatan = $data['catatan'] ?? '';

    if ($id) {
        $stmt = $conn->prepare("UPDATE progress SET patient_id=?, tanggal=?, skor=?, catatan=? WHERE id=?");
        $stmt->bind_param("isisi", $patient_id, $tanggal, $skor, $catatan, $id);
        $msg = "Progres diupdate!";
    } else {
        $stmt = $conn->prepare("INSERT INTO progress (patient_id, tanggal, skor, catatan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isis", $patient_id, $tanggal, $skor, $catatan);
        $msg = "Progres disimpan!";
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
        echo json_encode(["success" => false, "message" => "ID progres wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM progress WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Dihapus"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal"]);
    }
}
?>