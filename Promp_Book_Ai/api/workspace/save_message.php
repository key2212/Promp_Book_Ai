<?php
session_start();

include __DIR__ . "/../../config/connect.php";

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "error" => "Bạn chưa đăng nhập"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = intval($_SESSION["user_id"]);
$conversationId = intval($_POST["conversation_id"] ?? 0);
$sender = trim($_POST["sender"] ?? "");
$content = trim($_POST["content"] ?? "");

if ($conversationId <= 0 || $sender === "" || $content === "") {
    echo json_encode([
        "success" => false,
        "error" => "Thiếu dữ liệu tin nhắn"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($sender, ["user", "bot"])) {
    echo json_encode([
        "success" => false,
        "error" => "Sender không hợp lệ"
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
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($check, "ii", $conversationId, $userId);
mysqli_stmt_execute($check);

$checkResult = mysqli_stmt_get_result($check);

if (mysqli_num_rows($checkResult) === 0) {
    echo json_encode([
        "success" => false,
        "error" => "Không có quyền lưu vào đoạn chat này"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO workspace_messages(workspace_conversation_id, sender, content)
     VALUES(?, ?, ?)"
);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "iss", $conversationId, $sender, $content);

if (!mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$update = mysqli_prepare(
    $conn,
    "UPDATE workspace_conversations
     SET updated_at = NOW()
     WHERE id = ?"
);

if ($update) {
    mysqli_stmt_bind_param($update, "i", $conversationId);
    mysqli_stmt_execute($update);
}

echo json_encode([
    "success" => true
], JSON_UNESCAPED_UNICODE);