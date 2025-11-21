<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../../config/config.php';
$conn->set_charset("utf8mb4");

require __DIR__ . '/../../../vendor/phpmailer/PHPMailer.php';
require __DIR__ . '/../../../vendor/phpmailer/SMTP.php';
require __DIR__ . '/../../../vendor/phpmailer/Exception.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['ticket_ids'])) {
    header("Location: ../../../admin/tickets.php?msg=invalid");
    exit;
}

$ids = array_map('intval', $_POST['ticket_ids']);
$in  = implode(',', $ids);

// ✅ Lấy thông tin tất cả vé được chọn
$sql = "
    SELECT 
        t.ticket_id, t.price, u.email, u.name,
        m.title, s.start_time, r.name AS room_name,
        st.row_number, st.col_number
    FROM tickets t
    JOIN users u ON t.user_id = u.user_id
    JOIN showtimes s ON t.showtime_id = s.showtime_id
    JOIN movies m ON s.movie_id = m.movie_id
    JOIN rooms r ON s.room_id = r.room_id
    JOIN seats st ON t.seat_id = st.seat_id
    WHERE t.ticket_id IN ($in)
    ORDER BY u.email, t.ticket_id
";
$result = $conn->query($sql);
if ($result->num_rows === 0) {
    header("Location: ../../../admin/tickets.php?msg=notfound");
    exit;
}

// ✅ Gom vé theo từng người dùng
$users = [];
while ($row = $result->fetch_assoc()) {
    $email = $row['email'];
    if (!isset($users[$email])) {
        $users[$email] = [
            'name'       => $row['name'],
            'title'      => $row['title'],
            'room'       => $row['room_name'],
            'start_time' => $row['start_time'],
            'tickets'    => [],
        ];
    }
    $rowChar = chr(64 + $row['row_number']); // 1 → A
    $users[$email]['tickets'][] = [
        'id'    => $row['ticket_id'],
        'seat'  => "{$rowChar}{$row['col_number']}",
        'price' => $row['price']
    ];
}

// ✅ Cập nhật trạng thái vé
$conn->query("UPDATE tickets SET paid=1, status='paid', price=0 WHERE ticket_id IN ($in)");

// ✅ Gửi mail cho từng người
foreach ($users as $email => $info) {

    $seatList = array_column($info['tickets'], 'seat');
    $seatText = implode(', ', $seatList);
    $totalOld = array_sum(array_column($info['tickets'], 'price'));
    $totalNew = 0;

    // ✅ Bảng duy nhất chứa nhiều vé
    $ticketTable = "";
    foreach ($info['tickets'] as $t) {
        $link = "https://localhost/VincentCinemas/public/ticket_detail.php?ticket_id={$t['id']}";
        $ticketTable .= "
        <tr>
            <td style='padding:10px;border-bottom:1px solid #eee;text-align:center;'>{$t['id']}</td>
            <td style='padding:10px;border-bottom:1px solid #eee;text-align:center;'>{$t['seat']}</td>
            <td style='padding:10px;border-bottom:1px solid #eee;text-align:center;'>
              <span style='text-decoration:line-through;color:#999;'>" . number_format($t['price']) . "₫</span>
              <b style='color:#2ecc71;'> 0₫</b>
            </td>
            <td style='padding:10px;border-bottom:1px solid #eee;text-align:center;'>
              <a href='{$link}' style='color:#e50914;text-decoration:none;'>Xem vé</a>
            </td>
        </tr>";
    }

    // ✅ Gửi mail
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'phuc.pham.vst@gmail.com';
        $mail->Password = 'fvde ashj zbgq ohtr';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';

        $mail->setFrom('phuc.pham.vst@gmail.com', 'VinCine Support');
        $mail->addAddress($email, $info['name']);
        $mail->isHTML(true);
        $mail->Subject = '🎬 Xác nhận thanh toán vé VinCine (' . count($info['tickets']) . ' vé)';

        // ✅ Email body đồng bộ với ticket_confirm.php
        $mail->Body = "
<!DOCTYPE html>
<html lang='vi'>
<head><meta charset='UTF-8'><title>Xác nhận vé VinCine</title></head>
<body style='margin:0;padding:0;background-color:#f4f4f4;font-family:Segoe UI,Arial,sans-serif;color:#333;'>
  <div style='max-width:600px;margin:30px auto;background:#fff;border-radius:10px;
              box-shadow:0 4px 10px rgba(0,0,0,0.1);overflow:hidden;'>
    <div style='background:linear-gradient(135deg,#e50914,#b20710);padding:20px;text-align:center;'>
      <h1 style='color:#fff;font-size:22px;margin:0;'>🎬 XÁC NHẬN VÉ ĐIỆN ẢNH - VINCINE</h1>
    </div>
    <div style='padding:30px;'>
      <h2 style='color:#d4af37;font-size:20px;margin-top:0;'>Xin chào <span style='color:#000;'>{$info['name']}</span>,</h2>
      <p>Cảm ơn bạn đã <strong style='color:#2ecc71;'>thanh toán thành công</strong> 
         cho <b style='color:#e50914'>" . count($info['tickets']) . " vé</b> phim <strong>{$info['title']}</strong>.</p>

      <div style='background:#fafafa;border-radius:8px;padding:15px 20px;margin:20px 0;border:1px solid #eee;'>
        <p><b>🕒 Suất chiếu:</b> " . date("d/m/Y H:i", strtotime($info['start_time'])) . "</p>
        <p><b>🏢 Phòng chiếu:</b> {$info['room']}</p>
        <p><b>💺 Ghế:</b> {$seatText}</p>
      </div>

      <h3 style='color:#d4af37;margin-bottom:10px;'>Chi tiết vé của bạn:</h3>
      <table style='width:100%;border-collapse:collapse;margin-bottom:20px;border:1px solid #ddd;'>
        <thead style='background:#f9f9f9;'>
          <tr>
            <th style='padding:10px;'>Mã vé</th>
            <th style='padding:10px;'>Ghế</th>
            <th style='padding:10px;'>Giá vé</th>
            <th style='padding:10px;'>Chi tiết</th>
          </tr>
        </thead>
        <tbody>{$ticketTable}</tbody>
      </table>

      <div style='text-align:right;margin-top:10px;'>
        <p><b>Tổng cộng:</b> 
           <span style='text-decoration:line-through;color:#999;'>" . number_format($totalOld) . "₫</span>
           <b style='color:#2ecc71;font-size:16px;'> 0₫</b>
        </p>
      </div>

      <p style='margin-top:20px;'>Cảm ơn bạn đã tin tưởng và sử dụng dịch vụ của <b>VinCine</b>! 🎞<br>
         Chúc bạn có một buổi xem phim thật vui vẻ ❤️</p>

      <div style='margin-top:25px;text-align:center;'>
        <a href='https://localhost/VincentCinemas/public/' 
           style='background:#e50914;color:#fff;text-decoration:none;padding:12px 24px;
                  border-radius:999px;font-weight:600;display:inline-block;'>
           Truy cập VinCine 🎟
        </a>
      </div>
    </div>
    <div style='background:#111;color:#ccc;font-size:12px;text-align:center;padding:12px 0;'>
      © 2025 VinCine. Email tự động, vui lòng không phản hồi.
    </div>
  </div>
</body>
</html>";

        $mail->send();
    } catch (Exception $e) {
        error_log("Mailer Error ({$email}): " . $mail->ErrorInfo);
    }
}

// ✅ Hoàn tất
echo "<script>alert('Đã gửi xác nhận thanh toán tới tất cả người dùng!');window.location='../../../admin/tickets.php';</script>";
exit;
