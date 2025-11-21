<?php
require __DIR__ . '/../../config/config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../../../admin/tickets.php?msg=invalid");
    exit;
}

$id = (int)$_GET['id'];
$sql = "UPDATE tickets SET paid=0, status='Đã hủy' WHERE ticket_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    header("Location: ../../../admin/tickets.php?msg=canceled");
} else {
    header("Location: ../../../admin/tickets.php?msg=error");
}
exit;
?>
