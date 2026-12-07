<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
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

if ($method === 'GET') {
    $query = "SELECT logs.*, users.nama as nama_user FROM logs LEFT JOIN users ON logs.user_id = users.id ORDER BY logs.id DESC";
    $result = $conn->query($query);
    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    echo json_encode(["success" => true, "data" => $data]);
}

elseif ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    $user_id = (int)($input['user_id'] ?? 0);
    $aksi = trim($input['aksi'] ?? '');

    if ($aksi === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Aksi log wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO logs (user_id, aksi) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $aksi);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Log disimpan"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal simpan log"]);
    }
}
?>