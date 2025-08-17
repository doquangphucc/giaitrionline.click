<?php
// db/connect.php

$host = "localhost";
$db   = "xuatnhapkho";
$user = "xuatnhapkho";
$pass = "12345678";

// Ném exception khi có lỗi MySQLi (để các API catch được)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Kết nối
    $conn = new mysqli($host, $user, $pass, $db);

    // Mã hóa ký tự: UTF-8 đầy đủ
    $conn->set_charset('utf8mb4');

    // Ấn định múi giờ VN cho PHP & phiên MySQL
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    $conn->query("SET time_zone = '+07:00'");

    // (Tùy chọn) siết chặt SQL mode để dữ liệu nhất quán hơn
    // $conn->query("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");

} catch (Throwable $e) {
    // Nếu cần log chi tiết:
    error_log('DB connect error: ' . $e->getMessage());
    http_response_code(500);
    exit('Kết nối CSDL thất bại.');
}
