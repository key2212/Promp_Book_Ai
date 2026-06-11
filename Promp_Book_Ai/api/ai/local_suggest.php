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

$userId = intval($_SESSION['user_id']);
$q = trim($_GET['q'] ?? '');

if ($q === '') {
    echo json_encode([
        "error" => "Thiếu nhu cầu người dùng"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function textLower($text)
{
    if (function_exists("mb_strtolower")) {
        return mb_strtolower($text, "UTF-8");
    }

    return strtolower($text);
}

function hasAnyKeyword($text, $keywords)
{
    $text = textLower($text);

    foreach ($keywords as $keyword) {
        if (strpos($text, textLower($keyword)) !== false) {
            return true;
        }
    }

    return false;
}

function getUserProfile($conn, $userId)
{
    $stmt = mysqli_prepare($conn, "
        SELECT preference
        FROM users
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    $stmt2 = mysqli_prepare($conn, "
        SELECT goal, level, favorite_fields
        FROM user_preferences
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt2, "i", $userId);
    mysqli_stmt_execute($stmt2);

    $result2 = mysqli_stmt_get_result($stmt2);
    $profile = mysqli_fetch_assoc($result2);

    return [
        "preference" => $user["preference"] ?? "",
        "goal" => $profile["goal"] ?? "",
        "level" => $profile["level"] ?? "",
        "favorite_fields" => $profile["favorite_fields"] ?? ""
    ];
}

function goalKeywords($goal)
{
    $map = [
        "hoc_lap_trinh" => ["code", "coding", "programming", "lập trình", "php", "c#", "c++", "java", "sql", "web", "debug"],
        "lam_bao_cao" => ["report", "word", "powerpoint", "excel", "báo cáo", "thuyết trình", "văn bản", "office"],
        "hoc_ngoai_ngu" => ["english", "ielts", "toeic", "hsk", "ngoại ngữ", "tiếng anh", "tiếng trung", "speaking", "writing"],
        "nghien_cuu_tai_lieu" => ["research", "paper", "pdf", "tài liệu", "nghiên cứu", "đọc hiểu", "tóm tắt", "học thuật"],
        "thiet_ke_hinh_anh" => ["image", "design", "poster", "ảnh", "thiết kế", "logo", "banner", "visual"],
        "phan_tich_du_lieu" => ["data", "excel", "csv", "chart", "biểu đồ", "phân tích dữ liệu", "thống kê", "database"]
    ];

    return $map[$goal] ?? [];
}

function scoreToolByRule($tool, $q, $profile)
{
    $score = floatval($tool["rating"] ?? 0) * 5;

    $haystack = textLower(
        ($tool["name"] ?? "") . " " .
        ($tool["description"] ?? "") . " " .
        ($tool["tags"] ?? "") . " " .
        ($tool["use_cases"] ?? "") . " " .
        ($tool["weaknesses"] ?? "")
    );

    $query = textLower($q);
    $favorite = textLower($profile["favorite_fields"] ?? "");
    $goal = $profile["goal"] ?? "";
    $level = $profile["level"] ?? "";

    $queryWords = preg_split("/[\s,\.]+/u", $query);

    foreach ($queryWords as $word) {
        $word = trim($word);

        if ($word !== "" && mb_strlen($word, "UTF-8") >= 3 && strpos($haystack, $word) !== false) {
            $score += 6;
        }
    }

    foreach (goalKeywords($goal) as $keyword) {
        if (strpos($haystack, textLower($keyword)) !== false) {
            $score += 10;
        }
    }

    $favoriteWords = preg_split("/[\s,\.]+/u", $favorite);

    foreach ($favoriteWords as $word) {
        $word = trim($word);

        if ($word !== "" && mb_strlen($word, "UTF-8") >= 3 && strpos($haystack, $word) !== false) {
            $score += 5;
        }
    }

    if ($level === "beginner") {
        if (hasAnyKeyword($haystack, ["dễ", "học tập", "study", "prompt", "trợ lý", "chat"])) {
            $score += 8;
        }

        if (hasAnyKeyword($haystack, ["phức tạp", "developer api", "kỹ thuật cao"])) {
            $score -= 6;
        }
    }

    if ($level === "intermediate") {
        if (hasAnyKeyword($haystack, ["workflow", "tài liệu", "code", "office", "research"])) {
            $score += 6;
        }
    }

    if ($level === "advanced") {
        if (hasAnyKeyword($haystack, ["api", "phân tích", "automation", "advanced", "research", "code"])) {
            $score += 8;
        }
    }

    if (hasAnyKeyword($haystack, ["phụ thuộc", "giới hạn", "khó dùng"]) && $level === "beginner") {
        $score -= 4;
    }

    if ($score < 0) {
        $score = 0;
    }

    if ($score > 100) {
        $score = 100;
    }

    return round($score, 1);
}

$profile = getUserProfile($conn, $userId);

$result = mysqli_query(
    $conn,
    "SELECT id, name, description, tags, rating, use_cases, weaknesses, official_url
     FROM ai_tools"
);

if (!$result) {
    echo json_encode([
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$tools = [];

while ($row = mysqli_fetch_assoc($result)) {
    $row["rule_score"] = scoreToolByRule($row, $q, $profile);
    $tools[] = $row;
}

if (count($tools) === 0) {
    echo json_encode([
        "error" => "Kho AI chưa có dữ liệu"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

usort($tools, function ($a, $b) {
    return $b["rule_score"] <=> $a["rule_score"];
});

$shortlist = array_slice($tools, 0, 10);

$toolText = "";

foreach ($shortlist as $tool) {
    $toolText .= "ID: " . $tool['id'] . "\n";
    $toolText .= "Tên: " . $tool['name'] . "\n";
    $toolText .= "Mô tả: " . $tool['description'] . "\n";
    $toolText .= "Tags: " . $tool['tags'] . "\n";
    $toolText .= "Rating: " . $tool['rating'] . "\n";
    $toolText .= "Use cases: " . $tool['use_cases'] . "\n";
    $toolText .= "Điểm yếu: " . $tool['weaknesses'] . "\n";
    $toolText .= "Rule score: " . $tool['rule_score'] . "\n";
    $toolText .= "-----\n";
}

$profileText =
    "Mục tiêu đã lưu: " . ($profile["goal"] ?: "Chưa có") . "\n" .
    "Trình độ: " . ($profile["level"] ?: "Chưa có") . "\n" .
    "Lĩnh vực quan tâm: " . ($profile["favorite_fields"] ?: "Chưa có") . "\n" .
    "Preference tổng hợp: " . ($profile["preference"] ?: "Chưa có");

$systemPrompt = "
Bạn là hệ thống gợi ý AI cho sinh viên.

Cách chọn:
1. Chỉ được chọn AI có trong danh sách.
2. Kết hợp nhu cầu hiện tại, mục tiêu học tập, trình độ và rule_score.
3. Nếu người dùng mới bắt đầu, ưu tiên AI dễ dùng, có hướng dẫn học tập rõ.
4. Nếu người dùng trung bình, ưu tiên AI giúp thực hành và làm sản phẩm.
5. Nếu người dùng khá/nâng cao, ưu tiên AI mạnh về phân tích, code, tài liệu hoặc workflow.
6. Trả về đúng JSON hợp lệ, không markdown, không giải thích ngoài JSON.
";

$userPrompt = "
Nhu cầu hiện tại của người dùng:
$q

Hồ sơ học tập của người dùng:
$profileText

Danh sách AI đã được rule chấm sơ bộ:
$toolText

Hãy chọn TOP 5 AI phù hợp nhất.

Định dạng JSON bắt buộc:
{
  \"items\": [
    {
      \"id\": 1,
      \"reason\": \"Lý do phù hợp ngắn gọn, có nhắc tới mục tiêu/trình độ nếu liên quan\",
      \"score\": 95
    }
  ]
}
";

$resultAI = callLocalAI($userPrompt, $systemPrompt);

if (!$resultAI["success"]) {
    echo json_encode([
        "error" => $resultAI["error"],
        "raw" => $resultAI["raw"] ?? null
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$rankData = extractJsonFromAIText($resultAI["reply"]);

if (!$rankData || !isset($rankData["items"])) {
    echo json_encode([
        "error" => "AI trả JSON không hợp lệ",
        "raw" => $resultAI["reply"]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$toolMap = [];

foreach ($tools as $tool) {
    $toolMap[intval($tool["id"])] = $tool;
}

$final = [];

foreach ($rankData["items"] as $item) {
    $id = intval($item["id"] ?? 0);

    if (!isset($toolMap[$id])) {
        continue;
    }

    $tool = $toolMap[$id];

    $final[] = [
        "id" => $tool["id"],
        "name" => $tool["name"],
        "description" => $tool["description"],
        "tags" => $tool["tags"],
        "rating" => $tool["rating"],
        "official_url" => $tool["official_url"],
        "reason" => $item["reason"] ?? "Phù hợp với nhu cầu và hồ sơ học tập của bạn.",
        "score" => $item["score"] ?? $tool["rule_score"],
        "rule_score" => $tool["rule_score"],
        "guide_url" => "ai_workspace.php?id=" . intval($tool["id"])
    ];
}

echo json_encode([
    "items" => array_slice($final, 0, 5),
    "profile" => $profile
], JSON_UNESCAPED_UNICODE);
?>