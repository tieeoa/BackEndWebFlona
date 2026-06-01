<?php
session_name('user_session'); 
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';
require_once '../lib/PHPMailer/src/PHPMailer.php';
require_once '../lib/PHPMailer/src/SMTP.php';
require_once '../lib/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$data = json_decode(file_get_contents('php://input'), true);
$email = trim($data['email'] ?? '');

if (empty($email)) {
    echo json_encode(['status' => 'error', 'message' => 'Email harus diisi']);
    exit;
}

// Cek email ada di database
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Email tidak terdaftar']);
    exit;
}

$row = $result->fetch_assoc();
$userId = $row['id'];

// Buat token acak 6 karakter
$token = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

// Hapus token lama milik user ini
$stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();

// Simpan token baru, expired nyh 15 menit
$stmt = $conn->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
$stmt->bind_param("is", $userId, $token);

if (!$stmt->execute()) {
    echo json_encode(['status' => 'error', 'message' => 'Gagal membuat kode verifikasi']);
    exit;
}

// Kirim email via Gmail SMTP
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'wawaepep38@gmail.com';
    $mail->Password   = 'duelhdimqxtaundz';
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;
    $mail->CharSet    = 'UTF-8';

    $mail->setFrom('wawaepep38@gmail.com', 'Flona');
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->Subject = 'Kode Reset Password - Flona';
    $mail->Body    = "
        <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto;padding:30px;border:1px solid #eee;border-radius:12px;'>
            <h2 style='color:#2d2d2d;margin-bottom:8px;'>Reset Kata Sandi</h2>
            <p style='color:#666;'>Halo! Kami menerima permintaan reset kata sandi untuk akun Flona kamu.</p>
            <div style='background:#f5f5f5;border-radius:8px;padding:20px;text-align:center;margin:24px 0;'>
                <p style='color:#888;font-size:13px;margin-bottom:8px;'>Kode Verifikasi kamu:</p>
                <span style='font-size:32px;font-weight:bold;letter-spacing:8px;color:#2d2d2d;'>$token</span>
            </div>
            <p style='color:#888;font-size:13px;'>Kode berlaku selama <strong>15 menit</strong>.</p>
            <p style='color:#aaa;font-size:12px;margin-top:16px;'>Jika kamu tidak meminta reset password, abaikan email ini.</p>
            <hr style='border:none;border-top:1px solid #eee;margin:20px 0;'>
            <p style='color:#ccc;font-size:11px;text-align:center;'>Flona - Kekayaan Alam Indonesia</p>
        </div>
    ";

    $mail->send();
    echo json_encode(['status' => 'success', 'message' => 'Kode verifikasi telah dikirim ke email Anda']);

} catch (Exception $e) {
    // Hapus token kalau email gagal terkirim
    $stmt = $conn->prepare("DELETE FROM password_resets WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();

    echo json_encode(['status' => 'error', 'message' => 'Gagal mengirim email: ' . $mail->ErrorInfo]);
}
?>