<?php
header("Content-Type: application/json");
session_start();
require_once "../db/connect.php";

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (!$username || !$password) {
    echo json_encode(["success" => false, "message" => "Thiếu thông tin"]);
    exit;
}

// TODO: dùng password_hash/password_verify ở bản production
$password = md5($password);

$sql = "SELECT id, username, fullname AS name, role 
        FROM users WHERE username=? AND password=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $username, $password);
$stmt->execute();
$res = $stmt->get_result();

if ($user = $res->fetch_assoc()) {
    // Lưu session (nếu bạn muốn dùng session)
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['name']     = $user['name'];
    $_SESSION['role']     = $user['role'];

    echo json_encode(["success" => true, "message" => "Đăng nhập thành công", "user" => $user]);
} else {
    echo json_encode(["success" => false, "message" => "Sai tài khoản hoặc mật khẩu"]);
}
