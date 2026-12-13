<?php
mysqli_report(MYSQLI_REPORT_OFF);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Koneksi Database InfinityFree
$host = "sql306.infinityfree.com";
$user = "if0_43301020";
$pass = "C7Cs9Cac8wD";
$db   = "if0_43301020_ai_caregiver_patient_stroke";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode([
        "success" => false,
        "message" => "Koneksi database gagal: " . $conn->connect_error
    ]));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';

    // 1. Statistik ringkasan untuk Dashboard Admin
    if ($action === 'stats') {
        $totalCaregivers = 0;
        $totalPatients = 0;
        $totalLogsToday = 0;

        $resCaregiver = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role IS NULL OR role != 'admin'");
        if ($resCaregiver && $row = $resCaregiver->fetch_assoc()) {
            $totalCaregivers = (int)$row['total'];
        }

        $resPatient = $conn->query("SELECT COUNT(*) AS total FROM patients");
        if ($resPatient && $row = $resPatient->fetch_assoc()) {
            $totalPatients = (int)$row['total'];
        }

        $resLogs = $conn->query("SELECT COUNT(*) AS total FROM logs WHERE DATE(waktu) = CURDATE() OR waktu LIKE CONCAT(DATE_FORMAT(CURDATE(), '%d/%m/%Y'), '%')");
        if ($resLogs && $row = $resLogs->fetch_assoc()) {
            $totalLogsToday = (int)$row['total'];
        }

        echo json_encode([
            "success" => true,
            "stats" => [
                "total_caregivers" => $totalCaregivers,
                "total_patients" => $totalPatients,
                "logs_today" => $totalLogsToday
            ]
        ]);
        exit();
    }

    // 2. Data semua user untuk halaman Kelola Caregiver
    $result = $conn->query("SELECT id, nama, role, pertanyaan_keamanan FROM users ORDER BY id DESC");
    $data = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    echo json_encode(["success" => true, "data" => $data]);
}

// Hapus user
elseif ($method === 'DELETE') {
    $input = json_decode(file_get_contents("php://input"), true);
    $id = $input['id'] ?? null;

    if (!$id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID user wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "User dihapus"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal hapus"]);
    }
}
?>