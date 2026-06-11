<?php
require_once __DIR__ . "/../core/bootstrap.php";
require_once __DIR__ . "/../../config/connect.php";
require_once __DIR__ . "/local_ai.php";

function safeJson($value)
{
    return json_encode($value, JSON_UNESCAPED_UNICODE);
}

function getExt($name)
{
    return strtolower(pathinfo($name, PATHINFO_EXTENSION));
}

function ensureUploadDir()
{
    $dir = __DIR__ . "/../../uploads/guides";

    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    return $dir;
}

function readDocxText($tmpPath)
{
    $zip = new ZipArchive();

    if ($zip->open($tmpPath) !== true) {
        return "";
    }

    $xml = $zip->getFromName("word/document.xml");
    $zip->close();

    if (!$xml) {
        return "";
    }

    $text = strip_tags($xml);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, "UTF-8");

    return trim($text);
}

function readPdfText($tmpPath)
{
    $outputFile = tempnam(sys_get_temp_dir(), "pdf_text_");

    $cmd = "pdftotext -layout " . escapeshellarg($tmpPath) . " " . escapeshellarg($outputFile);
    @shell_exec($cmd);

    if (!file_exists($outputFile)) {
        return "";
    }

    $text = file_get_contents($outputFile);
    @unlink($outputFile);

    return trim($text);
}

function readUploadedGuideFile($file)
{
    $allowed = ["txt", "md", "csv", "json", "html", "docx", "pdf"];

    if ($file["error"] !== UPLOAD_ERR_OK) {
        apiFail("File upload lỗi: " . $file["name"]);
    }

    $ext = getExt($file["name"]);

    if (!in_array($ext, $allowed)) {
        apiFail("Không hỗ trợ file ." . $ext);
    }

    if ($ext === "docx") {
        $content = readDocxText($file["tmp_name"]);
    } elseif ($ext === "pdf") {
        $content = readPdfText($file["tmp_name"]);
    } else {
        $content = file_get_contents($file["tmp_name"]);
    }

    $content = trim($content ?? "");

    if ($content === "") {
        apiFail("Không đọc được nội dung file: " . $file["name"] . ". Nếu là PDF, hãy kiểm tra đã cài pdftotext chưa.");
    }

    return [
        "name" => $file["name"],
        "type" => $ext,
        "size" => intval($file["size"]),
        "tmp_name" => $file["tmp_name"],
        "content" => $content
    ];
}

function normalizeMultipleFiles($inputName)
{
    if (!isset($_FILES[$inputName])) {
        apiFail("Chưa chọn file hướng dẫn");
    }

    $files = $_FILES[$inputName];
    $result = [];

    if (is_array($files["name"])) {
        for ($i = 0; $i < count($files["name"]); $i++) {
            $result[] = [
                "name" => $files["name"][$i],
                "type" => $files["type"][$i],
                "tmp_name" => $files["tmp_name"][$i],
                "error" => $files["error"][$i],
                "size" => $files["size"][$i]
            ];
        }
    } else {
        $result[] = $files;
    }

    return $result;
}

function saveOriginalFile($file, $aiId, $userId, $batch)
{
    $dir = ensureUploadDir();
    $ext = getExt($file["name"]);
    $safeName = preg_replace("/[^a-zA-Z0-9_\.-]/", "_", $file["name"]);
    $storedName = "ai_" . $aiId . "_u_" . $userId . "_" . time() . "_" . uniqid() . "_" . $safeName;
    $storedPath = $dir . "/" . $storedName;

    move_uploaded_file($file["tmp_name"], $storedPath);

    return [
        "stored_path" => "uploads/guides/" . $storedName,
        "file_type" => $ext
    ];
}

function getNextVersionNumber($conn, $aiId)
{
    $stmt = mysqli_prepare($conn, "
        SELECT COALESCE(MAX(version_number), 0) + 1 AS next_version
        FROM ai_guide_versions
        WHERE ai_tool_id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $aiId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    return intval($row["next_version"] ?? 1);
}

function saveGuideVersion($conn, $aiId, $userId, $oldGuide, $json, $sourceFiles)
{
    mysqli_query($conn, "
        UPDATE ai_guide_versions
        SET is_active = 0
        WHERE ai_tool_id = " . intval($aiId)
    );

    $versionNumber = getNextVersionNumber($conn, $aiId);

    $title = "Guide version " . $versionNumber;
    $newGuide = $json["guide"] ?? "";
    $promptTemplate = $json["prompt_template"] ?? "";
    $useCases = $json["use_cases"] ?? "";
    $exercises = $json["exercises"] ?? "";
    $weaknesses = $json["weaknesses"] ?? "";
    $trendFeature = $json["trend_feature"] ?? "";
    $tocJson = safeJson($json["toc"] ?? []);
    $sectionsJson = safeJson($json["sections"] ?? []);
    $diffSummary = $json["diff_summary"] ?? "";
    $sourceFilesJson = safeJson($sourceFiles);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO ai_guide_versions(
            ai_tool_id,
            user_id,
            version_number,
            title,
            old_guide,
            new_guide,
            prompt_template,
            use_cases,
            exercises,
            weaknesses,
            trend_feature,
            toc_json,
            sections_json,
            diff_summary,
            source_files_json,
            is_active
        )
        VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)
    ");

    if (!$stmt) {
        apiFail("Lỗi SQL INSERT ai_guide_versions: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iiissssssssssss",
        $aiId,
        $userId,
        $versionNumber,
        $title,
        $oldGuide,
        $newGuide,
        $promptTemplate,
        $useCases,
        $exercises,
        $weaknesses,
        $trendFeature,
        $tocJson,
        $sectionsJson,
        $diffSummary,
        $sourceFilesJson
    );

    if (!mysqli_stmt_execute($stmt)) {
        apiFail("Không lưu được guide version: " . mysqli_error($conn));
    }

    return mysqli_insert_id($conn);
}

function saveGuideSource($conn, $aiId, $userId, $file, $storedPath, $guide, $batch, $versionId)
{
    $stmt = mysqli_prepare($conn, "
        INSERT INTO ai_guide_sources(
            ai_tool_id,
            user_id,
            file_name,
            file_type,
            stored_path,
            file_size,
            import_batch,
            raw_content,
            generated_guide,
            guide_version_id
        )
        VALUES(?,?,?,?,?,?,?,?,?,?)
    ");

    if (!$stmt) {
        apiFail("Lỗi SQL INSERT ai_guide_sources: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "isssissssi",
        $aiId,
        $userId,
        $file["name"],
        $file["type"],
        $storedPath,
        $file["size"],
        $batch,
        $file["content"],
        $guide,
        $versionId
    );

    mysqli_stmt_execute($stmt);
}

try {
    $userId = apiUserId();
    $aiId = intval($_POST["ai_tool_id"] ?? 0);

    if ($aiId <= 0) {
        apiFail("Thiếu mã AI");
    }

    $ai = fetchOneById($conn, "ai_tools", $aiId);

    if (!$ai) {
        apiFail("Không tìm thấy AI trong bảng ai_tools");
    }

    $uploadedFiles = normalizeMultipleFiles("guide_files");
    $batch = "batch_" . date("Ymd_His") . "_" . uniqid();

    $contents = [];
    $sourceFiles = [];
    $savedOriginalFiles = [];

    foreach ($uploadedFiles as $rawFile) {
        $fileData = readUploadedGuideFile($rawFile);
        $stored = saveOriginalFile($rawFile, $aiId, $userId, $batch);

        $contents[] = "===== FILE: " . $fileData["name"] . " =====\n" . $fileData["content"];

        $sourceFiles[] = [
            "name" => $fileData["name"],
            "type" => $fileData["type"],
            "size" => $fileData["size"],
            "stored_path" => $stored["stored_path"]
        ];

        $savedOriginalFiles[] = [
            "file" => $fileData,
            "stored_path" => $stored["stored_path"]
        ];
    }

    $allContent = implode("\n\n", $contents);
    $oldGuide = $ai["guide"] ?? "";

    $systemPrompt = '
Bạn là hệ thống biên soạn tài liệu cho web AI Trainer. Chỉ dùng bạn/tôi.
Nhiệm vụ: đọc nhiều file hướng dẫn, gộp nội dung, tách chương/mục, tạo guide hoàn chỉnh cho một công cụ AI.

Chỉ trả JSON hợp lệ, không markdown.

Bắt buộc trả đúng cấu trúc:
{
  "guide": "Hướng dẫn sử dụng đầy đủ, chia rõ chương/mục",
  "prompt_template": "Prompt mẫu tốt nhất",
  "use_cases": "Các trường hợp nên sử dụng",
  "exercises": "Danh sách bài tập thực hành, mỗi bài một dòng",
  "weaknesses": "Điểm yếu và lưu ý khi sử dụng",
  "trend_feature": "Điểm nổi bật ngắn gọn",
  "toc": [
    {"key":"chuong-1","title":"Tên chương","level":1}
  ],
  "sections": [
    {"key":"chuong-1","title":"Tên chương","content":"Nội dung chương","level":1}
  ],
  "diff_summary": "Tóm tắt điểm mới so với hướng dẫn cũ"
}
';

    $userPrompt =
        "Tên AI: " . ($ai["name"] ?? "") .
        "\nMô tả hiện tại:\n" . ($ai["description"] ?? "") .
        "\n\nHướng dẫn cũ:\n" . $oldGuide .
        "\n\nNội dung các file mới:\n" . $allContent;

    $aiResult = callLocalAI($userPrompt, $systemPrompt);

    if (!$aiResult["success"]) {
        apiFail($aiResult["error"] ?? "Không gọi được AI local", [
            "raw" => $aiResult["raw"] ?? null
        ]);
    }

    $json = extractJsonFromAIText($aiResult["reply"] ?? "");

    if (!$json) {
        apiFail("AI không trả JSON hợp lệ", [
            "raw" => $aiResult["reply"] ?? ""
        ]);
    }

    $fields = [
        "guide",
        "prompt_template",
        "use_cases",
        "exercises",
        "weaknesses",
        "trend_feature"
    ];

    $values = [];

    foreach ($fields as $field) {
        $values[$field] = trim($json[$field] ?? "");
    }

    $versionId = saveGuideVersion($conn, $aiId, $userId, $oldGuide, $json, $sourceFiles);

    foreach ($savedOriginalFiles as $item) {
        saveGuideSource(
            $conn,
            $aiId,
            $userId,
            $item["file"],
            $item["stored_path"],
            $values["guide"],
            $batch,
            $versionId
        );
    }

    $stmt = mysqli_prepare($conn, "
        UPDATE ai_tools
        SET guide = ?,
            prompt_template = ?,
            use_cases = ?,
            exercises = ?,
            weaknesses = ?,
            trend_feature = ?
        WHERE id = ?
    ");

    if (!$stmt) {
        apiFail("Lỗi SQL UPDATE ai_tools: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssssssi",
        $values["guide"],
        $values["prompt_template"],
        $values["use_cases"],
        $values["exercises"],
        $values["weaknesses"],
        $values["trend_feature"],
        $aiId
    );

    if (!mysqli_stmt_execute($stmt)) {
        apiFail("Không cập nhật được ai_tools: " . mysqli_error($conn));
    }

    apiOk([
        "message" => "Đã import nhiều file, tạo guide mới và lưu version thành công",
        "version_id" => $versionId,
        "data" => [
            "fields" => $values,
            "toc" => $json["toc"] ?? [],
            "sections" => $json["sections"] ?? [],
            "diff_summary" => $json["diff_summary"] ?? "",
            "source_files" => $sourceFiles
        ]
    ]);
} catch (Throwable $e) {
    apiFail("PHP Exception: " . $e->getMessage(), [
        "file" => $e->getFile(),
        "line" => $e->getLine()
    ]);
}
