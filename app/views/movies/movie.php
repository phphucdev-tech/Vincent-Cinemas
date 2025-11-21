<?php
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

require __DIR__ . "/../../config/config.php";
require __DIR__ . "/../../include/check_log.php";
require __DIR__ . "/../../include/activity_log.php";

/* ===============================
   LẤY ID PHIM & KIỂM TRA
================================= */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID phim không hợp lệ.");
}
$movie_id = intval($_GET['id']);

/* ===============================
   LẤY THÔNG TIN PHIM
================================= */
$stmt = $conn->prepare("SELECT * FROM movies WHERE movie_id = ?");
$stmt->bind_param("i", $movie_id);
$stmt->execute();
$movie = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$movie) die("Không tìm thấy phim.");

/* LƯU LỊCH SỬ HOẠT ĐỘNG */
if (isset($_SESSION['user_id'])) {
    log_activity(
        $conn,
        $_SESSION['user_id'],
        $_SESSION['role'] ?? 'user',
        "Xem chi tiết phim: {$movie['title']}",
        "movie_detail"
    );
}

/* ===============================
   LẤY SUẤT CHIẾU CÒN HIỆU LỰC
   (CHỈ LẤY SUẤT CHIẾU TRONG NGÀY HIỆN TẠI)
================================= */

$sqlShow = "
    SELECT s.showtime_id, s.start_time, s.end_time, r.name AS room_name
    FROM showtimes s
    JOIN rooms r ON s.room_id = r.room_id
    WHERE s.movie_id = ?
      AND s.status = 'active'
      AND DATE(s.start_time) = CURDATE()
    ORDER BY s.start_time ASC
";

$stmt2 = $conn->prepare($sqlShow);
$stmt2->bind_param("i", $movie_id);
$stmt2->execute();
$showtimes = $stmt2->get_result();
$stmt2->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($movie['title']) ?> - VinCine</title>
  <link rel="stylesheet" href="public/assets/css/style.css">
</head>

<body>

<!-- ============================
     THÔNG TIN PHIM
============================= -->
<div class="movie-detail container">
  <div class="poster">
    <img src="app/views/movies/<?= htmlspecialchars($movie['poster_url'] ?: 'default.png') ?>"
         alt="<?= htmlspecialchars($movie['title']) ?>">
  </div>

  <div class="info">
    <h1><?= htmlspecialchars($movie['title']) ?></h1>
    <p><strong>Thể loại:</strong> <?= htmlspecialchars($movie['genre']) ?></p>
    <p><strong>Thời lượng:</strong> <?= intval($movie['duration']) ?> phút</p>
    <p><strong>Khởi chiếu:</strong> <?= htmlspecialchars($movie['release_date']) ?></p>
    <div class="desc"><?= nl2br(htmlspecialchars($movie['description'])) ?></div>
  </div>
</div>


<!-- ============================
     LỊCH CHIẾU TRONG NGÀY
============================= -->
<div class="showtimes">
  <h2>🎬 Lịch chiếu hôm nay</h2>
  <div class="cinema-location">Vincent Cinemas Cần Thơ</div>

  <?php if ($showtimes->num_rows > 0): ?>
    <div class="schedule-grid">

      <?php while ($st = $showtimes->fetch_assoc()): ?>

        <?php
            $now   = time();
            $start = strtotime($st['start_time']);
            $can_book = ($now < $start + 600);  // cho đặt trước 10 phút
        ?>

        <div class="schedule-card">
          <p><strong><?= htmlspecialchars($st['room_name']) ?></strong></p>

          <?php if ($can_book): ?>
            <a href="index.php?p=bk&movie_id=<?= $movie_id ?>&showtime_id=<?= $st['showtime_id'] ?>"
               class="time-btn">
              <?= date("H:i", $start) ?> - <?= date("H:i", strtotime($st['end_time'])) ?>
            </a>

          <?php else: ?>
            <span class="time-btn" style="background:#555; cursor:not-allowed; opacity:.6;">
              <?= date("H:i", $start) ?> - <?= date("H:i", strtotime($st['end_time'])) ?> (Đã qua)
            </span>
          <?php endif; ?>

        </div>

      <?php endwhile; ?>

    </div>

  <?php else: ?>
    <p class="no-showtime">Hôm nay chưa có suất chiếu.</p>
  <?php endif; ?>
</div>


<!-- ============================
     KHỐI ĐÁNH GIÁ
============================= -->
<div class="showtimes" style="margin-top:40px;">
  <h2>⭐ Đánh giá phim</h2>
  <div class="cinema-location">Hãy chia sẻ cảm nhận của bạn</div>

  <div class="schedule-grid">
    <div class="schedule-card" style="flex:0 0 100%; text-align:center;">

      <?php $avg = number_format(round($movie['avg_rating'] ?? 0, 1), 1); ?>

      <div class="rating-display" style="margin-bottom:16px;">
        <div style="font-size:24px; color:var(--gold);"><?= $avg ?>/5</div>
        <div style="font-size:26px;">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <?= ($avg >= $i ? '★' : '☆') ?>
          <?php endfor; ?>
        </div>
      </div>

      <!-- FORM -->
      <form method="POST" action="app/controllers/ajax_rate.php" class="rating-form">
        <input type="hidden" name="movie_id" value="<?= $movie_id ?>">

        <div class="stars-input">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" id="star<?= $i ?>" name="stars" value="<?= $i ?>">
            <label for="star<?= $i ?>">★</label>
          <?php endfor; ?>
        </div>

        <button type="submit" class="btn primary" style="margin-top:10px;">Gửi đánh giá</button>
      </form>

    </div>
  </div>
</div>

</body>
</html>

<script>
/* Ping hoạt động */
setInterval(() => {
    fetch('app/api/ping_activity.php?pg=movie_detail', { method: 'POST' });
}, 15000);

window.addEventListener('beforeunload', () => {
    navigator.sendBeacon('app/api/leave_activity.php');
});
</script>
