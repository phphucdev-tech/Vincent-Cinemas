<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../app/config/config.php";
include __DIR__ . "/../app/views/layouts/admin_menu.php";

if ($_SESSION['role'] !== 'admin') exit("Không có quyền truy cập");

$action = $_GET['action'] ?? 'add';
$id = intval($_GET['id'] ?? 0);

$movie = [
  'movie_id'=>0, 'title'=>'', 'description'=>'', 'duration'=>'', 'genre'=>'',
  'start_date'=>'', 'end_date'=>'', 'release_date'=>'', 'poster_url'=>'',
  'ticket_price'=>'', 'status'=>'upcoming'
];

if ($action === 'edit' && $id > 0) {
  $stmt = $conn->prepare("SELECT * FROM movies WHERE movie_id=?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($res->num_rows) $movie = $res->fetch_assoc();
}

// Lấy danh sách thể loại
$genres = $conn->query("SELECT genre_id, name FROM genres ORDER BY name ASC");
?>



<link rel="stylesheet" href="../public/assets/css/admin.css">

<div class="admin-container">
  <div class="admin-header">
    <h1><?= $movie['movie_id'] ? 'Sửa thông tin phim' : 'Thêm phim mới' ?></h1>
  </div>

  <form method="post" action="app/controllers/admin/movies_controller.php" class="admin-form">
    <input type="hidden" name="movie_id" value="<?= $movie['movie_id'] ?>">

    <label>🎬 Tên phim</label>
    <input type="text" name="title" required value="<?= htmlspecialchars($movie['title']) ?>">

    <label>📝 Mô tả</label>
    <textarea name="description" rows="4"><?= htmlspecialchars($movie['description']) ?></textarea>

    <label>⏱ Thời lượng (phút)</label>
    <input type="number" name="duration" min="1" value="<?= $movie['duration'] ?>">

     <!-- ✅ COMBO BOX THỂ LOẠI -->
    <label>🎭 Thể loại</label>
    <select name="genre_id" required>
      <option value="">-- Chọn thể loại --</option>
      <?php while ($g = $genres->fetch_assoc()): ?>
        <option value="<?= $g['genre_id'] ?>" <?= ($movie['genre_id'] == $g['genre_id']) ? 'selected' : '' ?>>
          <?= htmlspecialchars($g['name']) ?>
        </option>
      <?php endwhile; ?>
    </select>

    <label>📅 Ngày bắt đầu chiếu</label>
    <input type="date" name="start_date" value="<?= $movie['start_date'] ?>">

    <label>📅 Ngày kết thúc chiếu</label>
    <input type="date" name="end_date" value="<?= $movie['end_date'] ?>">

    <label>📆 Ngày phát hành</label>
    <input type="date" name="release_date" value="<?= $movie['release_date'] ?>">

    <label>🖼 Ảnh poster (URL)</label>
    <input type="text" name="poster_url" value="<?= htmlspecialchars($movie['poster_url']) ?>" placeholder="https://...jpg">

    <label>💰 Giá vé (VNĐ)</label>
    <input type="number" step="1000" min="0" name="ticket_price" value="<?= $movie['ticket_price'] ?>">

    <label>⚡ Trạng thái</label>
    <select name="status">
      <option value="upcoming" <?= $movie['status']==='upcoming'?'selected':'' ?>>Sắp chiếu</option>
      <option value="active" <?= $movie['status']==='active'?'selected':'' ?>>Đang chiếu</option>
      <option value="expired" <?= $movie['status']==='expired'?'selected':'' ?>>Hết chiếu</option>
    </select>

    <div class="form-actions">
      <button type="submit" class="btn primary">💾 Lưu</button>
      <a href="index.php?p=admin_movies" class="btn ghost">Hủy</a>
    </div>
  </form>
</div>
