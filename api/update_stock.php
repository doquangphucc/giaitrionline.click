<?php
// api/update_stock.php
header('Content-Type: application/json; charset=utf-8');

// Tìm connect.php linh hoạt
$connect_path = __DIR__ . '/db/connect.php';
if (!file_exists($connect_path)) $connect_path = dirname(__DIR__) . '/db/connect.php';
if (!file_exists($connect_path)) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'Missing db/connect.php']); exit; }
require_once $connect_path;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Cấu hình
$AUTO_APPROVE_MANAGER = true;   // quản lý tạo phiếu sẽ auto-duyệt
$DEBUG = isset($_GET['debug']); // bật ?debug=1 để xem thông điệp lỗi chi tiết

try {
  // 1) Input
  $code     = trim($_POST['code'] ?? '');
  $qty      = (int)($_POST['qty'] ?? 0);
  $typeRaw  = strtolower(trim($_POST['type'] ?? ''));
  $username = trim($_POST['user'] ?? '');

  // Map 'nhap'/'xuat' -> 'in'/'out'
  $map = ['nhap'=>'in','xuat'=>'out','in'=>'in','out'=>'out'];
  $type = $map[$typeRaw] ?? null;

  if (!$code || $qty < 1 || !$type) {
    echo json_encode(['success'=>false,'message'=>'Dữ liệu không hợp lệ']); exit;
  }

  // 2) Lấy user + role
  $stmt = $conn->prepare("SELECT id, role FROM users WHERE username = ? LIMIT 1");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();
  if (!$user) { echo json_encode(['success'=>false,'message'=>'Tài khoản không tồn tại']); exit; }
  $user_id = (int)$user['id'];
  $role    = strtolower($user['role'] ?? '');

  // 3) Tìm sản phẩm
  $stmt = $conn->prepare("SELECT id FROM products WHERE code = ? LIMIT 1");
  $stmt->bind_param("s", $code);
  $stmt->execute();
  $p = $stmt->get_result()->fetch_assoc();
  if (!$p) { echo json_encode(['success'=>false,'message'=>'Mã hàng không tồn tại']); exit; }
  $product_id = (int)$p['id'];

  // 4) Bắt đầu transaction DB
  $conn->begin_transaction();

  // 4.1) Khóa (hoặc tạo) dòng tồn kho để cập nhật
  //     Dòng chưa tồn tại -> tạo với quantity=0 rồi SELECT ... FOR UPDATE
  $stmt = $conn->prepare("SELECT quantity FROM product_stock WHERE product_id = ? FOR UPDATE");
  $stmt->bind_param("i", $product_id);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();

  if (!$row) {
    $zero = 0;
    $ins = $conn->prepare("INSERT INTO product_stock (product_id, quantity) VALUES (?, ?)");
    $ins->bind_param("ii", $product_id, $zero);
    $ins->execute();
    // đọc lại để chắc chắn
    $stmt = $conn->prepare("SELECT quantity FROM product_stock WHERE product_id = ? FOR UPDATE");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
  }

  $currentQty = (int)$row['quantity'];

  // 4.2) Cập nhật tồn kho theo loại phiếu
  if ($type === 'in') {
    $newQty = $currentQty + $qty;
    $up = $conn->prepare("UPDATE product_stock SET quantity = ? WHERE product_id = ?");
    $up->bind_param("ii", $newQty, $product_id);
    $up->execute();
  } else { // out
    if ($currentQty < $qty) {
      $conn->rollback();
      echo json_encode(['success'=>false,'message'=>'Tồn kho không đủ']); exit;
    }
    $newQty = $currentQty - $qty;
    $up = $conn->prepare("UPDATE product_stock SET quantity = ? WHERE product_id = ?");
    $up->bind_param("ii", $newQty, $product_id);
    $up->execute();
  }

  // 4.3) Tạo phiếu trong warehouse_transactions
  $status      = ($AUTO_APPROVE_MANAGER && $role === 'quản lý') ? 'approved' : 'pending';
  $approved_by = ($status === 'approved') ? $user_id : null;

  if ($status === 'approved') {
    $stmt = $conn->prepare("
      INSERT INTO warehouse_transactions (type, created_at, user_id, note, status, approved_by, approved_at)
      VALUES (?, NOW(), ?, ?, 'approved', ?, NOW())
    ");
    $note = '';
    $stmt->bind_param("sisi", $type, $user_id, $note, $approved_by);
  } else {
    $stmt = $conn->prepare("
      INSERT INTO warehouse_transactions (type, created_at, user_id, note, status)
      VALUES (?, NOW(), ?, ?, 'pending')
    ");
    $note = '';
    $stmt->bind_param("sis", $type, $user_id, $note);
  }
  $stmt->execute();
  $transaction_id = $conn->insert_id;

  // 4.4) Ghi chi tiết phiếu
  $stmt = $conn->prepare("
    INSERT INTO warehouse_transaction_details (transaction_id, product_id, quantity)
    VALUES (?, ?, ?)
  ");
  $stmt->bind_param("iii", $transaction_id, $product_id, $qty);
  $stmt->execute();

  // 5) Commit
  $conn->commit();

  echo json_encode([
    'success' => true,
    'message' => ($type === 'in' ? 'Nhập kho thành công' : 'Xuất kho thành công'),
    'transaction_id' => $transaction_id,
    'new_stock' => $newQty
  ]);

} catch (Throwable $e) {
  try { $conn->rollback(); } catch(Throwable $ignore) {}
  error_log('update_stock.php: '.$e->getMessage());
  http_response_code(500);
  $payload = ['success'=>false,'message'=>'Lỗi máy chủ'];
  if ($DEBUG) $payload['debug'] = $e->getMessage();
  echo json_encode($payload);
}
