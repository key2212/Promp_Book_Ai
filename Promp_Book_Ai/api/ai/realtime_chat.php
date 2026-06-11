<?php

session_start();

include __DIR__ . "/../../config/connect.php";
include __DIR__ . "/local_ai.php";

header("Content-Type: application/json; charset=utf-8");

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "error" => "Chưa đăng nhập"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$prompt = trim($_POST['prompt'] ?? '');
$conversation_id = intval($_POST['conversation_id'] ?? 0);

if ($prompt === '') {
    echo json_encode([
        "error" => "Prompt rỗng"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($conversation_id <= 0) {
    echo json_encode([
        "error" => "Thiếu mã hội thoại"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
    Kiểm tra cuộc trò chuyện có thuộc user hiện tại không.
*/
$check = mysqli_prepare(
    $conn,
    "SELECT id FROM conversations WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($check, "ii", $conversation_id, $user_id);
mysqli_stmt_execute($check);

$checkResult = mysqli_stmt_get_result($check);

if (mysqli_num_rows($checkResult) === 0) {
    echo json_encode([
        "error" => "Không có quyền với hội thoại này"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
    Lấy 10 tin nhắn gần nhất để AI nhớ ngữ cảnh.
*/
$stmt = mysqli_prepare(
    $conn,
    "SELECT sender, content
     FROM messages
     WHERE conversation_id = ?
     ORDER BY id DESC
     LIMIT 10"
);

mysqli_stmt_bind_param($stmt, "i", $conversation_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$historyRows = [];

while ($row = mysqli_fetch_assoc($result)) {
    $historyRows[] = $row;
}

$historyRows = array_reverse($historyRows);

$historyText = "";

foreach ($historyRows as $row) {
    $role = $row['sender'] === 'user' ? "Người dùng" : "AI";
    $historyText .= $role . ": " . $row['content'] . "\n";
}

$systemPrompt = "
Bạn là AI Trainer - trợ lý hướng dẫn sinh viên học cách sử dụng AI trong học tập.

Vai trò:
1. Giải thích dễ hiểu cho sinh viên năm 1-2.
2. Gợi ý công cụ AI phù hợp theo mục đích.
3. Hướng dẫn cách viết prompt.
4. Đưa ví dụ prompt mẫu.
5. Giao bài tập nhỏ để người dùng thực hành.
6. Nếu người dùng hỏi về ChatGPT, hãy hướng dẫn cách dùng ChatGPT, nhưng nói rằng hệ thống hiện đang chạy thử bằng AI local.
7. Trả lời bằng tiếng Việt.
8. Câu trả lời có cấu trúc rõ ràng.

Định dạng nên dùng:
- Giải thích ngắn gọn
- Các bước thực hiện
- Prompt mẫu
- Bài tập thực hành
- Mẹo nâng cao nếu cần
";

$userPrompt =
"Lịch sử hội thoại gần đây:\n" .
$historyText .
"\nCâu hỏi mới của người dùng:\n" .
$prompt;

$resultAI = callLocalAI($userPrompt, $systemPrompt);

if (!$resultAI['success']) {
    echo json_encode([
        "error" => $resultAI['error'],
        "raw" => $resultAI['raw'] ?? null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/*
    Giữ key response để app.js hiện tại vẫn dùng được:
    app.js đang đọc data.response
*/
echo json_encode([
    "response" => $resultAI['reply'],
    "provider" => $resultAI['provider']
], JSON_UNESCAPED_UNICODE);

?>