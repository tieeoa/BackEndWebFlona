<?php
session_name('user_session');  
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';

// Hitung rata-rata
$result = $conn->query("SELECT AVG(nilai) as rata_rata, COUNT(*) as total FROM rating");
$ratingData = $result->fetch_assoc();

$response = [
    'rata_rata' => round($ratingData['rata_rata'], 1),
    'total' => $ratingData['total'],
    'sudah_rating' => false,
    'rating_saya' => null
];

// Cek user sudah rating
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT nilai FROM rating WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $response['sudah_rating'] = true;
        $response['rating_saya'] = $row['nilai'];
    }
}

echo json_encode($response);
?>