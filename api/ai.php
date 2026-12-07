<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Muat file secret.php lokal jika tersedia (diabaikan oleh Git)
if (file_exists(__DIR__ . '/secret.php')) {
    require_once __DIR__ . '/secret.php';
}

// Ambil API Key dari Environment Variable atau konstanta GROQ_API_KEY di secret.php
$api_key = getenv('GROQ_API_KEY');
if (!$api_key && defined('GROQ_API_KEY')) {
    $api_key = GROQ_API_KEY;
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
$user_message = trim($data['message'] ?? '');
$user_name = trim($data['nama'] ?? '');

if ($user_message === '') {
    echo json_encode(["success" => false, "message" => "Pesan kosong"]);
    exit;
}

// CEK STATUS VIP & LIMIT
$limit = 3;
$is_vip = false;
$today = date('Y-m-d');

if ($user_name !== '') {
    $stmt = $conn->prepare("SELECT is_premium FROM users WHERE nama = ?");
    $stmt->bind_param("s", $user_name);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $is_vip = ((int)$row['is_premium'] === 1);
    }
    $stmt->close();

    if (!$is_vip) {
        $stmt = $conn->prepare("SELECT jumlah FROM chat_limit WHERE nama = ? AND tanggal = ?");
        $stmt->bind_param("ss", $user_name, $today);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if ((int)$row['jumlah'] >= $limit) {
                echo json_encode([
                    "success" => false,
                    "message" => "Limit harian habis! Upgrade VIP untuk chat unlimited."
                ]);
                exit;
            }
        }
        $stmt->close();
    }
}

$prompt_query = $conn->query("SELECT system_prompt FROM ai_config LIMIT 1");
$system_prompt = "Kamu adalah Asisten AI untuk Caregiver Pasien Stroke.";
if ($prompt_query && ($row = $prompt_query->fetch_assoc())) {
    if (!empty($row['system_prompt'])) {
        $system_prompt = $row['system_prompt'];
    }
}

$post_data = [
    "model" => "openai/gpt-oss-20b",
    "messages" => [
        ["role" => "system", "content" => $system_prompt],
        ["role" => "user", "content" => $user_message]
    ],
    "temperature" => 0.5
];

$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n" .
                     "Authorization: Bearer " . $api_key . "\r\n",
        'method'  => 'POST',
        'content' => json_encode($post_data),
        'timeout' => 30,
        'ignore_errors' => true
    ]
];

$context  = stream_context_create($options);
$response = @file_get_contents("https://api.groq.com/openai/v1/chat/completions", false, $context);

if ($response === FALSE) {
    echo json_encode(["success" => false, "message" => "Gagal menghubungi Groq."]);
} else {
    $result = json_decode($response, true);

    if (isset($result['choices'][0]['message']['content'])) {
        if (!$is_vip && $user_name !== '') {
            $limitStmt = $conn->prepare(
                "INSERT INTO chat_limit (nama, tanggal, jumlah) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE jumlah = jumlah + 1"
            );
            $limitStmt->bind_param("ss", $user_name, $today);
            $limitStmt->execute();
            $limitStmt->close();
        }

        echo json_encode([
            "success" => true,
            "reply" => $result['choices'][0]['message']['content']
        ]);
    } else {
        $error_message = $result['error']['message'] ?? "Gagal mengambil respon.";
        echo json_encode(["success" => false, "message" => "Groq Error: " . $error_message]);
    }
}
?>