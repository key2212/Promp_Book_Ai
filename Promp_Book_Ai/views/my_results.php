<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

include __DIR__ . "/../config/connect.php";

$userId = intval($_SESSION["user_id"]);

function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

function one($conn, $sql, $types = "", $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return null;
    }

    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result);
}

function allRows($conn, $sql, $types = "", $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return [];
    }

    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = $row;
    }

    return $data;
}

$exerciseSummary = one(
    $conn,
    "SELECT 
        COUNT(*) AS total_exercises,
        ROUND(AVG(score), 2) AS avg_score,
        COUNT(DISTINCT ai_tool_id) AS total_ai
     FROM user_exercise_results
     WHERE user_id = ?",
    "i",
    [$userId]
);

$promptSummary = one(
    $conn,
    "SELECT 
        COUNT(*) AS total_prompts,
        ROUND(AVG(score), 2) AS avg_prompt_score
     FROM prompt_history
     WHERE user_id = ?",
    "i",
    [$userId]
);

$messageSummary = one(
    $conn,
    "SELECT COUNT(*) AS total_messages
     FROM ai_practice_messages
     WHERE user_id = ?",
    "i",
    [$userId]
);

$favoriteAi = one(
    $conn,
    "SELECT 
        a.name,
        COUNT(r.id) AS total
     FROM user_exercise_results r
     LEFT JOIN ai_tools a ON r.ai_tool_id = a.id
     WHERE r.user_id = ?
     GROUP BY r.ai_tool_id, a.name
     ORDER BY total DESC
     LIMIT 1",
    "i",
    [$userId]
);

$aiProgress = allRows(
    $conn,
    "SELECT 
        a.id,
        a.name,
        a.logo_url,
        COUNT(r.id) AS total_exercises,
        ROUND(AVG(r.score), 2) AS avg_score,
        MAX(r.created_at) AS last_time
     FROM user_exercise_results r
     LEFT JOIN ai_tools a ON r.ai_tool_id = a.id
     WHERE r.user_id = ?
     GROUP BY r.ai_tool_id, a.id, a.name, a.logo_url
     ORDER BY total_exercises DESC, avg_score DESC",
    "i",
    [$userId]
);

$recentExercises = allRows(
    $conn,
    "SELECT 
        r.exercise_title,
        r.score,
        r.feedback,
        r.created_at,
        a.name AS ai_name
     FROM user_exercise_results r
     LEFT JOIN ai_tools a ON r.ai_tool_id = a.id
     WHERE r.user_id = ?
     ORDER BY r.id DESC
     LIMIT 8",
    "i",
    [$userId]
);

$recentPrompts = allRows(
    $conn,
    "SELECT 
        prompt,
        score,
        mode,
        feedback,
        created_at
     FROM prompt_history
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT 6",
    "i",
    [$userId]
);

$guideBookmarks = allRows(
    $conn,
    "SELECT 
        b.id,
        b.ai_tool_id,
        b.section_key,
        b.section_title,
        b.note,
        b.created_at,
        a.name AS ai_name,
        a.logo_url
     FROM ai_guide_bookmarks b
     LEFT JOIN ai_tools a ON b.ai_tool_id = a.id
     WHERE b.user_id = ?
     ORDER BY b.id DESC
     LIMIT 10",
    "i",
    [$userId]
);

$activeGuideVersions = allRows(
    $conn,
    "SELECT 
        v.id,
        v.ai_tool_id,
        v.version_number,
        v.title,
        v.diff_summary,
        v.created_at,
        a.name AS ai_name,
        a.logo_url
     FROM ai_guide_versions v
     LEFT JOIN ai_tools a ON v.ai_tool_id = a.id
     WHERE v.user_id = ?
     AND v.is_active = 1
     ORDER BY v.created_at DESC
     LIMIT 10",
    "i",
    [$userId]
);

$recentGuideVersions = allRows(
    $conn,
    "SELECT 
        v.id,
        v.ai_tool_id,
        v.version_number,
        v.title,
        v.diff_summary,
        v.is_active,
        v.created_at,
        a.name AS ai_name,
        a.logo_url
     FROM ai_guide_versions v
     LEFT JOIN ai_tools a ON v.ai_tool_id = a.id
     WHERE v.user_id = ?
     ORDER BY v.created_at DESC
     LIMIT 8",
    "i",
    [$userId]
);

$bookmarkSummary = one(
    $conn,
    "SELECT COUNT(*) AS total_bookmarks
     FROM ai_guide_bookmarks
     WHERE user_id = ?",
    "i",
    [$userId]
);

$guideVersionSummary = one(
    $conn,
    "SELECT COUNT(*) AS total_versions
     FROM ai_guide_versions
     WHERE user_id = ?",
    "i",
    [$userId]
);

$recentWeaknesses = allRows(
    $conn,
    "SELECT 
        r.exercise_title,
        r.score,
        r.feedback,
        r.created_at,
        a.id AS ai_id,
        a.name AS ai_name
     FROM user_exercise_results r
     LEFT JOIN ai_tools a ON r.ai_tool_id = a.id
     WHERE r.user_id = ?
     AND r.feedback IS NOT NULL
     AND r.feedback <> ''
     ORDER BY r.id DESC
     LIMIT 6",
    "i",
    [$userId]
);

$totalBookmarks = intval($bookmarkSummary["total_bookmarks"] ?? 0);
$totalGuideVersions = intval($guideVersionSummary["total_versions"] ?? 0);
$totalExercises = intval($exerciseSummary["total_exercises"] ?? 0);
$avgScore = $exerciseSummary["avg_score"] ?? 0;
$totalAi = intval($exerciseSummary["total_ai"] ?? 0);
$totalPrompts = intval($promptSummary["total_prompts"] ?? 0);
$avgPromptScore = $promptSummary["avg_prompt_score"] ?? 0;
$totalMessages = intval($messageSummary["total_messages"] ?? 0);
$favoriteAiName = $favoriteAi["name"] ?? "Chưa có dữ liệu";

?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Hồ sơ học AI</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=40">
</head>

<body>

    <div class="learning-profile-page">
        <div class="learning-header">
            <div>
                <a href="giaoDien.php" class="learning-back">← Về trang chính</a>

                <h1>Quá trình học tập </h1>

                <p>
                    Theo dõi quá trình học, luyện prompt, làm bài tập và tiến bộ khi sử dụng các công cụ AI.
                </p>
            </div>

            <div class="learning-actions">
                <a href="../api/results/export_learning_report.php?format=html" target="_blank">
                    Xem báo cáo
                </a>

                <a href="../api/results/export_learning_report.php?format=word">
                    Xuất Word
                </a>

                <a href="../api/results/export_learning_report.php?format=pdf" target="_blank">
                    Xuất PDF
                </a>
            </div>
        </div>

        <div class="learning-stat-grid">
            <div class="learning-stat-card">
                <span>Tổng bài tập</span>
                <strong><?php echo $totalExercises; ?></strong>
                <p>Bài thực hành đã lưu</p>
            </div>

            <div class="learning-stat-card">
                <span>Điểm trung bình</span>
                <strong><?php echo e($avgScore); ?>/10</strong>
                <p>Điểm bài tập AI</p>
            </div>

            <div class="learning-stat-card">
                <span>AI đã học</span>
                <strong><?php echo $totalAi; ?></strong>
                <p>Số công cụ đã luyện</p>
            </div>

            <div class="learning-stat-card">
                <span>Prompt đã luyện</span>
                <strong><?php echo $totalPrompts; ?></strong>
                <p>Điểm TB: <?php echo e($avgPromptScore); ?>/10</p>
            </div>

            <div class="learning-stat-card">
                <span>Tin nhắn</span>
                <strong><?php echo $totalMessages; ?></strong>
                <p>Hỏi đáp </p>
            </div>

            <div class="learning-stat-card">
                <span>AI học nhiều nhất</span>
                <strong><?php echo e($favoriteAiName); ?></strong>
            </div>

            <div class="learning-stat-card">
                <span>Bookmark hướng dẫn</span>
                <strong><?php echo $totalBookmarks; ?></strong>
            </div>

            <div class="learning-stat-card">
                <span>Bản hướng dẫn</span>
                <strong><?php echo $totalGuideVersions; ?></strong>
            </div>
        </div>

        <div class="learning-panel">
            <div class="learning-panel-header">
                <h2>Bản hướng dẫn đang học</h2>
                <p>Phiên bản hướng dẫn hiện đang được dùng trong từng AI.</p>
            </div>

            <?php if (count($activeGuideVersions) === 0): ?>
                <div class="learning-empty">
                    Chưa có bản hướng dẫn nào đang được ghi nhận.
                </div>
            <?php else: ?>
                <div class="learning-version-grid">
                    <?php foreach ($activeGuideVersions as $version): ?>
                        <div class="learning-version-card">
                            <div class="learning-version-top">
                                <?php if (!empty($version["logo_url"])): ?>
                                    <img
                                        class="learning-version-logo"
                                        src="<?php echo e($version["logo_url"]); ?>"
                                        alt="<?php echo e($version["ai_name"] ?? "AI"); ?>">
                                <?php else: ?>
                                    <div class="learning-ai-icon">
                                        <?php echo e(mb_substr($version["ai_name"] ?? "A", 0, 1, "UTF-8")); ?>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <h3><?php echo e($version["ai_name"] ?? "Không rõ AI"); ?></h3>
                                    <span>Version <?php echo e($version["version_number"]); ?></span>
                                </div>
                            </div>

                            <p>
                                <?php echo e($version["diff_summary"] ?: "Chưa có mô tả thay đổi cho version này."); ?>
                            </p>

                            <div class="learning-version-actions">
                                <a href="ai_workspace.php?id=<?php echo intval($version["ai_tool_id"]); ?>">
                                    Mở workspace
                                </a>
                            </div>

                            <small>
                                Cập nhật: <?php echo e($version["created_at"]); ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="learning-panel">
            <div class="learning-panel-header">
                <h2> Bookmark </h2>
            </div>

            <?php if (count($guideBookmarks) === 0): ?>
                <div class="learning-empty">
                    Chưa có bookmark
                </div>
            <?php else: ?>
                <div class="learning-bookmark-list">
                    <?php foreach ($guideBookmarks as $bookmark): ?>
                        <div class="learning-bookmark-item">
                            <div>
                                <h3>
                                    <?php echo e($bookmark["section_title"] ?: "Chưa có tiêu đề"); ?>
                                </h3>

                                <p>
                                    AI: <b><?php echo e($bookmark["ai_name"] ?? "Không rõ AI"); ?></b>
                                </p>

                                <?php if (!empty($bookmark["note"])): ?>
                                    <p class="learning-note">
                                        Ghi chú: <?php echo e($bookmark["note"]); ?>
                                    </p>
                                <?php endif; ?>

                                <small>
                                    Đã lưu: <?php echo e($bookmark["created_at"]); ?>
                                </small>
                            </div>

                            <a href="ai_workspace.php?id=<?php echo intval($bookmark["ai_tool_id"]); ?>#<?php echo e($bookmark["section_key"]); ?>">
                                Mở lại
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="learning-panel">
            <div class="learning-panel-header">
                <h2>Lịch sử</h2>
            </div>

            <?php if (count($recentGuideVersions) === 0): ?>
                <div class="learning-empty">
                    Chưa có lịch sử cập nhật.
                </div>
            <?php else: ?>
                <div class="learning-guide-history">
                    <?php foreach ($recentGuideVersions as $version): ?>
                        <div class="learning-guide-history-item">
                            <div>
                                <h3>
                                    <?php echo e($version["ai_name"] ?? "Không rõ AI"); ?>
                                    - Version <?php echo e($version["version_number"]); ?>

                                    <?php if (intval($version["is_active"]) === 1): ?>
                                        <span class="learning-active-badge">Đang dùng</span>
                                    <?php endif; ?>
                                </h3>

                                <p>
                                    <?php echo e($version["diff_summary"] ?: "Không có mô tả thay đổi."); ?>
                                </p>

                                <small>
                                    <?php echo e($version["created_at"]); ?>
                                </small>
                            </div>

                            <a href="ai_workspace.php?id=<?php echo intval($version["ai_tool_id"]); ?>">
                                Xem guide
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="learning-panel">
            <div class="learning-panel-header">
                <h2>⚠️ Điểm yếu / lưu ý gần đây</h2>
                <p>Các lỗi thường gặp khi luyện prompt và làm bài tập AI.</p>
            </div>

            <?php if (count($recentWeaknesses) === 0): ?>
                <div class="learning-empty">
                    Chưa có dữ liệu điểm yếu.
                </div>
            <?php else: ?>
                <div class="learning-weakness-list">
                    <?php foreach ($recentWeaknesses as $item): ?>
                        <div class="learning-weakness-item">
                            <h3>
                                <?php echo e($item["ai_name"] ?? "Không rõ AI"); ?>
                                - <?php echo e($item["exercise_title"]); ?>
                            </h3>

                            <p>
                                <?php echo nl2br(e($item["feedback"])); ?>
                            </p>

                            <div class="learning-weakness-footer">
                                <span>Điểm: <?php echo e($item["score"]); ?>/10</span>

                                <a href="ai_workspace.php?id=<?php echo intval($item["ai_id"]); ?>">
                                    Luyện lại
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="learning-section">

            <div class="learning-section-header">
                <h2>Tiến độ theo từng AI</h2>
            </div>

            <?php if (count($aiProgress) === 0): ?>
                <div class="learning-empty">
                    Chưa có dữ liệu tiến độ. Hãy vào một phòng học AI và làm bài thực hành.
                </div>
            <?php else: ?>
                <div class="ai-progress-list">
                    <?php foreach ($aiProgress as $ai): ?>
                        <?php
                        $avg = floatval($ai["avg_score"] ?? 0);
                        $percent = max(0, min(100, $avg * 10));
                        ?>

                        <div class="ai-progress-card">
                            <div class="ai-progress-top">
                               <?php if (!empty($ai["logo_url"])): ?>
    <img
        class="ai-progress-logo"
        src="<?php echo e($ai["logo_url"]); ?>"
        alt="<?php echo e($ai["name"] ?: "AI"); ?>"
    >
<?php else: ?>
                                    <div class="ai-progress-logo">
                                        <?php echo e(mb_substr($ai["name"] ?: "A", 0, 1, "UTF-8")); ?>
                                    </div>
                                <?php endif; ?>

                                <div>
                                    <h3><?php echo e($ai["name"] ?: "AI chưa rõ"); ?></h3>
                                    <p><?php echo e($ai["total_exercises"]); ?> bài tập · Điểm TB <?php echo e($ai["avg_score"]); ?>/10</p>
                                </div>

                            </div>

                            <div class="progress-bar">
                                <div style="width:<?php echo $percent; ?>%"></div>
                            </div>

                            <p class="learning-muted">
                                Lần học gần nhất: <?php echo e($ai["last_time"]); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="learning-two-columns">

            <div class="learning-section">
                <h2>Bài tập gần đây</h2>

                <?php if (count($recentExercises) === 0): ?>
                    <div class="learning-empty">Chưa có bài tập nào.</div>
                <?php else: ?>
                    <?php foreach ($recentExercises as $row): ?>
                        <div class="learning-item-card">
                            <div class="learning-item-top">
                                <strong><?php echo e($row["ai_name"] ?: "AI chưa rõ"); ?></strong>
                                <span><?php echo e($row["score"]); ?>/10</span>
                            </div>

                            <h3><?php echo e($row["exercise_title"]); ?></h3>

                            <p><?php echo nl2br(e($row["feedback"])); ?></p>

                            <div class="learning-muted">
                                <?php echo e($row["created_at"]); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="learning-section">
                <h2>Prompt đã luyện gần đây</h2>

                <?php if (count($recentPrompts) === 0): ?>
                    <div class="learning-empty">Chưa có prompt nào được đánh giá.</div>
                <?php else: ?>
                    <?php foreach ($recentPrompts as $row): ?>
                        <div class="learning-item-card">
                            <div class="learning-item-top">
                                <strong><?php echo e($row["mode"] === "smart" ? "Thông minh" : "Nhanh"); ?></strong>
                                <span><?php echo e($row["score"]); ?>/10</span>
                            </div>

                            <p><?php echo e(mb_substr($row["prompt"], 0, 180, "UTF-8")); ?>...</p>

                            <div class="learning-muted">
                                <?php echo e($row["created_at"]); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>