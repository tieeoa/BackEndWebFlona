<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('user_session'); 
    session_start();
}
header('Content-Type: application/json');

require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Email dan password harus diisi']);
    exit;
}

$stmt = $conn->prepare("SELECT id, nama, email, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (password_verify($password, $row['password'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['user_nama'] = $row['nama'];
        $_SESSION['user_email'] = $row['email'];
        $_SESSION['role'] = $row['role'];
        
        echo json_encode([
            'status' => 'success',
            'message' => 'Login berhasil',
            'user' => [
                'id' => $row['id'],
                'nama' => $row['nama'],
                'email' => $row['email'],
                'role' => $row['role']
            ]
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Password salah']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Email tidak ditemukan']);
}
?>