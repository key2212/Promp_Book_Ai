<?php
require_once __DIR__ . "/../core/bootstrap.php";
require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/local_ai.php";

function promptChecks()
{
    return [
        "role" => ["Vai trò", ["đóng vai", "vai trò", "chuyên gia", "giáo viên", "trợ lý"], "Nên thêm vai trò, ví dụ: Hãy đóng vai chuyên gia lập trình web."],
        "goal" => ["Mục tiêu", ["mục tiêu", "tôi muốn", "giúp tôi", "cần", "hãy tạo", "hãy viết"], "Nên nói rõ mục tiêu cần đạt."],
        "context" => ["Bối cảnh", ["bối cảnh", "tôi là", "hiện đang", "dữ liệu", "trường hợp", "đề bài"], "Nên thêm bối cảnh để AI hiểu tình huống."],
        "output" => ["Đầu ra mong muốn", ["định dạng", "bảng", "danh sách", "gạch đầu dòng", "json", "html", "code", "file"], "Nên yêu cầu định dạng đầu ra rõ ràng."],
        "constraints" => ["Ràng buộc", ["không", "chỉ", "giới hạn", "ngắn gọn", "chi tiết", "dễ hiểu", "không thêm"], "Nên thêm ràng buộc như độ dài, phong cách, mức độ chi tiết."],
        "example" => ["Ví dụ", ["ví dụ", "minh họa", "mẫu", "chẳng hạn"], "Nên yêu cầu AI đưa ví dụ minh họa."],
        "steps" => ["Từng bước", ["từng bước", "các bước", "bước 1", "quy trình"], "Nên yêu cầu AI trình bày theo từng bước."],
        "verification" => ["Kiểm chứng kết quả", ["kiểm tra", "kiểm chứng", "đánh giá", "soát lỗi", "xác minh", "test"], "Nên yêu cầu AI kiểm tra hoặc xác minh kết quả."]
    ];
}

function makeBetterPrompt($prompt)
{
    return "Hãy đóng vai chuyên gia trong lĩnh vực phù hợp. "
        . "Mục tiêu của tôi là: [nêu rõ mục tiêu]. "
        . "Bối cảnh: [mô tả trình độ, dữ liệu hoặc tình huống]. "
        . "Dựa trên nội dung sau: \"$prompt\". "
        . "Hãy trả lời theo từng bước, có ví dụ minh họa, định dạng rõ ràng bằng danh sách hoặc bảng. "
        . "Ràng buộc: giải thích dễ hiểu, tránh lan man, tập trung vào phần có thể áp dụng thực tế. "
        . "Cuối cùng, hãy kiểm tra lại kết quả và chỉ ra điểm cần lưu ý.";
}

function reviewQuick($promptOriginal)
{
    $prompt = textLower($promptOriginal);
    $score = 0;
    $feedback = [];
    $criteria = [];
    $point = 10 / count(promptChecks());

    foreach (promptChecks() as $key => $rule) {
        [$label, $keywords, $bad] = $rule;
        $passed = hasAny($prompt, $keywords);

        if ($passed) {
            $score += $point;
        } else {
            $feedback[] = $bad;
        }

        $criteria[$key] = [
            "label" => $label,
            "passed" => $passed,
            "comment" => $passed ? "Đã có $label." : $bad
        ];
    }

    if (textLen($promptOriginal) < 30) {
        $score = max(0, $score - 1);
        $feedback[] = "Prompt còn ngắn, nên mô tả rõ hơn.";
    }

    return [
        "score" => round(min(10, $score), 1),
        "feedback" => $feedback ?: ["Prompt khá đầy đủ, có thể dùng tốt."],
        "better_prompt" => makeBetterPrompt($promptOriginal),
        "criteria" => $criteria
    ];
}

function reviewSmart($prompt)
{
    $systemPrompt = '
Bạn là hệ thống đánh giá prompt trong web AI Trainer. Chỉ dùng bạn/tôi.
Đánh giá theo 8 tiêu chí: Vai trò, Mục tiêu, Bối cảnh, Đầu ra mong muốn, Ràng buộc, Ví dụ, Từng bước, Kiểm chứng kết quả.
Chỉ trả JSON hợp lệ, không markdown.
JSON: {"score":8,"feedback":["..."],"better_prompt":"...","criteria":{"role":{"label":"Vai trò","passed":true,"comment":"..."},"goal":{"label":"Mục tiêu","passed":true,"comment":"..."},"context":{"label":"Bối cảnh","passed":false,"comment":"..."},"output":{"label":"Đầu ra mong muốn","passed":true,"comment":"..."},"constraints":{"label":"Ràng buộc","passed":false,"comment":"..."},"example":{"label":"Ví dụ","passed":true,"comment":"..."},"steps":{"label":"Từng bước","passed":true,"comment":"..."},"verification":{"label":"Kiểm chứng kết quả","passed":false,"comment":"..."}}}
';

    $ai = callLocalAI("Prompt cần đánh giá:\n" . $prompt, $systemPrompt);
    if (!$ai["success"]) {
        apiFail($ai["error"] ?? "Không gọi được AI local", ["raw" => $ai["raw"] ?? null]);
    }

    $json = extractJsonFromAIText($ai["reply"] ?? "");
    if (!$json) {
        apiFail("AI không trả JSON hợp lệ", ["raw" => $ai["reply"] ?? ""]);
    }

    return [
        "score" => floatval($json["score"] ?? 0),
        "feedback" => $json["feedback"] ?? [],
        "better_prompt" => $json["better_prompt"] ?? "",
        "criteria" => $json["criteria"] ?? []
    ];
}

function savePromptHistory($conn, $userId, $prompt, $mode, $review)
{
    $feedback = is_array($review["feedback"]) ? implode(" | ", $review["feedback"]) : strval($review["feedback"]);
    $detail = json_encode($review, JSON_UNESCAPED_UNICODE);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO prompt_history(user_id, prompt, score, feedback, mode, better_prompt, detail_json)
        VALUES(?,?,?,?,?,?,?)
    ");

    if (!$stmt) {
        apiFail("Lỗi SQL INSERT prompt_history: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "isdssss",
        $userId,
        $prompt,
        $review["score"],
        $feedback,
        $mode,
        $review["better_prompt"],
        $detail
    );

    mysqli_stmt_execute($stmt);
}

try {
    $userId = apiUserId();
    $prompt = trim($_POST["prompt"] ?? "");
    $mode = ($_POST["mode"] ?? "quick") === "smart" ? "smart" : "quick";

    if ($prompt === "") {
        apiFail("Prompt rỗng");
    }

    $review = $mode === "smart" ? reviewSmart($prompt) : reviewQuick($prompt);
    savePromptHistory($conn, $userId, $prompt, $mode, $review);

    apiOk(array_merge(["mode" => $mode], $review));
} catch (Throwable $e) {
    apiFail("PHP Exception: " . $e->getMessage(), ["file" => $e->getFile(), "line" => $e->getLine()]);
}
