<?php
$status = 'error';
$msgTitle = 'Đang Trong Quá Trình Phát Triển';
$msgText  = 'Chức năng này chỉ dành cho tester của web.';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Thông báo</title>
<link rel="stylesheet" href="../../public/assets/css/style.css">
<style>
body {
  background: var(--bg);
  color: var(--text);
  font-family: 'Poppins', sans-serif;
  display:flex;align-items:center;justify-content:center;
  min-height:100vh;margin:0;
}
.box {
  background:var(--card);
  padding:40px 60px;
  border-radius:20px;
  border:1px solid rgba(255,255,255,.08);
  box-shadow:0 10px 30px rgba(0,0,0,.5);
  text-align:center;
  max-width:420px;
  width:90%;
}
.errormark {
  width:90px;height:90px;margin:0 auto 12px;
  border-radius:50%;
  stroke:#e74c3c;
  stroke-width:3;stroke-miterlimit:10;
  fill:none;
}
@keyframes stroke {100%{stroke-dashoffset:0}}
.errormark__circle {
  stroke-dasharray:166;stroke-dashoffset:166;
  animation:stroke .6s cubic-bezier(.65,0,.45,1) forwards;
}
.errormark__cross {
  stroke-dasharray:48;stroke-dashoffset:48;
  stroke:#fff;animation:stroke .3s cubic-bezier(.65,0,.45,1) .6s forwards;
}
h2{color:var(--gold);font-size:22px;margin:10px 0}
p{color:var(--muted);font-size:15px;margin:4px 0 15px}
</style>
</head>
<body>
  <div class="box">
    <svg class="errormark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
      <circle class="errormark__circle" cx="26" cy="26" r="25"/>
      <path class="errormark__cross" d="M16 16 36 36 M36 16 16 36"/>
    </svg>
    <h2><?= htmlspecialchars($msgTitle) ?></h2>
    <p><?= htmlspecialchars($msgText) ?></p>
  </div>

  <script>
    setTimeout(() => {
      window.location.href = "../../index.php?p=login";
    }, 1000); // quay lại sau 1 giây
  </script>
</body>
</html>
