<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once '../db/connect.php';

// Lấy username từ query, POST, hoặc từ session (fallback)
$username = '';
if (isset($_GET['username'])) $username = trim($_GET['username']);
elseif (isset($_POST['username'])) $username = trim($_POST['username']);
elseif (isset($_SESSION['username'])) $username = trim($_SESSION['username']);

if ($username === '') {
    echo json_encode(['success' => false, 'message' => 'Missing username'], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $conn->prepare("SELECT id, username, fullname AS name, role FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();

if ($user) {
    echo json_encode(['success' => true, 'user' => $user], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(['success' => false, 'message' => 'User not found'], JSON_UNESCAPED_UNICODE);
}
