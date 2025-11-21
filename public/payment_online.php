<?php
session_start();
require __DIR__ . "/../app/config/config.php";

$order = $_SESSION['pending_order'] ?? null;
if (!$order) die("Không có đơn hàng pending.");

// 🧠 Nếu thiếu danh sách ghế, tự động lấy lại từ CSDL
$seatLabels = $order['seat_labels'] ?? [];
if (empty($seatLabels) && !empty($order['seat_ids'])) {
    $seatIds = $order['seat_ids'];
    $in = implode(',', array_map('intval', $seatIds));
    $q = $conn->query("SELECT row_number, col_number FROM seats WHERE seat_id IN ($in)");
    while ($row = $q->fetch_assoc()) {
        $rowChar = chr(64 + $row['row_number']); // 1 -> A
        $seatLabels[] = $rowChar . $row['col_number'];
    }
}

// ===== COMBO =====
$combos = $order['combos'] ?? [];
$totalCombo = 0;
$comboTextParts = [];
if (!empty($combos)) {
    foreach ($combos as $c) {
        $name = $c['name'];
        $qty  = intval($c['qty']);
        $price = floatval($c['price']);
        $total = floatval($c['total']);
        $totalCombo += $total;
        $comboTextParts[] = "{$name} x{$qty}";
    }
}

// ===== GHẾ =====
$seatText = implode(', ', $seatLabels);
$ticketAmount = (int)($order['ticket_total'] ?? 0);
$amount = (int)($ticketAmount + $totalCombo);

// ===== MÃ HÓA ĐƠN =====
$orderCode = $order['order_code'] ?? ('#HD' . date('HisdmY'));

// ===== NỘI DUNG CHUYỂN KHOẢN =====
$description = "Thanh toán hóa đơn {$orderCode}";

// 🏦 Thông tin tài khoản
$account_name   = "PHAM HOANG PHUC";
$account_number = "0944649923";
$bank_code      = "970422"; // MBBank
$transaction_id = "VC" . time();

// 🌐 Gọi API VietQR
$clientId = "66d37c23-b685-4040-9eb9-99c18cb5e740";
$apiKey   = "2d0f9f86-bb19-40bf-ad25-020836ffe755";
$endpoint = "https://api.vietqr.io/v2/generate";

$body = [
    "accountNo"   => $account_number,
    "accountName" => $account_name,
    "acqId"       => $bank_code,
    "amount"      => $amount,
    "addInfo"     => $description,
    "template"    => "compact"
];

$ch = curl_init($endpoint);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "x-client-id: {$clientId}",
    "x-api-key: {$apiKey}"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpcode !== 200) die("Lỗi VietQR: {$response}");
$data = json_decode($response, true);
$qrDataUrl = $data['data']['qrDataURL'] ?? null;

// 🔒 Lưu session giao dịch
$_SESSION['bank_txn'] = [
    'transaction_id' => $transaction_id,
    'order_code'     => $orderCode,
    'order'          => $order
];
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>Thanh toán vé phim</title>
<style>
body{background:#0d0d0d;color:#f1f1f1;font-family:'Poppins',sans-serif;margin:0;}
.payment-page{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;}
.payment-card{max-width:520px;width:100%;background:#1b1b1b;border-radius:18px;padding:28px;text-align:center;box-shadow:0 10px 30px rgba(0,0,0,.6);}
h2{color:#f5c518;font-size:24px;margin-bottom:20px;}
.info-row{display:flex;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,.1);padding:10px 0;font-size:15px;}
.label{color:#aaa;} .amount{color:#f33;font-weight:700;}
.note{color:#ccc;font-style:italic;word-break:break-word;max-width:280px;text-align:right;}
.qr-box{margin:24px 0;} .qr-frame{display:inline-block;padding:16px;background:#fff;border-radius:12px;}
.qr-frame img{max-width:220px;display:block;}
.btn-confirm{margin-top:20px;width:100%;padding:12px;border:none;border-radius:999px;font-weight:700;background:#f33;color:#fff;font-size:16px;cursor:pointer;transition:.2s;}
.btn-confirm:hover{background:#c11;transform:translateY(-2px);}
</style>
</head>
<body>
<div class="payment-page">
  <div class="payment-card">
    <h2>Thanh toán chuyển khoản</h2>
    <div class="bank-info">
      <div class="info-row"><span class="label">Mã hóa đơn</span><span><?=$orderCode?></span></div>
      <div class="info-row"><span class="label">Người nhận</span><span><?=$account_name?></span></div>
      <div class="info-row"><span class="label">Số tài khoản</span><span><?=$account_number?></span></div>
      <div class="info-row"><span class="label">Ngân hàng</span><span><?=$bank_code?></span></div>
      <div class="info-row"><span class="label">Ghế</span><span><?=$seatText ?: 'Không rõ'?></span></div>

      <?php if (!empty($combos)): ?>
        <?php foreach($combos as $c): ?>
          <div class="info-row">
            <span class="label"><?= htmlspecialchars($c['name']) ?></span>
            <span><?= $c['qty'] ?> × <?= number_format($c['price']) ?>đ = <?= number_format($c['total']) ?>đ</span>
          </div>
        <?php endforeach; ?>
        <div class="info-row"><span class="label">Tổng combo</span><span><?= number_format($totalCombo) ?>đ</span></div>
      <?php endif; ?>

      <div class="info-row"><span class="label">Tổng tiền</span><span class="amount"><?=number_format($amount)?> VND</span></div>
      <div class="info-row"><span class="label">Nội dung CK</span><span class="note"><?=$description?></span></div>
    </div>

    <div class="qr-box">
      <?php if ($qrDataUrl): ?>
        <p>Quét mã QR để thanh toán</p>
        <div class="qr-frame"><img src="<?=htmlspecialchars($qrDataUrl)?>" alt="VietQR"></div>
      <?php else: ?><p>Lỗi tạo QR</p><?php endif; ?>
    </div>

    <form method="POST" action="../app/controllers/payment_callback.php">
      <input type="hidden" name="transaction_id" value="<?=htmlspecialchars($transaction_id)?>">
      <button type="submit" name="action" value="simulate_success" class="btn-confirm">Xác nhận đã chuyển khoản</button>
    </form>
  </div>
</div>
</body>
</html>
