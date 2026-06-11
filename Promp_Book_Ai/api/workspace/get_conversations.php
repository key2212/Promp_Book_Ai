<?php
session_start();

include __DIR__ . "/../../config/connect.php";

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "error" => "Bạn chưa đăng nhập",
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = intval($_SESSION["user_id"]);
$aiToolId = intval($_GET["ai_tool_id"] ?? 0);

if ($aiToolId <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Thiếu mã AI",
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, title, created_at, updated_at
     FROM workspace_conversations
     WHERE user_id = ?
     AND ai_tool_id = ?
     ORDER BY updated_at DESC, id DESC"
);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn),
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "ii", $userId, $aiToolId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $data
], JSON_UNESCAPED_UNICODE);