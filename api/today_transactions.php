<?php
// api/today_transactions.php
header('Content-Type: application/json; charset=utf-8');

$connect_path = __DIR__ . '/db/connect.php';
if (!file_exists($connect_path)) $connect_path = dirname(__DIR__) . '/db/connect.php';
if (!file_exists($connect_path)) { http_response_code(500); echo json_encode([]); exit; }
require_once $connect_path;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
  // Lấy giao dịch trong ngày hiện tại
  $sql = "
    SELECT 
      t.id,
      t.type,
      t.created_at,
      t.user_id,
      u.username AS user_username,
      t.note,
      t.status,
      t.approved_by,
      a.username AS approver_username,
      t.approved_at              -- <- QUAN TRỌNG
    FROM warehouse_transactions t
    LEFT JOIN users u ON u.id = t.user_id
    LEFT JOIN users a ON a.id = t.approved_by
    WHERE DATE(t.created_at) = CURDATE()
    ORDER BY t.created_at DESC
  ";
  $res = $conn->query($sql);
  echo json_encode($res->fetch_all(MYSQLI_ASSOC), JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  error_log('today_transactions.php: '.$e->getMessage());
  http_response_code(500);
  echo json_encode([]);
}
