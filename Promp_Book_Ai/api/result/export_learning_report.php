<?php
session_start();

include __DIR__ . "/../../config/connect.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../views/login.php");
    exit;
}

$userId = intval($_SESSION["user_id"]);
$username = $_SESSION["username"] ?? "Người dùng";
$format = $_GET["format"] ?? "html";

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

$summary = one(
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

$aiProgress = allRows(
    $conn,
    "SELECT 
        a.name,
        COUNT(r.id) AS total_exercises,
        ROUND(AVG(r.score), 2) AS avg_score,
        MAX(r.created_at) AS last_time
     FROM user_exercise_results r
     LEFT JOIN ai_tools a ON r.ai_tool_id = a.id
     WHERE r.user_id = ?
     GROUP BY r.ai_tool_id, a.name
     ORDER BY total_exercises DESC, avg_score DESC",
    "i",
    [$userId]
);

$recentExercises = allRows(
    $conn,
    "SELECT 
        r.exercise_title,
        r.user_answer,
        r.score,
        r.feedback,
        r.created_at,
        a.name AS ai_name
     FROM user_exercise_results r
     LEFT JOIN ai_tools a ON r.ai_tool_id = a.id
     WHERE r.user_id = ?
     ORDER BY r.id DESC
     LIMIT 10",
    "i",
    [$userId]
);

$bestPrompt = one(
    $conn,
    "SELECT prompt, score, feedback, better_prompt, created_at
     FROM prompt_history
     WHERE user_id = ?
     ORDER BY score DESC, id DESC
     LIMIT 1",
    "i",
    [$userId]
);

$totalExercises = intval($summary["total_exercises"] ?? 0);
$avgScore = $summary["avg_score"] ?? 0;
$totalAi = intval($summary["total_ai"] ?? 0);
$totalPrompts = intval($promptSummary["total_prompts"] ?? 0);
$avgPromptScore = $promptSummary["avg_prompt_score"] ?? 0;

if ($format === "word") {
    header("Content-Type: application/msword; charset=utf-8");
    header("Content-Disposition: attachment; filename=bao_cao_hoc_ai.doc");
} else {
    header("Content-Type: text/html; charset=utf-8");
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo học AI</title>

    <style>
        body{
            font-family:Arial;
            line-height:1.6;
            color:#111827;
            padding:30px;
        }

        h1,h2{
            color:#1d4ed8;
        }

        .box{
            border:1px solid #cbd5e1;
            border-radius:12px;
            padding:16px;
            margin-bottom:18px;
        }

        table{
            width:100%;
            border-collapse:collapse;
            margin-top:12px;
        }

        th,td{
            border:1px solid #cbd5e1;
            padding:10px;
            text-align:left;
            vertical-align:top;
        }

        th{
            background:#dbeafe;
        }

        .muted{
            color:#64748b;
        }

        @media print{
            button{
                display:none;
            }
        }
    </style>
</head>

<body>

<button onclick="window.print()">In / Lưu PDF</button>

<h1>Báo cáo quá trình học AI</h1>

<p><b>Tên user:</b> <?php echo e($username); ?></p>
<p><b>Ngày tạo báo cáo:</b> <?php echo date("d/m/Y H:i"); ?></p>

<div class="box">
    <h2>1. Tổng quan</h2>

    <p><b>Tổng số bài tập đã làm:</b> <?php echo $totalExercises; ?></p>
    <p><b>Điểm trung bình bài tập:</b> <?php echo e($avgScore); ?>/10</p>
    <p><b>Số AI đã học:</b> <?php echo $totalAi; ?></p>
    <p><b>Số prompt đã luyện:</b> <?php echo $totalPrompts; ?></p>
    <p><b>Điểm prompt trung bình:</b> <?php echo e($avgPromptScore); ?>/10</p>
</div>

<div class="box">
    <h2>2. Tiến độ theo từng AI</h2>

    <?php if (count($aiProgress) === 0): ?>
        <p class="muted">Chưa có dữ liệu học theo AI.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>AI đã học</th>
                <th>Số bài tập</th>
                <th>Điểm trung bình</th>
                <th>Lần học gần nhất</th>
            </tr>

            <?php foreach ($aiProgress as $row): ?>
                <tr>
                    <td><?php echo e($row["name"] ?: "AI chưa rõ"); ?></td>
                    <td><?php echo e($row["total_exercises"]); ?></td>
                    <td><?php echo e($row["avg_score"]); ?>/10</td>
                    <td><?php echo e($row["last_time"]); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="box">
    <h2>3. Bài tập đã làm gần đây</h2>

    <?php if (count($recentExercises) === 0): ?>
        <p class="muted">Chưa có bài tập nào.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>AI</th>
                <th>Bài tập</th>
                <th>Điểm</th>
                <th>Nhận xét</th>
                <th>Ngày</th>
            </tr>

            <?php foreach ($recentExercises as $row): ?>
                <tr>
                    <td><?php echo e($row["ai_name"] ?: "AI chưa rõ"); ?></td>
                    <td><?php echo e($row["exercise_title"]); ?></td>
                    <td><?php echo e($row["score"]); ?>/10</td>
                    <td><?php echo nl2br(e($row["feedback"])); ?></td>
                    <td><?php echo e($row["created_at"]); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="box">
    <h2>4. Prompt tốt nhất</h2>

    <?php if (!$bestPrompt): ?>
        <p class="muted">Chưa có prompt nào được đánh giá.</p>
    <?php else: ?>
        <p><b>Điểm:</b> <?php echo e($bestPrompt["score"]); ?>/10</p>
        <p><b>Prompt:</b></p>
        <p><?php echo nl2br(e($bestPrompt["prompt"])); ?></p>

        <p><b>Góp ý:</b></p>
        <p><?php echo nl2br(e($bestPrompt["feedback"])); ?></p>

        <p><b>Prompt gợi ý tốt hơn:</b></p>
        <p><?php echo nl2br(e($bestPrompt["better_prompt"])); ?></p>
    <?php endif; ?>
</div>

<div class="box">
    <h2>5. Điểm cần cải thiện</h2>

    <ul>
        <li>Luyện thêm prompt có đủ vai trò, mục tiêu, bối cảnh và đầu ra mong muốn.</li>
        <li>Làm thêm bài tập thực hành trong từng phòng học AI.</li>
        <li>So sánh điểm qua từng tuần để theo dõi tiến bộ.</li>
    </ul>
</div>

<div class="box">
    <h2>6. Kế hoạch tuần sau</h2>

    <ul>
        <li>Chọn 2 AI cần học sâu nhất.</li>
        <li>Mỗi AI làm ít nhất 3 bài tập thực hành.</li>
        <li>Luyện ít nhất 5 prompt theo chế độ nhanh và 2 prompt theo chế độ thông minh.</li>
        <li>Xuất báo cáo cuối tuần để tự đánh giá tiến bộ.</li>
    </ul>
</div>

<?php if ($format === "pdf"): ?>
    <script>
        window.onload = function(){
            window.print();
        };
    </script>
<?php endif; ?>

</body>
</html>