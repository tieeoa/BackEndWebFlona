<?php

require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');

// Ambil konten tentang kami
$res = $conn->query("SELECT * FROM tentang_kami WHERE id = 1");
$data = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : [
    'hero_judul'     => 'Flona',
    'hero_deskripsi' => 'Platform edukasi flora dan fauna Indonesia yang hadir untuk mendekatkan masyarakat dengan kekayaan alam nusantara.',
    'visi'           => 'Menjadi platform edukasi flora dan fauna Indonesia terpercaya yang mendorong generasi muda untuk mencintai, memahami, dan aktif melestarikan keanekaragaman hayati nusantara.',
    'misi'           => 'Menyediakan informasi akurat, menarik, dan mudah dipahami tentang flora & fauna Indonesia; membangun komunitas peduli lingkungan; serta menghubungkan masyarakat dengan program-program konservasi nyata.',
    'cta_judul'      => 'Mari Bersama Lestarikan Alam Indonesia',
    'cta_deskripsi'  => 'Bergabunglah dengan ribuan pecinta flora dan fauna yang sudah peduli terhadap kelestarian alam nusantara.',
];

$data['stat_flora']   = (int)($conn->query("SELECT COUNT(*) c FROM flora")->fetch_assoc()['c']      ?? 0);
$data['stat_fauna']   = (int)($conn->query("SELECT COUNT(*) c FROM fauna")->fetch_assoc()['c']      ?? 0);
$data['stat_artikel'] = (int)($conn->query("SELECT COUNT(*) c FROM konservasi")->fetch_assoc()['c'] ?? 0);
$data['stat_user']    = (int)($conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c']      ?? 0);

// Hapus kolom yang tidak perlu dikirim ke publik
unset($data['id'], $data['updated_at']);

echo json_encode([
    'status' => 'success',
    'data'   => $data,
]);