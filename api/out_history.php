<?php
header('Content-Type: application/json; charset=utf-8');

// Tìm file connect.php ở các vị trí khả dĩ
$connect_path = __DIR__ . '/db/connect.php';            // ./api/db/connect.php
if (!file_exists($connect_path)) {
  $connect_path = dirname(__DIR__) . '/db/connect.php'; // ./db/connect.php (ra ngoài thư mục api)
}
if (!file_exists($connect_path)) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'Missing db/connect.php']);
  exit;
}

require_once $connect_path;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
  // asc | desc (mặc định desc)
  $order = (isset($_GET['order']) && strtolower($_GET['order']) === 'asc') ? 'ASC' : 'DESC';

  $sql = "
    SELECT
      t.id,
      t.created_at,
      t.user_id,
      u.username AS user_username,
      t.status,
      t.approved_by,
      a.username AS approver_username,
      t.approved_at
    FROM warehouse_transactions t
    LEFT JOIN users u ON u.id = t.user_id
    LEFT JOIN users a ON a.id = t.approved_by
    WHERE t.type = 'out'
    ORDER BY t.created_at $order
  ";

  $res  = $conn->query($sql);
  $rows = $res->fetch_all(MYSQLI_ASSOC);

  echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  error_log('out_history.php: '.$e->getMessage());
  http_response_code(500);
  echo json_encode([]);
}
