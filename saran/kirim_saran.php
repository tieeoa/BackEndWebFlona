<?php
session_name('user_session');  
session_start();
header('Content-Type: application/json');

require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Silakan login terlebih dahulu']);
    exit();
}

$user_id = $_SESSION['user_id'];
$email = $_POST['email'] ?? '';
$pesan = trim($_POST['pesan'] ?? '');
$agree = $_POST['agree'] ?? ($_POST['agree-comment'] ?? '');

// Validasi checkbox
if (!$agree || ($agree !== 'on' && $agree !== '1')) {
    echo json_encode(['status' => 'error', 'message' => 'Anda harus menyetujui komentar direkam']);
    exit();
}

if (empty($pesan)) {
    echo json_encode(['status' => 'error', 'message' => 'Pesan tidak boleh kosong']);
    exit();
}

// Upload gambar
$gambar = null;
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['gambar']['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Tipe file tidak didukung']);
        exit();
    }
    
    if ($_FILES['gambar']['size'] > 2 * 1024 * 1024) {
        echo json_encode(['status' => 'error', 'message' => 'Ukuran maksimal 2MB']);
        exit();
    }
    
    $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
    $filename = time() . '_' . uniqid() . '.' . $ext;
    $upload_path = __DIR__ . '/../../uploads/saran/';
    
    if (!is_dir($upload_path)) mkdir($upload_path, 0777, true);
    
    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path . $filename)) {
        $gambar = $filename;
    }
}

$stmt = $conn->prepare("INSERT INTO saran (user_id, email, pesan, gambar, created_at) VALUES (?, ?, ?, ?, NOW())");
$stmt->bind_param("isss", $user_id, $email, $pesan, $gambar);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Saran berhasil dikirim!']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan saran']);
}

$stmt->close();
?>