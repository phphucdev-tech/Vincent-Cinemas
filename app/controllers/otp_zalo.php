<?php
session_start();

// ===== Lấy số điện thoại =====
$phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
if (!$phone) {
  die("Số điện thoại không hợp lệ.");
}

// ===== Sinh mã OTP =====
$otp = rand(100000, 999999);

// ===== Lưu OTP vào session (hiệu lực 5 phút) =====
$_SESSION['otp_code'] = $otp;
$_SESSION['otp_expire'] = time() + 300; // 5 phút
$_SESSION['otp_phone'] = $phone;

// ===== Cấu hình ZNS =====
$access_token = 'YOUR_ZNS_ACCESS_TOKEN';
$template_id  = 'YOUR_TEMPLATE_ID';
$service_id   = 'YOUR_SERVICE_ID';

// ===== Nội dung tin nhắn =====
$data = [
  "phone" => $phone,
  "template_id" => $template_id,
  "template_data" => [
    "otp_code" => $otp
  ],
  "tracking_id" => uniqid("otp_"),
  "mode" => "development" // bỏ khi chạy thật
];

// ===== Gửi OTP qua API ZNS =====
$ch = curl_init("https://business.openapi.zalo.me/message/template");
curl_setopt_array($ch, [
  CURLOPT_POST => true,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_HTTPHEADER => [
    "Content-Type: application/json",
    "access_token: $access_token"
  ],
  CURLOPT_POSTFIELDS => json_encode($data)
]);
$response = curl_exec($ch);
curl_close($ch);

// ===== Phản hồi từ API =====
$result = json_decode($response, true);

// ===== Chuyển hướng sang trang nhập OTP =====
if (isset($result['error']) && $result['error'] === 0) {
  // ✅ Gửi OTP thành công → sang verify
  header("Location: ../../verify_otp_zalo.php");
  exit;
} else {
  // ❌ Lỗi → hiển thị ra
  $err = $result['message'] ?? 'Không rõ lỗi từ API Zalo.';
  echo "<h3 style='color:red;text-align:center;margin-top:80px'>
        Gửi OTP thất bại.<br>$err</h3>";
}
?>
