<?php
require_once __DIR__ . "/../core/bootstrap.php";
require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/../ai/local_ai.php";

function saveGrade($conn, $userId, $aiId, $title, $answer, $score, $feedback)
{
    $stmt = mysqli_prepare($conn, "
        INSERT INTO user_exercise_results(user_id, ai_tool_id, exercise_title, user_answer, score, feedback)
        VALUES(?,?,?,?,?,?)
    ");

    if (!$stmt) {
        apiFail("Lỗi SQL INSERT user_exercise_results: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "iissds", $userId, $aiId, $title, $answer, $score, $feedback);

    if (!mysqli_stmt_execute($stmt)) {
        apiFail("Không lưu được kết quả: " . mysqli_error($conn));
    }
}

function fallbackJson($text)
{
    if (function_exists("extractJsonFromAIText")) {
        return extractJsonFromAIText($text);
    }

    $start = strpos($text, "{");
    $end = strrpos($text, "}");
    if ($start === false || $end === false || $end <= $start) {
        return null;
    }

    return json_decode(substr($text, $start, $end - $start + 1), true);
}

try {
    $userId = apiUserId();
    $aiId = intval($_POST["ai_tool_id"] ?? 0);
    $title = trim($_POST["exercise_title"] ?? "");
    $answer = trim($_POST["user_answer"] ?? "");

    if ($aiId <= 0 || $title === "" || $answer === "") {
        apiFail("Thiếu mã AI, nhiệm vụ hoặc bài làm");
    }

    $ai = fetchOneById($conn, "ai_tools", $aiId);
    if (!$ai) {
        apiFail("Không tìm thấy AI");
    }

    $systemPrompt = '
Bạn là hệ thống chấm bài thực hành trong web AI Trainer. Chỉ dùng bạn/tôi.
Chấm theo thang 10. Đánh giá: đúng nhiệm vụ, rõ mục tiêu, đủ bối cảnh, có định dạng đầu ra, dùng thực tế.
Chỉ trả JSON hợp lệ, không markdown.
JSON: {"score":8,"feedback":"Nhận xét tổng quát","strengths":["..."],"improvements":["..."],"suggested_answer":"Phiên bản tốt hơn"}
';

    $userPrompt = "Tên AI: " . ($ai["name"] ?? "") . "\nMô tả: " . ($ai["description"] ?? "")
        . "\nNhiệm vụ:\n$title\n\nBài làm:\n$answer";

    $aiResult = callLocalAI($userPrompt, $systemPrompt);
    if (!$aiResult["success"]) {
        apiFail($aiResult["error"] ?? "Không gọi được AI local");
    }

    $json = fallbackJson($aiResult["reply"] ?? "");
    if (!$json) {
        apiFail("AI không trả JSON hợp lệ", ["raw" => $aiResult["reply"] ?? ""]);
    }

    $score = floatval($json["score"] ?? 0);
    $feedback = trim($json["feedback"] ?? "");
    $strengths = $json["strengths"] ?? [];
    $improvements = $json["improvements"] ?? [];
    $suggested = trim($json["suggested_answer"] ?? "");

    $fullFeedback = "Nhận xét: $feedback\n\nĐiểm mạnh:\n- " . implode("\n- ", $strengths)
        . "\n\nCần cải thiện:\n- " . implode("\n- ", $improvements)
        . "\n\nGợi ý tốt hơn:\n" . $suggested;

    saveGrade($conn, $userId, $aiId, $title, $answer, $score, $fullFeedback);

    apiOk([
        "data" => [
            "score" => $score,
            "feedback" => $feedback,
            "strengths" => $strengths,
            "improvements" => $improvements,
            "suggested_answer" => $suggested
        ]
    ]);
} catch (Throwable $e) {
    apiFail("PHP Exception: " . $e->getMessage(), ["file" => $e->getFile(), "line" => $e->getLine()]);
}
