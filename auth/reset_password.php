<?php
session_name('user_session'); 
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$token    = strtoupper(trim($data['token'] ?? ''));
$password = $data['password'] ?? '';

if (empty($token) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Kode dan kata sandi harus diisi']);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Password minimal 6 karakter']);
    exit;
}

// Cek token valid dan belum expired
$stmt = $conn->prepare("SELECT user_id FROM password_resets WHERE token = ? AND expires_at > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Kode tidak valid atau sudah kadaluarsa']);
    exit;
}

$row = $result->fetch_assoc();
$userId = $row['user_id'];

// Update password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->bind_param("si", $hashedPassword, $userId);

if ($stmt->execute()) {
    // Hapus token agar tidak bisa dipakai lagi
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    echo json_encode(['status' => 'success', 'message' => 'Kata sandi berhasil diubah']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengubah kata sandi']);
}
?>