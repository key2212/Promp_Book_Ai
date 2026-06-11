<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

include __DIR__ . "/../config/connect.php";

$userRole = $_SESSION['role'] ?? '';

if ($userRole === "") {
    $uid = intval($_SESSION['user_id']);

    $stmtRole = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmtRole, "i", $uid);
    mysqli_stmt_execute($stmtRole);

    $roleResult = mysqli_stmt_get_result($stmtRole);
    $roleRow = mysqli_fetch_assoc($roleResult);

    $userRole = $roleRow['role'] ?? 'user';
}

if ($userRole !== "admin") {
    echo "chưa có quyền admin.";
    exit;
}

$editId = intval($_GET['edit'] ?? 0);
$message = "";


// XÓA AI
if (isset($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);

    $stmt = mysqli_prepare($conn, "DELETE FROM ai_tools WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $deleteId);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: admin_ai_tools.php?msg=deleted");
        exit;
    } else {
        $message = "Xóa thất bại.";
    }
}

// THÊM / SỬA AI

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $logo_url = trim($_POST['logo_url'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $guide = trim($_POST['guide'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $rating = floatval($_POST['rating'] ?? 0);
    $prompt_template = trim($_POST['prompt_template'] ?? '');
    $use_cases = trim($_POST['use_cases'] ?? '');
    $exercises = trim($_POST['exercises'] ?? '');
    $weaknesses = trim($_POST['weaknesses'] ?? '');
    $official_url = trim($_POST['official_url'] ?? '');
    $api_url = trim($_POST['api_url'] ?? '');
    $trend_feature = trim($_POST['trend_feature'] ?? '');
    $trend_score = floatval($_POST['trend_score'] ?? 0);
    $trend_rank = intval($_POST['trend_rank'] ?? 0);

    if ($name === "") {
        $message = "Tên không được để trống.";
    } else {
        if ($id > 0) {
            $sql = "
            UPDATE ai_tools
            SET
                name = ?,
                logo_url = ?,
                description = ?,
                guide = ?,
                tags = ?,
                rating = ?,
                prompt_template = ?,
                use_cases = ?,
                exercises = ?,
                weaknesses = ?,
                official_url = ?,
                api_url = ?,
                trend_feature = ?,
                trend_score = ?,
                trend_rank = ?
            WHERE id = ?
            ";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "sssssdsisssssdii",
                $name,
                $logo_url,
                $description,
                $guide,
                $tags,
                $rating,
                $prompt_template,
                $use_cases,
                $exercises,
                $weaknesses,
                $official_url,
                $api_url,
                $trend_feature,
                $trend_score,
                $trend_rank,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: admin_ai_tools.php?msg=updated");
                exit;
            } else {
                $message = "Cập nhật thất bại: " . mysqli_error($conn);
            }

        } else {
            $sql = "
            INSERT INTO ai_tools(
                name,
                logo_url,
                description,
                guide,
                tags,
                rating,
                prompt_template,
                use_cases,
                exercises,
                weaknesses,
                official_url,
                api_url,
                trend_feature,
                trend_score,
                trend_rank
            )
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "sssssdsisssssdi",
                $name,
                $logo_url,
                $description,
                $guide,
                $tags,
                $rating,
                $prompt_template,
                $use_cases,
                $exercises,
                $weaknesses,
                $official_url,
                $api_url,
                $trend_feature,
                $trend_score,
                $trend_rank
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: admin_ai_tools.php?msg=created");
                exit;
            } else {
                $message = "Thêm thất bại: " . mysqli_error($conn);
            }
        }
    }
}

// LẤY AI ĐANG SỬA
$editAI = [
    "id" => 0,
    "name" => "",
    "logo_url" => "",
    "description" => "",
    "guide" => "",
    "tags" => "",
    "rating" => 0,
    "prompt_template" => "",
    "use_cases" => "",
    "exercises" => "",
    "weaknesses" => "",
    "official_url" => "",
    "api_url" => "",
    "trend_feature" => "",
    "trend_score" => 0,
    "trend_rank" => 0
];
if ($editId > 0) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM ai_tools WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);

    $editResult = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($editResult);

    if ($row) {
        $editAI = $row;
    }
}

// DANH SÁCH AI
$listResult = mysqli_query($conn, "
SELECT id, name, logo_url, tags, rating, trend_rank
FROM ai_tools
ORDER BY id DESC
");
$aiList = [];
while ($row = mysqli_fetch_assoc($listResult)) {
    $aiList[] = $row;
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === "created") $message = "Đã thêm";
    if ($_GET['msg'] === "updated") $message = "Đã cập nhật";
    if ($_GET['msg'] === "deleted") $message = "Đã xóa";
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản trị Kho AI</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=21">
</head>

<body>
<div class="admin-ai-layout">
    <div class="admin-ai-sidebar">
    <div class="admin-brand">
        <h1>Quản trị thư viện</h1>
    </div>

    <div class="admin-nav">
        <a href="giaoDien.php">← Về trang chủ</a>
        <a href="ai_library.php">📚 Kho AI</a>
        <a href="#add-ai">＋ Thêm AI mới</a>
    </div>

    <p class="admin-subtitle">
        Nhập dữ liệu cho database.
    </p>
</div>
    <main class="admin-ai-main">
        <?php if ($message !== ""): ?>
            <div class="admin-message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="admin-form-box">
            <h2>
                <?php echo intval($editAI['id']) > 0 ? "Sửa" : "Thêm"; ?>
            </h2>
            <form method="POST">
                <input type="hidden" name="id" value="<?php echo intval($editAI['id']); ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Tên</label>
                        <input
                            type="text"
                            name="name"
                            value="<?php echo htmlspecialchars($editAI['name']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Logo URL</label>
                        <input
                            type="text"
                            name="logo_url"
                            value="<?php echo htmlspecialchars($editAI['logo_url']); ?>"
                            placeholder="https://..."
                        >
                    </div>

                    <div class="form-group">
                        <label>Tags</label>
                        <input
                            type="text"
                            name="tags"
                            value="<?php echo htmlspecialchars($editAI['tags']); ?>"
                            placeholder="study,code,writing"
                        >
                    </div>

                    <div class="form-group">
                        <label>Rating</label>
                        <input
                            type="number"
                            step="0.1"
                            min="0"
                            max="10"
                            name="rating"
                            value="<?php echo htmlspecialchars($editAI['rating']); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label>Trend Score</label>
                        <input
                            type="number"
                            step="0.1"
                            min="0"
                            max="10"
                            name="trend_score"
                            value="<?php echo htmlspecialchars($editAI['trend_score']); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label>Trend Rank</label>
                        <input
                            type="number"
                            name="trend_rank"
                            value="<?php echo htmlspecialchars($editAI['trend_rank']); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label>Official URL</label>
                        <input
                            type="text"
                            name="official_url"
                            value="<?php echo htmlspecialchars($editAI['official_url']); ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label>API URL</label>
                        <input
                            type="text"
                            name="api_url"
                            value="<?php echo htmlspecialchars($editAI['api_url']); ?>"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label>Mô tả</label>
                    <textarea name="description" rows="4"><?php echo htmlspecialchars($editAI['description']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Điểm nổi bật / tính năng thịnh hành</label>
                    <textarea name="trend_feature" rows="3"><?php echo htmlspecialchars($editAI['trend_feature']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Hướng dẫn sử dụng</label>
                    <textarea name="guide" rows="6"><?php echo htmlspecialchars($editAI['guide']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Prompt mẫu</label>
                    <textarea name="prompt_template" rows="5"><?php echo htmlspecialchars($editAI['prompt_template']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Use cases</label>
                    <textarea name="use_cases" rows="4"><?php echo htmlspecialchars($editAI['use_cases']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Bài tập thực hành</label>
                    <textarea name="exercises" rows="4"><?php echo htmlspecialchars($editAI['exercises']); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Điểm yếu / lưu ý</label>
                    <textarea name="weaknesses" rows="4"><?php echo htmlspecialchars($editAI['weaknesses']); ?></textarea>
                </div>

                <button class="admin-save-btn" type="submit">
                    <?php echo intval($editAI['id']) > 0 ? "Cập nhật" : "Thêm"; ?>
                </button>

            </form>
        </div>

        <div class="admin-list-box">
            <h2>Danh sách AI hiện có</h2>
            <table class="admin-ai-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Logo</th>
                        <th>Tên </th>
                        <th>Tags</th>
                        <th>Rating</th>
                        <th>Rank</th>
                        <th>Hành động</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($aiList as $ai): ?>
                        <tr>
                            <td><?php echo intval($ai['id']); ?></td>

                            <td>
                                <?php if (!empty($ai['logo_url'])): ?>
                                    <img class="admin-table-logo" src="<?php echo htmlspecialchars($ai['logo_url']); ?>">
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>

                            <td><?php echo htmlspecialchars($ai['name']); ?></td>
                            <td><?php echo htmlspecialchars($ai['tags']); ?></td>
                            <td><?php echo htmlspecialchars($ai['rating']); ?></td>
                            <td><?php echo htmlspecialchars($ai['trend_rank']); ?></td>

                            <td>
                                <a href="admin_ai_tools.php?edit=<?php echo intval($ai['id']); ?>">
                                    Sửa
                                </a>
                                |
                                <a
                                    href="admin_ai_tools.php?delete=<?php echo intval($ai['id']); ?>"
                                    onclick="return confirm('chắc chắn muốn xóa AI này?')"
                                >
                                    Xóa
                                </a>

                                |

                                <a href="ai_workspace.php?id=<?php echo intval($ai['id']); ?>">
                                    Workspace
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>