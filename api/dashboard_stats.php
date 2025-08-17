<?php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
ini_set('log_errors', 1);
require_once "../db/connect.php";

try {
    // Đếm lượt nhập hôm nay
    $sql_in = "SELECT COUNT(*) AS cnt FROM warehouse_transactions 
               WHERE type='in' AND DATE(created_at)=CURDATE()";
    $res_in = $conn->query($sql_in);
    $row_in = $res_in->fetch_assoc();
    $inCount = (int)$row_in['cnt'];

    // Đếm lượt xuất hôm nay
    $sql_out = "SELECT COUNT(*) AS cnt FROM warehouse_transactions 
                WHERE type='out' AND DATE(created_at)=CURDATE()";
    $res_out = $conn->query($sql_out);
    $row_out = $res_out->fetch_assoc();
    $outCount = (int)$row_out['cnt'];

    // Tổng loại mã hàng
    $sql_prod = "SELECT COUNT(*) AS cnt FROM products";
    $res_prod = $conn->query($sql_prod);
    $row_prod = $res_prod->fetch_assoc();
    $totalProducts = (int)$row_prod['cnt'];

    echo json_encode([
        "inCount" => $inCount,
        "outCount" => $outCount,
        "totalProducts" => $totalProducts
    ], JSON_UNESCAPED_UNICODE);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["success"=>false, "message"=>"Server error"], JSON_UNESCAPED_UNICODE);
    exit;
}
