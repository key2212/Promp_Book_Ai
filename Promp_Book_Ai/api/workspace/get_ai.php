<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "error" => "Bạn chưa đăng nhập"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

include __DIR__ . "/../../config/connect.php";

header("Content-Type: application/json; charset=utf-8");

$id = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Thiếu mã AI"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM ai_tools WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$ai = mysqli_fetch_assoc($result);

if (!$ai) {
    echo json_encode([
        "success" => false,
        "error" => "Không tìm thấy AI"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    "success" => true,
    "data" => $ai
], JSON_UNESCAPED_UNICODE);