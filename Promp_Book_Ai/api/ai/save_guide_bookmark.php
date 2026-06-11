<?php
require_once __DIR__ . "/../core/bootstrap.php";
require_once __DIR__ . "/../../config/connect.php";

try {
    $userId = apiUserId();

    $aiId = intval($_POST["ai_tool_id"] ?? 0);
    $sectionKey = trim($_POST["section_key"] ?? "");
    $sectionTitle = trim($_POST["section_title"] ?? "");
    $note = trim($_POST["note"] ?? "");

    if ($aiId <= 0 || $sectionTitle === "") {
        apiFail("Thiếu dữ liệu bookmark");
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO ai_guide_bookmarks(user_id, ai_tool_id, section_key, section_title, note)
        VALUES(?,?,?,?,?)
    ");

    if (!$stmt) {
        apiFail("Lỗi SQL bookmark: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "iisss", $userId, $aiId, $sectionKey, $sectionTitle, $note);

    if (!mysqli_stmt_execute($stmt)) {
        apiFail("Không lưu được bookmark: " . mysqli_error($conn));
    }

    apiOk([
        "message" => "Đã bookmark phần quan trọng"
    ]);
} catch (Throwable $e) {
    apiFail("PHP Exception: " . $e->getMessage());
}