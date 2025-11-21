<?php
session_start();
require __DIR__ . '/config_vnpay.php';

// === Ghi log để kiểm tra dữ liệu nhận ===
@mkdir(__DIR__ . '/../../storage/logs', 0777, true);
file_put_contents(
  __DIR__ . '/../../storage/logs/vnpay_return_' . date('Ymd') . '.log',
  print_r($_GET, true) . "\n\n",
  FILE_APPEND
);

// === Kiểm tra checksum ===
$vnp_SecureHash = $_GET['vnp_SecureHash'] ?? '';
$inputData = [];
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) === 'vnp_') $inputData[$key] = $value;
}
unset($inputData['vnp_SecureHash']);
ksort($inputData);

$hashData   = urldecode(http_build_query($inputData, '', '&'));
$secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

header('Content-Type: text/html; charset=utf-8');
echo "<body style='font-family:system-ui;background:#111;color:#fff;text-align:center;padding-top:80px'>";

if ($secureHash === $vnp_SecureHash) {
    $response = $_GET['vnp_ResponseCode'] ?? '';
    if ($response === '00') {
        $_SESSION['vnp_order_status'] = 'success';
        echo "<h2 style='color:lime'>✅ Thanh toán thành công qua VNPAY!</h2>";
    } else {
        $_SESSION['vnp_order_status'] = 'fail';
        echo "<h2 style='color:red'>❌ Thanh toán thất bại. Mã lỗi: {$response}</h2>";
    }
} else {
    echo "<h2 style='color:orange'>⚠️ Sai chữ ký xác thực dữ liệu (Invalid SecureHash)</h2>";
}

echo "<p style='margin-top:40px'><a href='https://vincall.ct.ws/' style='color:#f5c518'>← Quay lại trang chủ</a></p>";
echo "</body>";
?>
