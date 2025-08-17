<?php
header("Content-Type: application/json");
require_once "../db/connect.php";

$sql = "
SELECT 
    p.id, p.code, p.name, p.type, p.color, p.description, p.unit, p.created_at,
    IFNULL(s.quantity, 0) as stock
FROM products p
LEFT JOIN product_stock s ON p.id = s.product_id
ORDER BY p.id ASC
";
$res = $conn->query($sql);

$rows = [];
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
echo json_encode($rows);
?>
