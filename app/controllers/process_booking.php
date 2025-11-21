<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/../config/config.php";
$conn->set_charset("utf8mb4");

require_once __DIR__ . '/../helpers/realtime.php';

/* ===== DEBUG & LOG ===== */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

@mkdir(__DIR__ . '/../storage/logs', 0777, true);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../storage/logs/booking_' . date('Ymd') . '.log');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit("Phương thức không hợp lệ");
    }

    $showtime_id = intval($_POST['showtime_id'] ?? 0);
    $seats       = trim($_POST['seats'] ?? '');
    $method      = $_POST['payment_method'] ?? 'cash';
    $user_id     = (int)($_SESSION['user_id'] ?? 0);

    if (!$showtime_id || !$seats || !$user_id) {
        throw new Exception("Thiếu dữ liệu cần thiết.");
    }

    // ===== COMBO TỪ SESSION =====
    $temp        = $_SESSION['temp_booking'] ?? [];
    $combos      = $temp['combos'] ?? [];
    $combo_total = (float)($temp['combo_total'] ?? 0);

    // ======================================================
    // LẤY GIÁ VÉ + DEBUG SQL
    // ======================================================
    $sqlPrice = "
        SELECT m.ticket_price 
        FROM movies m 
        JOIN showtimes s ON m.movie_id = s.movie_id 
        WHERE s.showtime_id = ?
    ";
    $stmtPrice = $conn->prepare($sqlPrice);
    if (!$stmtPrice) {
        throw new Exception("Lỗi prepare (stmtPrice): " . $conn->error . " | SQL: $sqlPrice");
    }

    $stmtPrice->bind_param("i", $showtime_id);
    $stmtPrice->execute();
    $stmtPrice->bind_result($ticketPrice);
    $stmtPrice->fetch();
    $stmtPrice->close();

    if (!$ticketPrice) $ticketPrice = 80000;

    // ===== GHẾ =====
    $seatArr = array_unique(array_filter(array_map('intval', explode(',', $seats))));
    if (empty($seatArr)) throw new Exception("Danh sách ghế trống.");

    $totalTicket = count($seatArr) * $ticketPrice;
    $totalAll    = $totalTicket + $combo_total;

    /* ======================================================
       THANH TOÁN TẠI QUẦY (OFFLINE)
    ====================================================== */
    if ($method === 'cash') {

        $conn->begin_transaction();

        // CHECK GHẾ
        $sqlCheck = "SELECT 1 FROM tickets WHERE showtime_id=? AND seat_id=? LIMIT 1";
        $qCheck = $conn->prepare($sqlCheck);
        if (!$qCheck) {
            throw new Exception("Lỗi prepare (qCheck): " . $conn->error . " | SQL: $sqlCheck");
        }

        // INSERT TICKET
        $sqlTicket = "
            INSERT INTO tickets (showtime_id, seat_id, user_id, channel, paid, status, price, booked_at)
            VALUES (?, ?, ?, 'offline', 1, 'confirmed', ?, NOW())
        ";
        $qInsertTicket = $conn->prepare($sqlTicket);
        if (!$qInsertTicket) {
            throw new Exception("Lỗi prepare (qInsertTicket): " . $conn->error . " | SQL: $sqlTicket");
        }

        // INSERT PAYMENT (LƯU Ý: KHÔNG CÓ user_id)
        $sqlPayment = "
            INSERT INTO payments (ticket_id, method, amount, status, provider_txn_id, paid_at)
            VALUES (?, 'offline', ?, 'success', ?, NOW())
        ";
        $qInsertPay = $conn->prepare($sqlPayment);
        if (!$qInsertPay) {
            throw new Exception("Lỗi prepare (qInsertPay): " . $conn->error . " | SQL: $sqlPayment");
        }

        foreach ($seatArr as $seatId) {

            // check ghế đã bán chưa
            $qCheck->bind_param("ii", $showtime_id, $seatId);
            $qCheck->execute();
            $qCheck->store_result();

            if ($qCheck->num_rows > 0) continue;

            // INSERT ticket
            $qInsertTicket->bind_param("iiid", $showtime_id, $seatId, $user_id, $ticketPrice);
            $qInsertTicket->execute();
            $ticket_id = $conn->insert_id;

            // PAYMENT offline
            $txn = "CASH" . date('YmdHis') . random_int(100, 999);
            $amount = $ticketPrice + ($combo_total > 0 ? ($combo_total / count($seatArr)) : 0);

            $qInsertPay->bind_param("ids", $ticket_id, $amount, $txn);
            $qInsertPay->execute();

            // REALTIME UPDATE
            try {
                pushRealtime("ticket_update", [
                    "ticket_id" => $ticket_id,
                    "status"    => "confirmed",
                    "amount"    => $amount
                ]);
            } catch (Throwable $rtEx) {
                error_log("[REALTIME ERROR] " . $rtEx->getMessage());
            }
        }

        $conn->commit();

        $qCheck->close();
        $qInsertTicket->close();
        $qInsertPay->close();

        unset($_SESSION['temp_booking']);

        // từ app/controllers → ../../public
        header("Location: ../../public/booking_success.php");
        exit;
    }

    /* ======================================================
       THANH TOÁN ONLINE (PENDING PAYMENT)
    ====================================================== */

    date_default_timezone_set('Asia/Ho_Chi_Minh');
    $orderCode = '#HD' . date('HisdmY') . sprintf('%03d', random_int(0, 999));

    $_SESSION['pending_order'] = [
        'showtime_id'  => $showtime_id,
        'seat_ids'     => $seatArr,
        'ticket_total' => $totalTicket,
        'combos'       => $combos,
        'combo_total'  => $combo_total,
        'total'        => $totalAll,
        'method'       => $method,
        'order_code'   => $orderCode
    ];

    // INSERT pending payment (KHÔNG có user_id)
    $sqlOnline = "
        INSERT INTO payments (ticket_id, method, amount, status, provider_txn_id, created_at)
        VALUES (NULL, 'online', ?, 'pending', ?, NOW())
    ";
    $stmt = $conn->prepare($sqlOnline);
    if (!$stmt) {
        throw new Exception("Lỗi prepare (stmt online): " . $conn->error . " | SQL: $sqlOnline");
    }

    $stmt->bind_param("ds", $totalAll, $orderCode);
    $stmt->execute();
    $stmt->close();

    // ===== VNPAY =====
    if ($method === 'vnpay') {
        require __DIR__ . '/vnpay/config_vnpay.php';

        $vnp_TxnRef    = ltrim($orderCode, '#');
        $vnp_OrderInfo = "Thanh toán đơn hàng $orderCode";
        $vnp_Amount    = $totalAll * 100;
        $vnp_IpAddr    = $_SERVER['REMOTE_ADDR'];
        $vnp_Locale    = "vn";

        $inputData = [
            "vnp_Version"    => "2.1.0",
            "vnp_Command"    => "pay",
            "vnp_TmnCode"    => $vnp_TmnCode,
            "vnp_Amount"     => $vnp_Amount,
            "vnp_CurrCode"   => "VND",
            "vnp_TxnRef"     => $vnp_TxnRef,
            "vnp_OrderInfo"  => $vnp_OrderInfo,
            "vnp_Locale"     => $vnp_Locale,
            "vnp_OrderType"  => "billpayment",
            "vnp_ReturnUrl"  => $vnp_Returnurl,
            "vnp_IpAddr"     => $vnp_IpAddr,
            "vnp_CreateDate" => date('YmdHis')
        ];

        ksort($inputData);
        $hashData       = urldecode(http_build_query($inputData));
        $vnp_SecureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);
        $vnp_Url        = $vnp_Url . "?" . http_build_query($inputData) . "&vnp_SecureHash=" . $vnp_SecureHash;

        header("Location: $vnp_Url");
        exit;
    }

    // các phương thức online khác (momo, zalopay, bank...) chuyển sang trang chờ
    header("Location: ../../public/payment_online.php");
    exit;

} catch (Throwable $e) {
    error_log("[BOOKING ERROR] " . $e->getMessage());
    http_response_code(500);
    echo "<!DOCTYPE html><meta charset='utf-8'>
    <body style='background:#111;color:#fff;font-family:monospace;padding:40px'>
      <h3 style='color:#f55'>LỖI XỬ LÝ BOOKING</h3>
      <p>" . htmlspecialchars($e->getMessage()) . "</p>
      <script>console.error(" . json_encode($e->getMessage()) . ");</script>
    </body>";
    exit;
}
?>
