<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/../app/config/config.php";
if ($_SESSION['role'] !== 'admin') exit(header("Location:index.php?p=login"));

$action = $_GET['action'] ?? 'add';
$id = intval($_GET['id'] ?? 0);
$user = ['name'=>'','email'=>'','role'=>'user'];

if ($action === 'edit' && $id) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title><?= $action === 'edit' ? 'Sửa người dùng' : 'Thêm người dùng' ?></title>
<link rel="stylesheet" href="public/assets/css/admin.css">
</head>
<body>
<div class="form-box">
  <h2><?= $action === 'edit' ? '✏️ Sửa người dùng' : '➕ Thêm người dùng' ?></h2>
  <form method="POST" action="index.php?p=svu">
    <input type="hidden" name="action" value="<?= $action ?>">
    <input type="hidden" name="user_id" value="<?= $id ?>">

    <label>Họ tên:</label>
    <input type="text" name="name" required value="<?= htmlspecialchars($user['name']) ?>">

    <label>Email:</label>
    <input type="email" name="email" required value="<?= htmlspecialchars($user['email']) ?>">

    <?php if ($action === 'add'): ?>
    <label>Mật khẩu:</label>
    <input type="password" name="password" required>
    <?php endif; ?>

    <label>Quyền:</label>
    <select name="role" required>
      <option value="user" <?= $user['role']==='user'?'selected':'' ?>>User</option>
      <option value="admin" <?= $user['role']==='admin'?'selected':'' ?>>Admin</option>
    </select>

    <button type="submit">💾 Lưu</button>
  </form>
</div>
</body>
</html>
