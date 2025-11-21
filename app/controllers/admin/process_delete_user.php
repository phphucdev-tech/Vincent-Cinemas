<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../../config/config.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SESSION['role'] !== 'admin') {
    echo json_encode(["status"=>"error","msg"=>"Không có quyền thực hiện."]);
    exit;
}

$id = intval($_POST['id'] ?? 0);
if (!$id) {
    echo json_encode(["status"=>"error","msg"=>"Thiếu ID người dùng."]);
    exit;
}

$stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
$stmt->bind_param("i",$id);

if ($stmt->execute())
    echo json_encode(["status"=>"success","msg"=>"Người dùng đã được xóa thành công."]);
else
    echo json_encode(["status"=>"error","msg"=>"Không thể xóa người dùng."]);
?>
