<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../../config/config.php";

if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
  header("Location: ../../../index.php?p=login");
  exit;
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
  header("Location:index.php?p=admin_users");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Xóa người dùng</title>
<link rel="stylesheet" href="../../../public/assets/css/style.css">
<style>
:root{--accent:#f5c518;--bg:#0b0b0f;--text:#eee;}
body{background:var(--bg);color:var(--text);font-family:'Poppins',sans-serif;margin:0;height:100vh;overflow:hidden;}
.confirm-wrapper{position:fixed;inset:0;display:flex;justify-content:center;align-items:center;background:rgba(0,0,0,.6);animation:fadeIn .4s ease;}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.box{background:rgba(25,25,30,.9);border:1px solid rgba(255,255,255,.05);border-radius:20px;padding:40px 60px;text-align:center;box-shadow:0 0 40px rgba(245,197,24,.15);backdrop-filter:blur(6px);animation:pop .3s ease;}
@keyframes pop{from{transform:scale(.85);opacity:0}to{transform:scale(1);opacity:1}}
h2{color:var(--accent);font-size:22px;margin-bottom:10px;}
p{color:#aaa;margin-bottom:30px;}
.actions{display:flex;justify-content:center;gap:18px;}
button{border:none;border-radius:999px;padding:12px 26px;cursor:pointer;font-weight:600;transition:.25s;}
.yes{background:var(--accent);color:#000;}
.no{background:#2b2f37;color:#fff;}
.yes:hover,.no:hover{transform:translateY(-3px);}
.spinner{width:60px;height:60px;border:4px solid rgba(255,255,255,.15);border-top-color:var(--accent);border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 25px;}
@keyframes spin{to{transform:rotate(360deg)}}
.checkmark,.errormark{width:90px;height:90px;border-radius:50%;display:none;stroke-width:3;stroke-miterlimit:10;margin:0 auto 12px;}
.checkmark{stroke:#4BB71B;}
.checkmark__circle{stroke-dasharray:166;stroke-dashoffset:166;stroke:#4BB71B;fill:none;animation:stroke .6s ease forwards;}
.checkmark__check{stroke-dasharray:48;stroke-dashoffset:48;stroke:#fff;fill:none;animation:stroke .3s ease .6s forwards;}
.errormark{stroke:#e74c3c;}
.errormark__circle{stroke-dasharray:166;stroke-dashoffset:166;stroke:#e74c3c;fill:none;animation:stroke .6s ease forwards;}
.errormark__cross{stroke-dasharray:48;stroke-dashoffset:48;stroke:#fff;fill:none;animation:stroke .3s ease .6s forwards;}
@keyframes stroke{100%{stroke-dashoffset:0}}
</style>
</head>
<body>
<div class="confirm-wrapper">
  <div class="box">
    <?php if (!isset($deleted)): ?>
      <h2>🗑️ Xóa người dùng?</h2>
      <p>Bạn có chắc muốn xóa người dùng này?<br>Hành động này không thể hoàn tác.</p>
      <form method="post">
        <div class="actions">
          <button type="submit" name="confirm" value="yes" class="yes">✅ Có, xóa</button>
          <button type="button" class="no" onclick="history.back()">❌ Hủy</button>
        </div>
      </form>
    <?php else: ?>
      <div class="spinner" id="spinner"></div>

      <svg class="checkmark" id="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
        <circle class="checkmark__circle" cx="26" cy="26" r="25"/>
        <path class="checkmark__check" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
      </svg>

      <svg class="errormark" id="errormark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
        <circle class="errormark__circle" cx="26" cy="26" r="25"/>
        <path class="errormark__cross" d="M16 16 36 36 M36 16 16 36"/>
      </svg>

      <h2 id="msgTitle">Đang xử lý...</h2>
      <p id="msgText">Vui lòng chờ trong giây lát</p>

      <script>
      const spinner=document.getElementById('spinner');
      const checkmark=document.getElementById('checkmark');
      const errormark=document.getElementById('errormark');
      const title=document.getElementById('msgTitle');
      const text=document.getElementById('msgText');
      setTimeout(()=>{
        spinner.style.display='none';
        <?php if ($deleted): ?>
          checkmark.style.display='block';
          title.innerText='Đã xóa thành công';
          text.innerText='Người dùng ID <?= $id ?> đã được loại bỏ.';
          setTimeout(()=>window.location.href='index.php?p=admin_users',2000);
        <?php else: ?>
          errormark.style.display='block';
          title.innerText='Lỗi khi xóa';
          text.innerText='Không thể xóa người dùng này.';
          setTimeout(()=>window.location.href='index.php?p=admin_users',2500);
        <?php endif; ?>
      },1200);
      </script>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
