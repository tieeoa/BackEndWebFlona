<?php
session_name('user_session'); 
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Belum login']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$nama = trim($data['nama'] ?? '');

if (empty($nama)) {
    echo json_encode(['status' => 'error', 'message' => 'Nama tidak boleh kosong']);
    exit;
}

$stmt = $conn->prepare("UPDATE users SET nama = ? WHERE id = ?");
$stmt->bind_param("si", $nama, $_SESSION['user_id']);

if ($stmt->execute()) {
    $_SESSION['user_nama'] = $nama;
    echo json_encode(['status' => 'success', 'message' => 'Profil berhasil diperbarui']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal memperbarui profil']);
}
?>