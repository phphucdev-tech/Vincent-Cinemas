<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require __DIR__ . "/../app/config/config.php";
if ($_SESSION['role'] !== 'admin') exit(header("Location: ../index.php?p=login"));

$id = intval($_GET['id'] ?? 0);
if ($id) {
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header("Location: users.php");
exit;
?>
