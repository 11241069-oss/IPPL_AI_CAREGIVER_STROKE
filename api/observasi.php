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
    die(json_encode(["success" => false, "message" => "Koneksi DB Gagal: " . $conn->connect_error]));
}

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents("php://input"), true);

// 1. Ambil Data (GET)
if ($method === 'GET') {
    $sql = "SELECT o.*, p.nama as nama_pasien FROM observations o 
            JOIN patients p ON o.patient_id = p.id 
            ORDER BY o.id DESC";
    $result = $conn->query($sql);
    $observations = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $observations[] = $row;
        }
    }
    echo json_encode(["success" => true, "data" => $observations]);

// 2. Simpan / Edit Data (POST)
} elseif ($method === 'POST') {
    $id = $data['id'] ?? null;
    $patient_id = (int)($data['patient_id'] ?? 0);
    $tanggal = $data['tanggal'] ?? '';
    $tekanan_darah = $data['tekanan_darah'] ?? '';
    $gula_darah = $data['gula_darah'] ?? '';
    $gejala_klinis = $data['gejala_klinis'] ?? '';
    $tingkat_perhatian = $data['tingkat_perhatian'] ?? '';
    $catatan = $data['catatan'] ?? '';

    if ($id) {
        // Kalau ada ID, berarti UPDATE (Edit)
        $stmt = $conn->prepare("UPDATE observations SET patient_id=?, tanggal=?, tekanan_darah=?, gula_darah=?, gejala_klinis=?, tingkat_perhatian=?, catatan=? WHERE id=?");
        $stmt->bind_param(
            "issssssi",
            $patient_id,
            $tanggal,
            $tekanan_darah,
            $gula_darah,
            $gejala_klinis,
            $tingkat_perhatian,
            $catatan,
            $id
        );
        $msg = "Observasi berhasil diupdate!";
    } else {
        // Kalau nggak ada ID, berarti INSERT (Tambah Baru)
        $stmt = $conn->prepare("INSERT INTO observations (patient_id, tanggal, tekanan_darah, gula_darah, gejala_klinis, tingkat_perhatian, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "issssss",
            $patient_id,
            $tanggal,
            $tekanan_darah,
            $gula_darah,
            $gejala_klinis,
            $tingkat_perhatian,
            $catatan
        );
        $msg = "Observasi berhasil disimpan!";
    }

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => $msg]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal memproses: " . $stmt->error]);
    }

// 3. Hapus Data (DELETE)
} elseif ($method === 'DELETE') {
    $id = $data['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "ID observasi wajib diisi"]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM observations WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Observasi berhasil dihapus"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal menghapus: " . $stmt->error]);
    }
}
?>