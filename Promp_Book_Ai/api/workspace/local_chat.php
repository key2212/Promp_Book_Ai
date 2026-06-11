<?php
session_start();

include __DIR__ . "/../../config/connect.php";
include __DIR__ . "/../ai/local_ai.php";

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
$prompt = trim($_POST["prompt"] ?? "");

if ($conversationId <= 0 || $prompt === "") {
    echo json_encode([
        "success" => false,
        "error" => "Thiếu dữ liệu chat"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$check = mysqli_prepare(
    $conn,
    "SELECT 
        wc.id,
        wc.ai_tool_id,
        a.name,
        a.description,
        a.guide,
        a.prompt_template,
        a.use_cases,
        a.weaknesses,
        a.trend_feature
     FROM workspace_conversations wc
     LEFT JOIN ai_tools a ON wc.ai_tool_id = a.id
     WHERE wc.id = ?
     AND wc.user_id = ?"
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
$workspace = mysqli_fetch_assoc($checkResult);

if (!$workspace) {
    echo json_encode([
        "success" => false,
        "error" => "Không có quyền với đoạn chat workspace này"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT sender, content
     FROM workspace_messages
     WHERE workspace_conversation_id = ?
     ORDER BY id DESC
     LIMIT 10"
);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $conversationId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$rows = [];

while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
}

$rows = array_reverse($rows);

$historyText = "";

foreach ($rows as $row) {
    $role = $row["sender"] === "user" ? "Người dùng" : "AI";
    $historyText .= $role . ": " . $row["content"] . "\n";
}

$systemPrompt = "
Bạn là AI Trainer trong workspace của một công cụ AI cụ thể.

Tên AI:
" . ($workspace["name"] ?? "AI") . "

Mô tả:
" . ($workspace["description"] ?? "") . "

Hướng dẫn hiện có:
" . ($workspace["guide"] ?? "") . "

Prompt mẫu:
" . ($workspace["prompt_template"] ?? "") . "

Use cases:
" . ($workspace["use_cases"] ?? "") . "

Điểm yếu / lưu ý:
" . ($workspace["weaknesses"] ?? "") . "

Yêu cầu trả lời:
1. Trả lời bằng tiếng Việt.
2. Dùng cách trình bày rõ ràng, dễ đọc.
3. Không lan man.
4. Nếu người dùng hỏi cách dùng AI, hãy dựa vào guide của công cụ này.
5. Nếu người dùng luyện prompt, hãy sửa prompt và giải thích điểm cần cải thiện.
6. Nếu phù hợp, đưa ví dụ thực hành ngắn.
7. Không dùng xưng hô cổ trang trong nội dung giao diện.
";

$userPrompt = "
Lịch sử workspace gần đây:
$historyText

Câu hỏi mới:
$prompt
";

$ai = callLocalAI($userPrompt, $systemPrompt);

if (!$ai["success"]) {
    echo json_encode([
        "success" => false,
        "error" => $ai["error"] ?? "Không gọi được AI local",
        "raw" => $ai["raw"] ?? null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    "success" => true,
    "response" => $ai["reply"],
    "provider" => $ai["provider"] ?? ""
], JSON_UNESCAPED_UNICODE);