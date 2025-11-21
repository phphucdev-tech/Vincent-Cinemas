<?php
require __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

// ===== NHẬN DỮ LIỆU TỪ WEB2M =====
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

// ===== KIỂM TRA DỮ LIỆU =====
if (!$data) {
    http_response_code(400);
    exit(json_encode(['error' => 'invalid JSON']));
}

// Web2M thường gửi các trường: description, amount, time, bank
$note    = trim($data['description'] ?? $data['note'] ?? '');
$amount  = floatval($data['amount'] ?? 0);
$bank    = $data['bank'] ?? 'unknown';
$txnTime = $data['time'] ?? date('Y-m-d H:i:s');

if (!$note || !$amount) {
    http_response_code(400);
    exit(json_encode(['error' => 'missing data']));
}

// ===== TRÍCH MÃ HÓA ĐƠN =====
if (!preg_match('/#(\d+)/', $note, $m)) {
    exit(json_encode(['message' => 'no invoice id']));
}
$ticket_id = intval($m[1]);

// ===== KIỂM TRA TRẠNG THÁI VÉ =====
$stmt = $conn->prepare("SELECT ticket_id, user_id, price, status FROM tickets WHERE ticket_id=?");
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$t = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$t) {
    exit(json_encode(['error' => 'ticket not found']));
}
if ($t['status'] === 'paid' || $t['status'] === 'confirmed') {
    exit(json_encode(['message' => 'already paid']));
}

// ===== CẬP NHẬT TRẠNG THÁI =====
$upd = $conn->prepare("UPDATE tickets SET paid=1, status='paid' WHERE ticket_id=?");
$upd->bind_param("i", $ticket_id);
$upd->execute();
$upd->close();

// ===== GHI BẢNG PAYMENTS =====
$txn_id = "WEB2M_" . time();
$p = $conn->prepare("
  INSERT INTO payments (ticket_id, method, amount, status, provider_txn_id, paid_at)
  VALUES (?, 'online', ?, 'success', ?, NOW())
");
$p->bind_param("ids", $ticket_id, $amount, $txn_id);
$p->execute();
$p->close();

// ===== GỬI MAIL XÁC NHẬN =====
$_POST['tickets'] = [$ticket_id];
$_POST['action'] = 'mark_paid';
include __DIR__ . '/admin_tickets_hook.php';

// ===== PHẢN HỒI VỀ WEB2M =====
echo json_encode([
  'ok' => true,
  'ticket_id' => $ticket_id,
  'amount' => $amount,
  'bank' => $bank,
  'time' => $txnTime
]);
?>
