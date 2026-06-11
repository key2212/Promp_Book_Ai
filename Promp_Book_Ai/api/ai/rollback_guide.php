<?php
require_once __DIR__ . "/../core/bootstrap.php";
require_once __DIR__ . "/../../config/connect.php";

try {
    $userId = apiUserId();

    $versionId = intval($_POST["version_id"] ?? 0);

    if ($versionId <= 0) {
        apiFail("Thiếu version cần rollback");
    }

    $stmt = mysqli_prepare($conn, "
        SELECT *
        FROM ai_guide_versions
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $versionId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $version = mysqli_fetch_assoc($result);

    if (!$version) {
        apiFail("Không tìm thấy version");
    }

    $aiId = intval($version["ai_tool_id"]);

    mysqli_query($conn, "
        UPDATE ai_guide_versions
        SET is_active = 0
        WHERE ai_tool_id = " . $aiId
    );

    $updateTool = mysqli_prepare($conn, "
        UPDATE ai_tools
        SET guide = ?,
            prompt_template = ?,
            use_cases = ?,
            exercises = ?,
            weaknesses = ?,
            trend_feature = ?
        WHERE id = ?
    ");

    mysqli_stmt_bind_param(
        $updateTool,
        "ssssssi",
        $version["new_guide"],
        $version["prompt_template"],
        $version["use_cases"],
        $version["exercises"],
        $version["weaknesses"],
        $version["trend_feature"],
        $aiId
    );

    if (!mysqli_stmt_execute($updateTool)) {
        apiFail("Không rollback được ai_tools: " . mysqli_error($conn));
    }

    $active = mysqli_prepare($conn, "
        UPDATE ai_guide_versions
        SET is_active = 1
        WHERE id = ?
    ");

    mysqli_stmt_bind_param($active, "i", $versionId);
    mysqli_stmt_execute($active);

    apiOk([
        "message" => "Đã rollback hướng dẫn về version cũ",
        "ai_tool_id" => $aiId
    ]);
} catch (Throwable $e) {
    apiFail("PHP Exception: " . $e->getMessage());
}