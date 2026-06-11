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
$aiToolId = intval($_POST["ai_tool_id"] ?? 0);
$title = trim($_POST["title"] ?? "");

if ($aiToolId <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Thiếu mã AI"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($title === "") {
    $title = "Đoạn chat workspace mới";
}

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO workspace_conversations(user_id, ai_tool_id, title)
     VALUES(?, ?, ?)"
);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "iis", $userId, $aiToolId, $title);

if (!mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    "success" => true,
    "id" => mysqli_insert_id($conn)
], JSON_UNESCAPED_UNICODE);