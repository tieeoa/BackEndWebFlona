<?php
session_name('user_session');  
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Belum login']);
    exit;
}

$stmt = $conn->prepare("SELECT id, email, pesan, gambar, created_at FROM saran WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

$saran = [];
while ($row = $result->fetch_assoc()) {
    $saran[] = $row;
}

echo json_encode(['status' => 'success', 'saran' => $saran]);
?>