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
$conversationId = intval($_GET["conversation_id"] ?? 0);

if ($conversationId <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Thiếu mã đoạn chat",
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$check = mysqli_prepare(
    $conn,
    "SELECT id
     FROM workspace_conversations
     WHERE id = ?
     AND user_id = ?"
);

if (!$check) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn),
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($check, "ii", $conversationId, $userId);
mysqli_stmt_execute($check);

$checkResult = mysqli_stmt_get_result($check);

if (mysqli_num_rows($checkResult) === 0) {
    echo json_encode([
        "success" => false,
        "error" => "Không có quyền mở đoạn chat này",
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id, sender, content, created_at
     FROM workspace_messages
     WHERE workspace_conversation_id = ?
     ORDER BY id ASC"
);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn),
        "data" => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $conversationId);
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