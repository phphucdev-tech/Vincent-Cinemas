<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../../config/config.php";

if ($_SESSION['role'] !== 'admin') {
    header("Location:index.php?p=login");
    exit;
}

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);

// ===== XÓA PHIM =====
if ($action === 'delete' && $id > 0) {
    $stmt = $conn->prepare("DELETE FROM movies WHERE movie_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location:index.php?p=admin_movies&msg=deleted");
    exit;
}

// ===== THÊM HOẶC SỬA =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $price = floatval($_POST['ticket_price'] ?? 0);
    $status = trim($_POST['status'] ?? 'active');
    $movie_id = intval($_POST['movie_id'] ?? 0);

    if ($movie_id > 0) {
        $stmt = $conn->prepare("UPDATE movies SET title=?, genre=?, ticket_price=?, status=? WHERE movie_id=?");
        $stmt->bind_param("ssdsi", $title, $genre, $price, $status, $movie_id);
        $stmt->execute();
        header("Location:index.php?p=admin_movies&msg=updated");
    } else {
        $stmt = $conn->prepare("INSERT INTO movies (title, genre, ticket_price, status) VALUES (?,?,?,?)");
        $stmt->bind_param("ssds", $title, $genre, $price, $status);
        $stmt->execute();
        header("Location:index.php?p=admin_movies&msg=added");
    }
    exit;
}
?>
