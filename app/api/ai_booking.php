<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

// Kiểm tra đường dẫn parser
$parser = __DIR__ . '/../include/ai_parser.php';
if (!file_exists($parser)) {
  echo json_encode(['reply' => "❌ Không tìm thấy file: $parser"]);
  exit;
}
require_once $parser;

if (!function_exists('ai_process_message')) {
  echo json_encode(['reply' => '❌ Thiếu hàm ai_process_message() trong ai_parser.php']);
  exit;
}

$msg = trim($_POST['message'] ?? '');
if ($msg === '') {
  echo json_encode(['reply' => 'Xin hãy nhập yêu cầu.']);
  exit;
}

try {
  $response = ai_process_message($msg, $conn);
  echo json_encode(['reply' => $response]);
} catch (Throwable $e) {
  echo json_encode(['reply' => '⚠️ Lỗi PHP: '.$e->getMessage().' tại dòng '.$e->getLine()]);
}
