<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

// Jawab Preflight Browser
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { 
    http_response_code(200); 
    exit(); 
}

// Koneksi Database Localhost (XAMPP)
$host = "sql306.infinityfree.com";
$user = "if0_43301020";
$pass = "C7Cs9Cac8wD";
$db   = "if0_43301020_ai_caregiver_patient_stroke";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) { 
    http_response_code(500);
    die(json_encode(["success" => false, "message" => "Koneksi DB Gagal"])); 
}

$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? '';

if ($action === 'register') {
    $nama = trim($data['nama'] ?? '');
    $password = password_hash($data['password'] ?? '', PASSWORD_DEFAULT);
    $q = trim($data['pertanyaan'] ?? '');
    $a = strtolower(trim($data['jawaban'] ?? ''));

    $cek = $conn->prepare("SELECT id FROM users WHERE nama = ?");
    $cek->bind_param("s", $nama);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Nama sudah terdaftar!"]);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO users (nama, password, role, pertanyaan_keamanan, jawaban_keamanan) VALUES (?, ?, 'caregiver', ?, ?)");
    $stmt->bind_param("ssss", $nama, $password, $q, $a);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Pendaftaran berhasil!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal mendaftar."]);
    }
} 
elseif ($action === 'login') {
    $nama = $data['nama'] ?? '';
    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE nama = ?");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if (password_verify($data['password'] ?? '', $row['password'])) {
            $user_id = $row['id'];
            $aksi = ($row['role'] === 'admin') ? 'Login sebagai Admin' : 'Login sebagai Caregiver';
            
            $log_stmt = $conn->prepare("INSERT INTO logs (user_id, aksi) VALUES (?, ?)");
            $log_stmt->bind_param("is", $user_id, $aksi);
            $log_stmt->execute();

            echo json_encode(["success" => true, "nama" => $nama, "role" => $row['role']]);
        } else {
            echo json_encode(["success" => false, "message" => "Password salah!"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Akun tidak ditemukan"]);
    }
}
elseif ($action === 'check_question') {
    $nama = $data['nama'] ?? '';
    $stmt = $conn->prepare("SELECT pertanyaan_keamanan FROM users WHERE nama = ?");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        echo json_encode(["success" => true, "pertanyaan" => $row['pertanyaan_keamanan']]);
    } else {
        echo json_encode(["success" => false, "message" => "Akun tidak ditemukan"]);
    }
} 
elseif ($action === 'reset_password') {
    $nama = $data['nama'] ?? '';
    $stmt = $conn->prepare("SELECT jawaban_keamanan FROM users WHERE nama = ?");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (strtolower(trim($row['jawaban_keamanan'])) === strtolower(trim($data['jawaban'] ?? ''))) {
            $newPass = password_hash($data['password_baru'] ?? '', PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE users SET password = ? WHERE nama = ?");
            $update->bind_param("ss", $newPass, $nama);
            $update->execute();
            echo json_encode(["success" => true, "message" => "Password diubah!"]);
        } else {
            echo json_encode(["success" => false, "message" => "Jawaban salah!"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Akun tidak ditemukan"]);
    }
}
elseif ($action === 'get_profile') {
    $nama = $data['nama'] ?? '';
    $stmt = $conn->prepare("SELECT * FROM users WHERE nama = ?");
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        unset($row['password']);
        unset($row['jawaban_keamanan']);
        echo json_encode(["success" => true, "user" => $row]);
    } else {
        echo json_encode(["success" => false, "message" => "Profil tidak ditemukan"]);
    }
}
elseif ($action === 'update_profile') {
    $namaLama = trim($data['nama_lama'] ?? '');
    $namaBaru = trim($data['nama_baru'] ?? '');
    $pertanyaan = trim($data['pertanyaan_keamanan'] ?? '');
    $jawaban = trim($data['jawaban_keamanan'] ?? '');
    $passwordBaru = $data['password_baru'] ?? '';

    if (strlen($namaBaru) < 3) {
        echo json_encode(["success" => false, "message" => "Nama minimal 3 karakter."]);
        exit;
    }

    // Cek apakah nama baru dipakai akun lain
    $cek = $conn->prepare("SELECT id FROM users WHERE nama = ? AND nama != ?");
    $cek->bind_param("ss", $namaBaru, $namaLama);
    $cek->execute();
    if ($cek->get_result()->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Nama tersebut sudah digunakan akun lain!"]);
        exit;
    }

    // Ambil ID user saat ini
    $getUser = $conn->prepare("SELECT id FROM users WHERE nama = ?");
    $getUser->bind_param("s", $namaLama);
    $getUser->execute();
    $userRow = $getUser->get_result()->fetch_assoc();

    if (!$userRow) {
        echo json_encode(["success" => false, "message" => "Akun tidak ditemukan."]);
        exit;
    }

    $userId = $userRow['id'];

    if (!empty($passwordBaru)) {
        $hashed = password_hash($passwordBaru, PASSWORD_DEFAULT);
        if (!empty($jawaban)) {
            $ans = strtolower(trim($jawaban));
            $upd = $conn->prepare("UPDATE users SET nama = ?, password = ?, pertanyaan_keamanan = ?, jawaban_keamanan = ? WHERE id = ?");
            $upd->bind_param("ssssi", $namaBaru, $hashed, $pertanyaan, $ans, $userId);
        } else {
            $upd = $conn->prepare("UPDATE users SET nama = ?, password = ?, pertanyaan_keamanan = ? WHERE id = ?");
            $upd->bind_param("sssi", $namaBaru, $hashed, $pertanyaan, $userId);
        }
    } else {
        if (!empty($jawaban)) {
            $ans = strtolower(trim($jawaban));
            $upd = $conn->prepare("UPDATE users SET nama = ?, pertanyaan_keamanan = ?, jawaban_keamanan = ? WHERE id = ?");
            $upd->bind_param("sssi", $namaBaru, $pertanyaan, $ans, $userId);
        } else {
            $upd = $conn->prepare("UPDATE users SET nama = ?, pertanyaan_keamanan = ? WHERE id = ?");
            $upd->bind_param("ssi", $namaBaru, $pertanyaan, $userId);
        }
    }

    if ($upd->execute()) {
        $log_stmt = $conn->prepare("INSERT INTO logs (user_id, aksi) VALUES (?, 'Memperbarui profil akun')");
        $log_stmt->bind_param("i", $userId);
        $log_stmt->execute();

        echo json_encode(["success" => true, "nama" => $namaBaru, "message" => "Profil berhasil diperbarui!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Gagal memperbarui profil."]);
    }
}
?>