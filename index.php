<?php
session_start();
ob_start();

// ==== Kiểm tra session hết hạn ====
if (isset($_SESSION['last_active'])) {
    if (time() - $_SESSION['last_active'] > 3600) {
        session_unset();
        session_destroy();
        header("Location: index.php?p=login&msg=session_expired");
        exit;
        
    }
}
$_SESSION['last_active'] = time();

// ==== Xác định trang và quyền ====
$page = $_GET['p'] ?? 'home';
$role = $_SESSION['role'] ?? 'guest';

// ==== Điều hướng quyền ====
if ($page !== 'logout') {
    if ($role === 'admin' && !str_starts_with($page, 'admin')) {
        header("Location: index.php?p=admin_dashboard");
        exit;
    }
    if ($role === 'user' && str_starts_with($page, 'admin')) {
        header("Location: index.php?p=home");
        exit;
    }
}

// ==== Nạp hàm main ====
require_once "app/controllers/main.php"; // phải chứa function main()
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>VinCine</title>
<link rel="icon" type="image/png" href="public/assets/icons/favicon.png">
<link rel="stylesheet" href="public/assets/css/style.css">
</head>

<body>
<?php
// Truyền biến $role vào loader (chỉ hiện với khách / user)
include "public/loading/loader.php";

// ==== Render trang ====
if (function_exists('main')) {
    $authPages = ["login", "rg", "fp", "otp", "reset"];

if (in_array($page, $authPages)) {
    // Trang LOGIN không có menu & footer
    main();
}
else if ($role === 'admin') {
    main();
}
else {
    include "app/views/layouts/menu.php";
    main();
    include "app/views/layouts/footer.php";
}
} else {
    echo "<p style='color:red;text-align:center'>⚠️ Lỗi: chưa định nghĩa hàm main() trong app/controllers/main.php</p>";
}
?>
</body>
</html>
