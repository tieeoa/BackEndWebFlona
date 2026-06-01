<?php
session_name('user_session');  
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Harap login terlebih dahulu']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$nilai = $data['nilai'] ?? 0;

if ($nilai < 1 || $nilai > 5) {
    echo json_encode(['status' => 'error', 'message' => 'Nilai rating harus 1-5']);
    exit;
}

// Cek apakah sudah pernah rating
$stmt = $conn->prepare("SELECT id FROM rating WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update
    $stmt = $conn->prepare("UPDATE rating SET nilai = ? WHERE user_id = ?");
    $stmt->bind_param("ii", $nilai, $_SESSION['user_id']);
} else {
    // Insert
    $stmt = $conn->prepare("INSERT INTO rating (user_id, nilai) VALUES (?, ?)");
    $stmt->bind_param("ii", $_SESSION['user_id'], $nilai);
}

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Rating berhasil disimpan']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan rating']);
}
?>