<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . '/../config/config.php';
$conn->set_charset('utf8mb4');
header('Content-Type: application/json');

// Kiểm tra đăng nhập
$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
  http_response_code(401);
  echo json_encode(['error' => 'Bạn cần đăng nhập để đặt vé.']);
  exit;
}

// Chỉ cho phép POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['error' => 'Phương thức không hợp lệ.']);
  exit;
}

$showtime_id = intval($_POST['showtime_id'] ?? 0);
$seats       = trim($_POST['seats'] ?? '');
if (!$showtime_id || empty($seats)) {
  http_response_code(400);
  echo json_encode(['error' => 'Thiếu dữ liệu suất chiếu hoặc ghế.']);
  exit;
}

// Danh sách ghế
$seatArr = array_unique(array_filter(array_map('intval', explode(',', $seats))));
if (count($seatArr) == 0) {
  echo json_encode(['error' => 'Danh sách ghế không hợp lệ.']);
  exit;
}

// Giá vé cố định
$ticketPrice = 80000.00;
$inserted = [];
$failed   = [];

// Chuẩn bị câu lệnh insert vé
$insert = $conn->prepare("
  INSERT INTO tickets (showtime_id, seat_id, user_id, price, booked_at, channel, paid, status)
  VALUES (?, ?, ?, ?, NOW(), 'offline', 1, 'confirmed')
");

foreach ($seatArr as $seatId) {
  // Lấy thông tin ghế và kiểm tra thuộc phòng của suất
  $q = $conn->prepare("
    SELECT s.row_number, s.col_number
    FROM seats s
    JOIN showtimes sh ON s.room_id = sh.room_id
    WHERE s.seat_id=? AND sh.showtime_id=?
  ");
  $q->bind_param('ii', $seatId, $showtime_id);
  $q->execute();
  $seat = $q->get_result()->fetch_assoc();
  $q->close();
  if (!$seat) {
    $failed[] = $seatId;
    continue;
  }

  // Tránh trùng vé
  $check = $conn->prepare("
    SELECT 1 FROM tickets WHERE showtime_id=? AND seat_id=? AND status IN ('confirmed','paid')
  ");
  $check->bind_param('ii', $showtime_id, $seatId);
  $check->execute();
  $check->store_result();
  if ($check->num_rows > 0) {
    $failed[] = $seatId;
    $check->close();
    continue;
  }
  $check->close();

  // Ghi vé
  $insert->bind_param('iiid', $showtime_id, $seatId, $user_id, $ticketPrice);
  if ($insert->execute()) {
    $ticket_id = $conn->insert_id;

    // Sinh mã giao dịch hóa đơn
    $txn_id = "CASH" . time() . $seatId;
    $pay = $conn->prepare("
      INSERT INTO payments (ticket_id, method, amount, status, provider_txn_id, paid_at)
      VALUES (?, 'offline', ?, 'success', ?, NOW())
    ");
    $pay->bind_param('ids', $ticket_id, $ticketPrice, $txn_id);
    $pay->execute();
    $pay->close();

    $inserted[] = "H{$seat['row_number']}C{$seat['col_number']}";
  } else {
    $failed[] = $seatId;
  }
}
$insert->close();

if (empty($inserted)) {
  echo json_encode(['error' => 'Không có vé nào được ghi.']);
  exit;
}

// Lưu thông tin vé cuối vào session
$_SESSION['last_booking'] = [
  'showtime_id' => $showtime_id,
  'seats'       => $inserted,
  'total'       => count($inserted) * $ticketPrice,
  'method'      => 'offline'
];

// Trả JSON về cho AI chat
echo json_encode([
  'success' => true,
  'message' => 'Đặt vé thành công (Thanh toán tại quầy).',
  'seats'   => $inserted,
  'total'   => count($inserted) * $ticketPrice
]);
?>
