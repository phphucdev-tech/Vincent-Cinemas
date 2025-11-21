<?php
require __DIR__ . "/../../config/config.php";
$sql = "SELECT seat_id FROM seats WHERE room_id = ? AND row_number = ? AND col_number = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Lỗi prepare: " . $conn->error);
} else {
    echo "Câu lệnh hợp lệ ✅";
}
