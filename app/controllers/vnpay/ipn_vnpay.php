<?php
// IPN VNPAY → cập nhật trạng thái thanh toán vào DB
require __DIR__ . '/config_vnpay.php';
require __DIR__ . '/../../config/config.php';
$conn->set_charset('utf8mb4');

// ==== LOG ====
@mkdir(__DIR__ . '/../../storage/logs', 0777, true);
$log = __DIR__ . '/../../storage/logs/ipn_vnpay_' . date('Ymd') . '.log';
file_put_contents($log, "[".date('Y-m-d H:i:s')."] ".print_r($_GET,true)."\n", FILE_APPEND);

// ==== Lấy và kiểm tra chữ ký ====
$input = [];
foreach ($_GET as $k => $v) {
    if (substr($k,0,4)==='vnp_') $input[$k] = $v;
}
$vnp_SecureHash = $input['vnp_SecureHash'] ?? '';
unset($input['vnp_SecureHash']);
ksort($input);

$hashData = '';
foreach ($input as $k => $v) {
    if ($hashData !== '') $hashData .= '&';
    $hashData .= urlencode($k) . '=' . urlencode($v);
}
$calcHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

header('Content-Type: application/json');

if ($calcHash !== $vnp_SecureHash) {
    echo json_encode(['RspCode'=>'97','Message'=>'Invalid signature']);
    exit;
}

// ==== Map dữ liệu cần ====
$txnRef       = $_GET['vnp_TxnRef']        ?? '';  // bạn đã gửi ltrim('#') khi tạo link
$txnRefHash   = '#' . $txnRef;                      // phòng khi bạn đã lưu có '#'
$respCode     = $_GET['vnp_ResponseCode']  ?? '';
$bankTxnId    = $_GET['vnp_TransactionNo'] ?? null;

// ==== Cập nhật bảng payments ====
// Tìm theo provider_txn_id = vnp_TxnRef hoặc = '#vnp_TxnRef'
$stmt = $conn->prepare("
  SELECT payment_id, status FROM payments 
  WHERE provider_txn_id IN (?, ?) 
  ORDER BY payment_id DESC LIMIT 1
");
$stmt->bind_param("ss", $txnRef, $txnRefHash);
$stmt->execute();
$res = $stmt->get_result();
$pay = $res->fetch_assoc();
$stmt->close();

if (!$pay) {
    // Không tìm thấy giao dịch khởi tạo trước đó
    echo json_encode(['RspCode'=>'01','Message'=>'Order not found']);
    exit;
}

// Nếu đã cập nhật success trước đó thì trả OK để VNPAY không gọi lại
if ($pay['status'] === 'success') {
    echo json_encode(['RspCode'=>'00','Message'=>'Already confirmed']);
    exit;
}

if ($respCode === '00') {
    $stmt = $conn->prepare("
      UPDATE payments 
      SET status='success', bank_txn_id=?, paid_at=NOW()
      WHERE payment_id=?
    ");
    $stmt->bind_param("si", $bankTxnId, $pay['payment_id']);
    $stmt->execute();
    $stmt->close();

    // Ghi log
    file_put_contents($log, "OK: payment_id={$pay['payment_id']} set success\n", FILE_APPEND);
    echo json_encode(['RspCode'=>'00','Message'=>'Confirm Success']);
} else {
    $stmt = $conn->prepare("
      UPDATE payments 
      SET status='fail', bank_txn_id=COALESCE(?, bank_txn_id)
      WHERE payment_id=?
    ");
    $stmt->bind_param("si", $bankTxnId, $pay['payment_id']);
    $stmt->execute();
    $stmt->close();

    file_put_contents($log, "FAIL: payment_id={$pay['payment_id']} code={$respCode}\n", FILE_APPEND);
    echo json_encode(['RspCode'=>'00','Message'=>'Transaction Failed']);
}
