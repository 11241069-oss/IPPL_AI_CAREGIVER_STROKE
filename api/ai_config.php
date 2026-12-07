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

// 1. Ambil Prompt (GET)
if ($method === 'GET') {
    $result = $conn->query("SELECT system_prompt FROM ai_config LIMIT 1");
    if ($result && ($row = $result->fetch_assoc())) {
        echo json_encode(["success" => true, "prompt" => $row['system_prompt']]);
    } else {
        echo json_encode(["success" => false, "message" => "Prompt belum diatur."]);
    }
}

// 2. Simpan Prompt Baru (POST)
elseif ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    $prompt = $input['system_prompt'] ?? '';

    if (trim($prompt) === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "System prompt tidak boleh kosong."]);
        exit;
    }

    $cek = $conn->query("SELECT id FROM ai_config LIMIT 1");
    if ($cek && $cek->num_rows > 0) {
        $rowId = $cek->fetch_assoc();
        $idTarget = (int)$rowId['id'];
        $stmt = $conn->prepare("UPDATE ai_config SET system_prompt = ? WHERE id = ?");
        $stmt->bind_param("si", $prompt, $idTarget);
    } else {
        $stmt = $conn->prepare("INSERT INTO ai_config (system_prompt) VALUES (?)");
        $stmt->bind_param("s", $prompt);
    }

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Prompt berhasil disimpan!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal simpan prompt."]);
    }
}
?>