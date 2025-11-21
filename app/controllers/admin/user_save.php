<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/../../config/config.php";

$action  = $_POST['action'] ?? '';
$user_id = intval($_POST['user_id'] ?? 0);
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$password= $_POST['password'] ?? '';
$role    = $_POST['role'] ?? 'user';

if ($name === '' || $email === '') {
    exit("<script>alert('Thiếu thông tin!'); history.back();</script>");
}

if ($action === 'add') {
    // Kiểm tra email trùng
    $check = $conn->prepare("SELECT user_id FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        exit("<script>alert('Email đã tồn tại!'); history.back();</script>");
    }

    // Hash mật khẩu
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->bind_param("ssss", $name, $email, $hash, $role);
    $stmt->execute();
    $stmt->close();

    header("Location: index.php?p=admin_users");

    exit;
}

if ($action === 'edit' && $user_id > 0) {
    $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=? WHERE user_id=?");
    $stmt->bind_param("sssi", $name, $email, $role, $user_id);
    $stmt->execute();
    $stmt->close();

   header("Location: index.php?p=admin_users");

    exit;
}

exit("<script>alert('Hành động không hợp lệ!'); history.back();</script>");
?>
