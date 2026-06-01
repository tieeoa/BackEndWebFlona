<?php
session_name('user_session'); 
session_start();
header('Content-Type: application/json');

session_unset();
session_destroy();

echo json_encode(['status' => 'success', 'message' => 'Logout berhasil']);
?>