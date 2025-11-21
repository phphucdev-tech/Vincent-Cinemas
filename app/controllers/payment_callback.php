<?php
session_start();
require __DIR__ . "/../config/config.php";
require_once __DIR__ . '/../helpers/realtime.php';

$conn->set_charset("utf8mb4");

// ===============================
// HÀM GET SEAT LABELS AN TOÀN
// ===============================
function getSeatLabels($conn, $seat_ids) {
    if (empty($seat_ids)) return [];

    $ids = implode(',', array_map('intval', $seat_ids));
    $sql = "SELECT seat_label FROM seats WHERE seat_id IN ($ids)";
    $rs = $conn->query($sql);

    if (!$rs) {
        error_log("[SEAT SQL ERROR] " . $conn->error . " | SQL: $sql");
        return [];
    }

    $labels = [];
    while ($row = $rs->fetch_assoc()) {
        $labels[] = $row['seat_label'];
    }
    return $labels;
}

// ===============================
// KIỂM TRA SESSION PENDING ORDER
// ===============================
$order = $_SESSION['pending_order'] ?? null;
if (!$order) die("Không có đơn hàng pending.");

if (($_POST['action'] ?? '') !== 'simulate_success') {
    die("Invalid payment callback");
}

$showtime_id = (int)$order['showtime_id'];
$seat_ids    = $order['seat_ids'] ?? [];
$user_id     = (int)($_SESSION['user_id'] ?? 0);
$total_all   = (int)$order['ticket_total'] + (int)$order['combo_total'];
$orderCode   = $order['order_code'];

$price_per_seat = count($seat_ids) ? round($total_all / count($seat_ids)) : 0;


// ===============================
// INSERT TICKETS
// ===============================
$sqlTicket = "
    INSERT INTO tickets (showtime_id, seat_id, user_id, channel, paid, status, price, booked_at)
    VALUES (?, ?, ?, 'online', 1, 'confirmed', ?, NOW())
";

$stmt = $conn->prepare($sqlTicket);

foreach ($seat_ids as $seat_id) {
    $seat_id = (int)$seat_id;

    $stmt->bind_param("iiid", $showtime_id, $seat_id, $user_id, $price_per_seat);
    $stmt->execute();

    $ticket_id = $conn->insert_id;

    // REALTIME CHO ADMIN DASHBOARD
    pushRealtime("ticket_update", [
        "ticket_id"   => $ticket_id,
        "status"      => "confirmed",
        "amount"      => $price_per_seat,
        "showtime_id" => $showtime_id
    ]);
}

$stmt->close();


// ===============================
// GHẾ BOOKED VĨNH VIỄN (CHO TRANG GHẾ)
// ===============================
pushRealtime("seat_booked_done", [
    "showtime_id" => $showtime_id,
    "seat_ids"    => $seat_ids
]);


// ===============================
// UPDATE PAYMENT
// ===============================
$st2 = $conn->prepare("UPDATE payments SET status='success', paid_at=NOW() WHERE provider_txn_id=?");
$st2->bind_param("s", $orderCode);
$st2->execute();
$st2->close();


// ===============================
// SAVE LAST BOOKING
// ===============================
$_SESSION['last_booking'] = [
    'showtime_id' => $showtime_id,
    'seat_labels' => getSeatLabels($conn, $seat_ids),
    'total'       => $total_all,
    'method'      => 'online'
];

unset($_SESSION['pending_order'], $_SESSION['bank_txn']);

header("Location: ../../public/booking_success.php");
exit;
?>
