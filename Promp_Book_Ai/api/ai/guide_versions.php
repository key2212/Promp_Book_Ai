<?php
require_once __DIR__ . "/../core/bootstrap.php";
require_once __DIR__ . "/../../config/connect.php";

try {
    apiUserId();

    $aiId = intval($_GET["ai_tool_id"] ?? 0);

    if ($aiId <= 0) {
        apiFail("Thiếu mã AI");
    }

    $stmt = mysqli_prepare($conn, "
        SELECT id, version_number, title, diff_summary, is_active, created_at
        FROM ai_guide_versions
        WHERE ai_tool_id = ?
        ORDER BY version_number DESC
    ");

    mysqli_stmt_bind_param($stmt, "i", $aiId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    apiOk([
        "data" => $data
    ]);
} catch (Throwable $e) {
    apiFail("PHP Exception: " . $e->getMessage());
}