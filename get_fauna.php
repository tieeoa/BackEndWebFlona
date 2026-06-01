<?php
header('Content-Type: application/json');
require_once 'config/database.php';
$id = intval($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error'=>true]); exit; }
$stmt = $conn->prepare("SELECT * FROM fauna WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
echo json_encode($row ?: ['error'=>true]);