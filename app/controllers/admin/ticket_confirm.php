<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../../config/config.php';
require __DIR__ . '/../../../vendor/phpmailer/PHPMailer.php';
require __DIR__ . '/../../../vendor/phpmailer/SMTP.php';
require __DIR__ . '/../../../vendor/phpmailer/Exception.php';

$conn->set_charset("utf8mb4");

// === LẤY DANH SÁCH ID CẦN XỬ LÝ ===
$ids = [];
if (!empty($_POST['tickets'])) {
    foreach ($_POST['tickets'] as $tid) {
        if (is_numeric($tid)) $ids[] = (int)$tid;
    }
} elseif (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $ids[] = (int)$_GET['id'];
}

if (!$ids) {
    header("Location: ../../../index.php?p=admin_tickets&msg=invalid");
    exit;
}

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$valid = ['mark_paid','confirm','cancel'];
if (!in_array($action, $valid)) {
    header("Location: ../../../index.php?p=admin_tickets&msg=invalid_action");
    exit;
}

$in = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));

// === XỬ LÝ CẬP NHẬT TRẠNG THÁI ===
switch ($action) {
    case 'mark_paid':
        $stmt = $conn->prepare("UPDATE tickets SET paid=1,status='paid',price=0 WHERE ticket_id IN ($in)");
        break;
    case 'confirm':
        $stmt = $conn->prepare("UPDATE tickets SET status='confirmed' WHERE ticket_id IN ($in)");
        break;
    case 'cancel':
        $stmt = $conn->prepare("UPDATE tickets SET status='cancelled' WHERE ticket_id IN ($in)");
        break;
}
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$stmt->close();

// === GỬI MAIL CHO TỪNG VÉ ===
if ($action === 'mark_paid' || $action === 'confirm') {
    $sql = "
        SELECT t.ticket_id, t.price, u.email, u.name, m.title, s.start_time, st.row_number, st.col_number
        FROM tickets t
        JOIN users u ON t.user_id=u.user_id
        JOIN showtimes s ON t.showtime_id=s.showtime_id
        JOIN movies m ON s.movie_id=m.movie_id
        JOIN seats st ON t.seat_id=st.seat_id
        WHERE t.ticket_id IN ($in)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();

    $baseURL = (isset($_SERVER['HTTPS']) ? "https://" : "http://") . $_SERVER['HTTP_HOST'] . "/VincentCinemas";

    while ($t = $res->fetch_assoc()) {
        $ticketLink = $baseURL . "/public/ticket_detail.php?ticket_id=" . $t['ticket_id'];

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

            $mail->setFrom('phuc.pham.vst@gmail.com', 'VinCine Support');
            $mail->addAddress($t['email'], $t['name']);
            $mail->isHTML(true);
            $mail->Subject = "Xác nhận vé VinCine #" . $t['ticket_id'];
            $mail->Body = "
            <p>Xin chào {$t['name']}, vé phim <b>{$t['title']}</b> đã được xác nhận.<br>
            <b>Ghế:</b> H{$t['row_number']}C{$t['col_number']} - 
            <b>Suất:</b> " . date("d/m/Y H:i", strtotime($t['start_time'])) . "</p>
            <a href='$ticketLink'>Xem chi tiết vé</a>";

            $mail->send();
        } catch (Exception $e) {
            error_log("Mail fail: " . $mail->ErrorInfo);
        }
    }
}

header("Location: ../../../index.php?p=admin_tickets&msg=done");
exit;
