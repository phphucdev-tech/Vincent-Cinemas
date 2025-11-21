<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json; charset=utf-8');

// Doanh thu 7 ngày gần nhất
$sql = "
  SELECT DATE(p.paid_at) AS date, SUM(p.amount) AS total
  FROM payments p
  WHERE p.status='success' AND p.paid_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
  GROUP BY DATE(p.paid_at)
  ORDER BY date ASC
";
$rs = $conn->query($sql);
$data = [];
while ($r = $rs->fetch_assoc()) {
  $data[] = [
    'date' => $r['date'],
    'total' => (float)$r['total']
  ];
}
echo json_encode($data);
