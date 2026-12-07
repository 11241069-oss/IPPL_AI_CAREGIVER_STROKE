<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

// GANTI DENGAN SERVER KEY MIDTRANS KAMU
$server_key = "SB-Mid-server-kponTcworiWe22i9LCc5SKtQ";

$data = json_decode(file_get_contents("php://input"), true);
$order_id = "ORDER-" . time(); // ID unik berdasarkan waktu
$gross_amount = 50000; // Harga VIP

$nama = isset($data['nama']) ? $data['nama'] : 'Caregiver';
$email = isset($data['email']) ? $data['email'] : 'caregiver@example.com';

$transaction_data = [
    'transaction_details' => [
        'order_id' => $order_id,
        'gross_amount' => $gross_amount,
    ],
    'customer_details' => [
        'first_name' => $nama,
        'email' => $email,
    ]
];

$auth_string = base64_encode($server_key . ':');
$options = [
    'http' => [
        'header'  => "Content-Type: application/json\r\n" .
                     "Authorization: Basic " . $auth_string . "\r\n",
        'method'  => 'POST',
        'content' => json_encode($transaction_data),
        'ignore_errors' => true
    ]
];

$context  = stream_context_create($options);
$response = @file_get_contents("https://app.sandbox.midtrans.com/snap/v1/transactions", false, $context);

if ($response === FALSE) {
    echo json_encode(["success" => false, "message" => "Gagal menghubungi Midtrans."]);
} else {
    echo $response; // Kirim balik ke Vue
}
?>