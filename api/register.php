<?php
header("Content-Type: application/json");
require_once "../db/connect.php";

$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$fullname = $_POST['fullname'] ?? '';

if (!$username || !$password || !$fullname) {
    echo json_encode(["success" => false, "message" => "Thiếu thông tin"]);
    exit;
}

// Kiểm tra username tồn tại chưa
$stmt = $conn->prepare("SELECT id FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Tài khoản đã tồn tại"]);
    exit;
}

// Đăng ký user mới, mặc định là nhân viên
$role = "nhân viên";
// Lưu ý: Dùng password_hash ở bản thực tế
$passwordHash = md5($password);

$stmt = $conn->prepare("INSERT INTO users (username, password, fullname, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $username, $passwordHash, $fullname, $role);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Đăng ký thành công"]);
} else {
    echo json_encode(["success" => false, "message" => "Đăng ký thất bại"]);
}
