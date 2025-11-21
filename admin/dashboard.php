<?php
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/include/check_log.php';
include __DIR__ . '/../app/views/layouts/admin_menu.php';

/* ===============================
   KPIs
================================ */
$kpis = [
  'movies'   => $conn->query("SELECT COUNT(*) c FROM movies")->fetch_assoc()['c'] ?? 0,
  'showtimes'=> $conn->query("SELECT COUNT(*) c FROM showtimes")->fetch_assoc()['c'] ?? 0,
  'tickets'  => $conn->query("SELECT COUNT(*) c FROM tickets")->fetch_assoc()['c'] ?? 0,
  'users'    => $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'] ?? 0,
];

$today = $conn->query("
    SELECT SUM(price) s FROM tickets 
    WHERE status IN ('paid','confirmed') 
    AND price>0 
    AND DATE(booked_at)=CURDATE()
")->fetch_assoc()['s'] ?? 0;

$month = $conn->query("
    SELECT SUM(price) s FROM tickets 
    WHERE status IN ('paid','confirmed') 
    AND price>0 
    AND DATE_FORMAT(booked_at,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')
")->fetch_assoc()['s'] ?? 0;
?>

<link rel="stylesheet" href="public/assets/bootstrap-icons/bootstrap-icons.css">

<div class="admin-wrap">
  <div class="admin-container">

    <!-- HEADER -->
    <div class="admin-title">
      <h1><i class="bi bi-speedometer2"></i> Bảng điều khiển</h1>
      <div class="admin-actions">
        <a class="btn ghost" href="index.php?p=admin_revenue">
          <i class="bi bi-graph-up"></i> Xem doanh thu
        </a>
      </div>
    </div>

    <!-- KPI CARDS -->
    <div class="card-grid">
      <div class="card" onclick="go('admin_movies')">
        <i class="bi bi-film"></i>
        <div class="k">Tổng phim</div>
        <div class="v"><?= (int)$kpis['movies'] ?></div>
      </div>

      <div class="card" onclick="go('admin_showtimes')">
        <i class="bi bi-calendar-event"></i>
        <div class="k">Suất chiếu</div>
        <div class="v"><?= (int)$kpis['showtimes'] ?></div>
      </div>

      <div class="card" onclick="go('admin_tickets')">
        <i class="bi bi-ticket-perforated"></i>
        <div class="k">Tổng vé</div>
        <div class="v"><?= (int)$kpis['tickets'] ?></div>
      </div>

      <div class="card" onclick="go('admin_users')">
        <i class="bi bi-people"></i>
        <div class="k">Người dùng</div>
        <div class="v"><?= (int)$kpis['users'] ?></div>
      </div>
    </div>

    <!-- KPI DOANH THU -->
    <div class="card-grid" style="margin-top:14px">
      <div class="card" onclick="go('admin_revenue')">
        <i class="bi bi-cash-stack"></i>
        <div class="k">Doanh thu hôm nay</div>
        <div class="v"><?= number_format($today,0,'.','.') ?> đ</div>
      </div>

      <div class="card" onclick="go('admin_revenue')">
        <i class="bi bi-piggy-bank"></i>
        <div class="k">Doanh thu tháng</div>
        <div class="v"><?= number_format($month,0,'.','.') ?> đ</div>
      </div>

      <div class="card" onclick="go('admin_tickets')">
        <i class="bi bi-hourglass-split"></i>
        <div class="k">Vé chờ</div>
        <div class="v"><?= (int)($conn->query("SELECT COUNT(*) c FROM tickets WHERE status='pending'")->fetch_assoc()['c'] ?? 0) ?></div>
      </div>

      <div class="card" onclick="go('admin_tickets')">
        <i class="bi bi-check-circle"></i>
        <div class="k">Vé đã xác nhận</div>
        <div class="v"><?= (int)($conn->query("SELECT COUNT(*) c FROM tickets WHERE status='confirmed'")->fetch_assoc()['c'] ?? 0) ?></div>
      </div>
    </div>

    <!-- CHART -->
    <div class="admin-title" style="margin-top:28px">
      <h1><i class='bx bx-line-chart'></i> Doanh thu 7 ngày gần nhất</h1>
    </div>
    <div class="chart-box"><canvas id="chart7" height="120"></canvas></div>

    <!-- RECENT TICKETS -->
    <div class="admin-title" style="margin-top:30px">
      <h1><i class='bx bx-history'></i> Vé gần đây</h1>
    </div>

    <table class="admin-table">
      <thead>
        <tr>
          <th>Mã</th><th>Khách</th><th>Phim</th><th>Suất</th><th>Trạng thái</th><th>Tổng</th>
        </tr>
      </thead>
      <tbody id="recentBody">
        <tr><td colspan="6" style="text-align:center;color:var(--muted)">Đang tải...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<script src="public/assets/js/admin/chart.js@4.js"></script>

<script>
let chart;
let abortRevenue, abortRecent;

/* =========================
   LOAD CHART
========================= */
async function loadRevenue(){
  try{
    if(abortRevenue) abortRevenue.abort();
    abortRevenue = new AbortController();

    const res = await fetch('app/api/revenue_chart.php', {signal:abortRevenue.signal});
    const data = await res.json();

    const labels = data.map(r=>r.date.substr(5));
    const values = data.map(r=>(r.total/1000000).toFixed(2));

    if(!chart){
      chart = new Chart(document.getElementById('chart7'), {
        type:'line',
        data:{ labels, datasets:[{
          label:'Doanh thu (triệu ₫)',
          data:values,
          borderColor:'#e50914',
          backgroundColor:'rgba(229,9,20,.15)',
          fill:true,tension:.3
        }]},
        options:{
          plugins:{legend:{display:false}},
          animation:{duration:600,easing:'easeOutCubic'}
        }
      });
    } else {
      chart.data.labels = labels;
      chart.data.datasets[0].data = values;
      chart.update();
    }
  }catch(e){}
}

/* =========================
   LOAD RECENT TICKETS
========================= */
async function loadRecent(){
  const body=document.getElementById('recentBody');

  try{
    if(abortRecent) abortRecent.abort();
    abortRecent=new AbortController();

    const res=await fetch('app/api/recent_tickets.php',{signal:abortRecent.signal});
    const data=await res.json();

    if(!data.length){
      body.innerHTML=`<tr><td colspan="6" style="text-align:center;color:var(--muted)">Không có dữ liệu.</td></tr>`;
      return;
    }

    body.style.opacity=0.3;

    body.innerHTML=data.map(r=>`
      <tr class="ticket-row" data-id="${r.ticket_id}">
        <td>#${r.ticket_id}</td>
        <td>${r.user_name}</td>
        <td>${r.title}</td>
        <td>${r.show_time}</td>
        <td><span class="badge ${
          r.status=='paid'||r.status=='confirmed'?'ok':
          (r.status=='pending'?'warn':'err')
        }">${r.status}</span></td>
        <td>₫${Number(r.amount||0).toLocaleString('vi-VN')}</td>
      </tr>
    `).join('');

    setTimeout(()=>body.style.opacity=1,200);

  }catch(e){}
}

</script>

<!-- SOCKET.IO -->
<script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>

<script>
console.log(">>> SOCKET.IO CLIENT LOADED <<<");

const socket = io("http://localhost:3001", {
  reconnection: true,
  reconnectionAttempts: 10,
  timeout: 20000
});

socket.on("connect", () => {
  console.log(">>> CONNECTED TO NODE SERVER:", socket.id);
});

socket.on("connect_error", (err) => {
  console.error(">>> SOCKET CONNECT ERROR:", err);
});

socket.on("ticket_update", (data) => {
  console.log(">>> REALTIME EVENT RECEIVED:", data);

  loadRecent();
  loadRevenue();

  setTimeout(() => {
    const row = document.querySelector(`tr[data-id="${data.ticket_id}"]`);
    if (row) {
      row.style.background = "rgba(255,241,150,0.7)";
      setTimeout(() => row.style.background = "", 1200);
    }
  }, 600);
});

function go(p){ window.location.href='index.php?p='+p; }

document.addEventListener('DOMContentLoaded',()=>{
  loadRevenue();
  loadRecent();
});
</script>
