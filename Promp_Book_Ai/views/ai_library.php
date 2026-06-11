<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

include __DIR__ . "/../config/connect.php";

$keyword = trim($_GET["q"] ?? "");
$tag = trim($_GET["tag"] ?? "");

$tags = [
    "study" => "Học tập",
    "code" => "Lập trình",
    "writing" => "Viết nội dung",
    "research" => "Nghiên cứu",
    "image" => "Tạo ảnh",
    "video" => "Tạo video",
    "office" => "Văn phòng",
    "data" => "Phân tích dữ liệu"
];

function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

function shortText($text, $length = 160)
{
    $text = trim(strip_tags($text ?? ""));

    if ($text === "") {
        return "Chưa có nội dung.";
    }

    if (function_exists("mb_strlen") && mb_strlen($text, "UTF-8") <= $length) {
        return $text;
    }

    if (!function_exists("mb_strlen") && strlen($text) <= $length) {
        return $text;
    }

    return function_exists("mb_substr")
        ? mb_substr($text, 0, $length, "UTF-8") . "..."
        : substr($text, 0, $length) . "...";
}

$sql = "
    SELECT *
    FROM ai_tools
    WHERE 1 = 1
";

$params = [];
$types = "";

if ($keyword !== "") {
    $sql .= "
        AND (
            name LIKE ?
            OR description LIKE ?
            OR tags LIKE ?
            OR guide LIKE ?
            OR use_cases LIKE ?
            OR prompt_template LIKE ?
        )
    ";

    $search = "%" . $keyword . "%";

    for ($i = 0; $i < 6; $i++) {
        $params[] = $search;
    }

    $types .= "ssssss";
}

if ($tag !== "") {
    $sql .= " AND tags LIKE ? ";
    $params[] = "%" . $tag . "%";
    $types .= "s";
}

$sql .= "
    ORDER BY
        rating DESC,
        CASE
            WHEN trend_rank IS NULL OR trend_rank = 0 THEN 9999
            ELSE trend_rank
        END ASC,
        id DESC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Lỗi SQL: " . mysqli_error($conn));
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$aiTools = [];

while ($row = mysqli_fetch_assoc($result)) {
    $aiTools[] = $row;
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Kho AI - Thư viện</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/style.css?v=40">
</head>

<body>

    <div class="library-layout">

        <!-- SIDEBAR -->
        <aside class="library-sidebar">

            <div class="library-top">

                <div class="library-badge">
                    <span>📚</span>
                    <span>Thư viện</span>
                </div>

                <a href="giaoDien.php" class="library-back-btn">
                    ← Về trang chính
                </a>

                <form method="GET" action="ai_library.php" class="library-search-box">

                    <input
                        type="text"
                        name="q"
                        value="<?php echo e($keyword); ?>"
                        placeholder="Tìm AI theo tên, mục đích...">

                    <?php if ($tag !== ""): ?>
                        <input
                            type="hidden"
                            name="tag"
                            value="<?php echo e($tag); ?>">
                    <?php endif; ?>

                    <button type="submit">
                        Tìm
                    </button>

                </form>

            </div>

            <div class="library-filter-title">
                Lọc theo lĩnh vực
            </div>

            <div class="library-tags">

                <a
                    class="<?php echo $tag === "" ? "active" : ""; ?>"
                    href="ai_library.php<?php echo $keyword !== "" ? "?q=" . urlencode($keyword) : ""; ?>">
                    Tất cả
                </a>

                <?php foreach ($tags as $key => $label): ?>
                    <?php
                    $queryParams = ["tag" => $key];

                    if ($keyword !== "") {
                        $queryParams["q"] = $keyword;
                    }

                    $tagUrl = "ai_library.php?" . http_build_query($queryParams);
                    ?>

                    <a
                        class="<?php echo $tag === $key ? "active" : ""; ?>"
                        href="<?php echo e($tagUrl); ?>">
                        <?php echo e($label); ?>
                    </a>
                <?php endforeach; ?>

            </div>

        </aside>

        <!-- MAIN CONTENT -->
        <main class="library-main">

            <div class="library-header">

                <div>
                    <h1>Kho AI</h1>

                    <p>
                        Bách khoa hướng dẫn sử dụng các công cụ AI phổ biến trong học tập,
                        lập trình, viết báo cáo và nghiên cứu.
                    </p>
                </div>

                <div class="library-count">
                    <?php echo count($aiTools); ?> AI
                </div>

            </div>

            <?php if ($keyword !== "" || $tag !== ""): ?>

                <div class="library-current-filter">

                    <?php if ($keyword !== ""): ?>
                        <span class="tag">
                            Từ khóa: <?php echo e($keyword); ?>
                        </span>
                    <?php endif; ?>

                    <?php if ($tag !== ""): ?>
                        <span class="tag">
                            Lĩnh vực: <?php echo e($tags[$tag] ?? $tag); ?>
                        </span>
                    <?php endif; ?>

                    <a href="ai_library.php" class="secondary-btn">
                        Xóa lọc
                    </a>

                </div>

            <?php endif; ?>

            <?php if (count($aiTools) === 0): ?>

                <div class="library-empty">


                    <h3>Chưa tìm thấy AI phù hợp</h3>

                    <p>
                        Hãy thử từ khóa khác, chọn lại lĩnh vực hoặc kiểm tra dữ liệu trong bảng
                        <strong>ai_tools</strong>.
                    </p>
                </div>

            <?php else: ?>

                <div class="ai-encyclopedia-grid">

                    <?php foreach ($aiTools as $ai): ?>

                        <?php
                        $aiId = intval($ai["id"]);
                        $aiName = $ai["name"] ?? "AI";
                        $rating = $ai["rating"] ?? "0";
                        $description = shortText($ai["description"] ?? "", 180);
                        $highlight = shortText(($ai["trend_feature"] ?? "") ?: ($ai["use_cases"] ?? ""), 140);
                        $promptTemplate = shortText($ai["prompt_template"] ?? "", 140);
                        $officialUrl = trim($ai["official_url"] ?? "");
                        $logoUrl = trim($ai["logo_url"] ?? "");
                        $tagList = explode(",", $ai["tags"] ?? "");
                        ?>

                        <article class="ai-encyclopedia-card">

                            <div class="ai-card-top">

                                <?php if ($logoUrl !== ""): ?>

                                    <img
                                        class="ai-card-logo"
                                        src="<?php echo e($logoUrl); ?>"
                                        alt="<?php echo e($aiName); ?>">

                                <?php else: ?>

                                    <div class="ai-card-logo-fallback">
                                        <?php echo e(function_exists("mb_substr") ? mb_substr($aiName, 0, 1, "UTF-8") : substr($aiName, 0, 1)); ?>
                                    </div>

                                <?php endif; ?>

                                <div class="ai-card-title-block">

                                    <h2>
                                        <?php echo e($aiName); ?>
                                    </h2>

                                    <div class="ai-rating">
                                        ⭐ <?php echo e($rating); ?>/10
                                    </div>

                                </div>

                            </div>

                            <p class="ai-description">
                                <?php echo e($description); ?>
                            </p>

                            <div class="ai-tags-line">

                                <?php foreach ($tagList as $oneTag): ?>
                                    <?php
                                    $oneTag = trim($oneTag);

                                    if ($oneTag === "") {
                                        continue;
                                    }
                                    ?>

                                    <span class="tag">
                                        <?php echo e($oneTag); ?>
                                    </span>

                                <?php endforeach; ?>

                            </div>

                            <div class="ai-section-mini">

                                <h4>
                                    Điểm nổi bật
                                </h4>

                                <p>
                                    <?php echo e($highlight); ?>
                                </p>

                            </div>

                            <div class="ai-section-mini">

                                <h4>
                                    Prompt mẫu
                                </h4>

                                <p>
                                    <?php echo e($promptTemplate); ?>
                                </p>

                            </div>

                            <div class="ai-actions">

                                <a class="primary-btn" href="ai_workspace.php?id=<?php echo $aiId; ?>&new=1">
                                    Workspace
                                </a>

                                <a
                                    class="secondary-btn"
                                    href="ai_detail.php?id=<?php echo $aiId; ?>">
                                    Xem chi tiết
                                </a>

                                <?php if ($officialUrl !== ""): ?>

                                    <a
                                        class="secondary-btn"
                                        href="<?php echo e($officialUrl); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer">
                                        Trang chính thức
                                    </a>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </main>

    </div>

</body>

</html>