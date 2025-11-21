<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../../config/config.php";

if ($_SESSION['role'] !== 'admin') exit("Không có quyền truy cập");

// ===== XOÁ PHIM =====
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = intval($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM movies WHERE movie_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: ../../../index.php?p=admin_movies&msg=deleted");
    exit;
}

// ===== THÊM / SỬA PHIM =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['movie_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $duration = intval($_POST['duration'] ?? 0);
    $genre = trim($_POST['genre'] ?? '');
    $start_date = $_POST['start_date'] ?: null;
    $end_date = $_POST['end_date'] ?: null;
    $release_date = $_POST['release_date'] ?: null;
    $poster_url = trim($_POST['poster_url'] ?? '');
    $ticket_price = floatval($_POST['ticket_price'] ?? 0);
    $status = $_POST['status'] ?? 'upcoming';

    if ($id > 0) {
        // CẬP NHẬT
        $stmt = $conn->prepare("UPDATE movies 
            SET title=?, description=?, duration=?, genre=?, start_date=?, end_date=?, 
                release_date=?, poster_url=?, ticket_price=?, status=? WHERE movie_id=?");
        $stmt->bind_param(
            "ssisssssdsd",
            $title, $description, $duration, $genre,
            $start_date, $end_date, $release_date,
            $poster_url, $ticket_price, $status, $id
        );
        $stmt->execute();
        $msg = "updated";
    } else {
        // THÊM MỚI
        $stmt = $conn->prepare("INSERT INTO movies
            (title, description, duration, genre, start_date, end_date, release_date, poster_url, ticket_price, status)
            VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param(
            "ssisssssds",
            $title, $description, $duration, $genre,
            $start_date, $end_date, $release_date,
            $poster_url, $ticket_price, $status
        );
        $stmt->execute();
        $msg = "added";
    }

    header("Location: ../../../index.php?p=admin_movies&msg=$msg");
    exit;
}

header("Location: ../../../index.php?p=admin_movies");
exit;
?>
