<?php
function log_activity($conn, $user_id, $role, $action, $page) {
  $stmt = $conn->prepare("
    INSERT INTO activity_logs(user_id, role, action, page, ip_address, last_seen)
    VALUES (?, ?, ?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE action=VALUES(action), last_seen=NOW()
  ");
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $stmt->bind_param("issss", $user_id, $role, $action, $page, $ip);
  $stmt->execute();
}
