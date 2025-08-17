<?php
// api/approve_transaction.php
header('Content-Type: application/json; charset=utf-8');

// connect
$connect_path = __DIR__ . '/db/connect.php';
if (!file_exists($connect_path)) $connect_path = dirname(__DIR__) . '/db/connect.php';
if (!file_exists($connect_path)) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'Missing db/connect.php']); exit; }
require_once $connect_path;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
  $id       = (int)($_POST['id'] ?? 0);
  $approver = trim($_POST['approver'] ?? '');
  $role     = strtolower(trim($_POST['role'] ?? ''));

  if ($id <= 0 || $approver === '') { echo json_encode(['success'=>false,'message'=>'Thiếu dữ liệu']); exit; }

  // Lấy user_id người duyệt
  $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
  $stmt->bind_param("s", $approver);
  $stmt->execute();
  $uid = $stmt->get_result()->fetch_column();
  if (!$uid) { echo json_encode(['success'=>false,'message'=>'Người duyệt không hợp lệ']); exit; }

  // Cập nhật phiếu
  $stmt = $conn->prepare("
    UPDATE warehouse_transactions
    SET status = 'approved', approved_by = ?, approved_at = NOW()
    WHERE id = ? AND status <> 'approved'
  ");
  $stmt->bind_param("ii", $uid, $id);
  $stmt->execute();

  echo json_encode(['success'=>true,'message'=>'Đã duyệt']);

} catch (Throwable $e) {
  error_log('approve_transaction.php: '.$e->getMessage());
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>'Lỗi máy chủ']);
}
