<?php

session_start();

include __DIR__ . "../../config/connect.php";
include __DIR__ . "../../config/env.php";
include __DIR__ . "../../api/ai/local_ai.php";

function checkStatus($condition)
{
    return $condition
        ? "<span class='ok'>OK</span>"
        : "<span class='bad'>LỖI</span>";
}

function tableExists($conn, $tableName)
{
    $tableName = mysqli_real_escape_string($conn, $tableName);

    $sql = "SHOW TABLES LIKE '$tableName'";
    $result = mysqli_query($conn, $sql);

    return $result && mysqli_num_rows($result) > 0;
}

function columnExists($conn, $tableName, $columnName)
{
    $tableName = mysqli_real_escape_string($conn, $tableName);
    $columnName = mysqli_real_escape_string($conn, $columnName);

    $sql = "SHOW COLUMNS FROM `$tableName` LIKE '$columnName'";
    $result = mysqli_query($conn, $sql);

    return $result && mysqli_num_rows($result) > 0;
}

$requiredTables = [
    "users",
    "ai_tools",
    "conversations",
    "messages",
    "prompt_history",
    "user_preferences",
    "user_exercise_results",
    "ai_practice_messages",
    "ai_guide_sources"
];

$requiredAiToolColumns = [
    "id",
    "name",
    "logo_url",
    "description",
    "guide",
    "tags",
    "rating",
    "prompt_template",
    "use_cases",
    "exercises",
    "weaknesses",
    "official_url",
    "api_url",
    "trend_feature",
    "trend_score",
    "trend_rank"
];

$aiTest = testLocalAIConnection();

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kiểm tra hệ thống AI Trainer</title>

    <style>
        body{
            margin:0;
            font-family:Arial;
            background:#0f172a;
            color:white;
            padding:30px;
        }

        h1{
            margin-top:0;
        }

        .box{
            background:#1e293b;
            border:1px solid #334155;
            border-radius:16px;
            padding:20px;
            margin-bottom:20px;
        }

        table{
            width:100%;
            border-collapse:collapse;
            margin-top:10px;
        }

        th,td{
            border-bottom:1px solid #334155;
            padding:10px;
            text-align:left;
        }

        .ok{
            color:#22c55e;
            font-weight:bold;
        }

        .bad{
            color:#ef4444;
            font-weight:bold;
        }

        .warn{
            color:#facc15;
            font-weight:bold;
        }

        code{
            background:#020617;
            padding:3px 6px;
            border-radius:6px;
        }

        pre{
            background:#020617;
            padding:15px;
            border-radius:12px;
            overflow:auto;
            white-space:pre-wrap;
        }

        a{
            color:#60a5fa;
        }
    </style>
</head>
<body>

<h1>🛠 Kiểm tra hệ thống AI Trainer</h1>

<div class="box">
    <h2>1. Cấu hình PHP</h2>

    <table>
        <tr>
            <th>Mục kiểm tra</th>
            <th>Trạng thái</th>
            <th>Ghi chú</th>
        </tr>

        <tr>
            <td>Phiên bản PHP</td>
            <td><?php echo phpversion(); ?></td>
            <td>Nên dùng PHP 7.4 trở lên</td>
        </tr>

        <tr>
            <td>mysqli</td>
            <td><?php echo checkStatus(function_exists("mysqli_connect")); ?></td>
            <td>Dùng để kết nối MySQL</td>
        </tr>

        <tr>
            <td>curl</td>
            <td><?php echo checkStatus(function_exists("curl_init")); ?></td>
            <td>Dùng để gọi Ollama / LM Studio</td>
        </tr>

        <tr>
            <td>ZipArchive</td>
            <td><?php echo checkStatus(class_exists("ZipArchive")); ?></td>
            <td>Cần để đọc file .docx khi import guide</td>
        </tr>
    </table>
</div>

<div class="box">
    <h2>2. Cấu hình AI</h2>

    <table>
        <tr>
            <th>Mục</th>
            <th>Giá trị</th>
        </tr>

        <tr>
            <td>AI_PROVIDER</td>
            <td><code><?php echo defined("AI_PROVIDER") ? AI_PROVIDER : "Chưa khai báo"; ?></code></td>
        </tr>

        <tr>
            <td>OLLAMA_URL</td>
            <td><code><?php echo defined("OLLAMA_URL") ? OLLAMA_URL : "Chưa khai báo"; ?></code></td>
        </tr>

        <tr>
            <td>OLLAMA_MODEL</td>
            <td><code><?php echo defined("OLLAMA_MODEL") ? OLLAMA_MODEL : "Chưa khai báo"; ?></code></td>
        </tr>

        <tr>
            <td>LMSTUDIO_URL</td>
            <td><code><?php echo defined("LMSTUDIO_URL") ? LMSTUDIO_URL : "Chưa khai báo"; ?></code></td>
        </tr>

        <tr>
            <td>LMSTUDIO_MODEL</td>
            <td><code><?php echo defined("LMSTUDIO_MODEL") ? LMSTUDIO_MODEL : "Chưa khai báo"; ?></code></td>
        </tr>
    </table>
</div>

<div class="box">
    <h2>3. Test gọi AI local</h2>

    <?php if ($aiTest["success"]): ?>
        <p><?php echo checkStatus(true); ?> Gọi AI thành công.</p>
        <p>Provider: <code><?php echo htmlspecialchars($aiTest["provider"]); ?></code></p>
        <p>Phản hồi:</p>
        <pre><?php echo htmlspecialchars($aiTest["reply"]); ?></pre>
    <?php else: ?>
        <p><?php echo checkStatus(false); ?> Gọi AI thất bại.</p>
        <pre><?php echo htmlspecialchars($aiTest["error"]); ?></pre>

        <p class="warn">Cách sửa nhanh nếu dùng Ollama:</p>
        <pre>
            ollama serve
            ollama list
            ollama pull qwen2.5:7b
        </pre>

        <p class="warn">Cách sửa nhanh nếu dùng LM Studio:</p>
        <pre>
            1. Mở LM Studio
            2. Load model
            3. Bật Local Server
            4. Kiểm tra port 1234
        </pre>
    <?php endif; ?>
</div>

<div class="box">
    <h2>4. Kiểm tra bảng database</h2>

    <table>
        <tr>
            <th>Bảng</th>
            <th>Trạng thái</th>
        </tr>

        <?php foreach ($requiredTables as $table): ?>
            <tr>
                <td><code><?php echo $table; ?></code></td>
                <td><?php echo checkStatus(tableExists($conn, $table)); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="box">
    <h2>5. Kiểm tra cột bảng ai_tools</h2>

    <table>
        <tr>
            <th>Cột</th>
            <th>Trạng thái</th>
        </tr>

        <?php foreach ($requiredAiToolColumns as $column): ?>
            <tr>
                <td><code><?php echo $column; ?></code></td>
                <td><?php echo checkStatus(columnExists($conn, "ai_tools", $column)); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="box">
    <h2>6. Session đăng nhập</h2>

    <?php if (isset($_SESSION['user_id'])): ?>
        <p><?php echo checkStatus(true); ?> Đang đăng nhập.</p>
        <p>User ID: <code><?php echo intval($_SESSION['user_id']); ?></code></p>
        <p>Username: <code><?php echo htmlspecialchars($_SESSION['username'] ?? ""); ?></code></p>
        <p>Role: <code><?php echo htmlspecialchars($_SESSION['role'] ?? ""); ?></code></p>
    <?php else: ?>
        <p><?php echo checkStatus(false); ?> Chưa đăng nhập.</p>
        <p><a href="login.php">Đi tới trang đăng nhập</a></p>
    <?php endif; ?>
</div>

</body>
</html>