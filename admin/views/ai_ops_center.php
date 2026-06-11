<?php
/*
    ADMIN AI OPS CENTER
    Vị trí file:
        LTUDWEB/admin/views/ai_ops_center.php

    CSS:
        LTUDWEB/admin/css/ai_ops_center.css

    File này chỉ dành cho admin.
    Nó không sửa giao diện chính, chỉ mượn kết nối DB và local_ai.php từ Promp_Book_Ai.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* =========================
   1. KẾT NỐI PROJECT CHÍNH
========================= */
$mainProjectRoot = realpath(__DIR__ . "/../../Promp_Book_Ai");

if ($mainProjectRoot === false) {
    die("Không tìm thấy thư mục Promp_Book_Ai. Cấu trúc đúng: LTUDWEB/admin và LTUDWEB/Promp_Book_Ai cùng cấp.");
}

$connectFile = $mainProjectRoot . "/config/connect.php";
$localAIFile = $mainProjectRoot . "/api/ai/local_ai.php";

if (!file_exists($connectFile)) {
    die("Không tìm thấy Promp_Book_Ai/config/connect.php");
}

if (!file_exists($localAIFile)) {
    die("Không tìm thấy Promp_Book_Ai/api/ai/local_ai.php");
}

require_once $connectFile;
require_once $localAIFile;

/* =========================
   2. CHỈ ADMIN ĐƯỢC VÀO
========================= */
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../Promp_Book_Ai/views/login.php");
    exit;
}

$userId = intval($_SESSION["user_id"]);
$username = $_SESSION["username"] ?? "Người dùng";
$role = $_SESSION["role"] ?? "user";

if ($role !== "admin") {
    http_response_code(403);
    echo "<h1>403 - Không có quyền truy cập</h1>";
    echo "<p>Trang này chỉ dành cho admin.</p>";
    echo "<p><a href='../../Promp_Book_Ai/views/giaoDien.php'>Quay lại trang chính</a></p>";
    exit;
}

/* =========================
   3. THƯ MỤC ADMIN RIÊNG
========================= */
$adminRoot = realpath(__DIR__ . "/..");
$backupDir = $adminRoot . DIRECTORY_SEPARATOR . "backups";
$logDir = $adminRoot . DIRECTORY_SEPARATOR . "logs";
$uploadDir = $adminRoot . DIRECTORY_SEPARATOR . "uploads";

/* =========================
   4. HÀM TIỆN ÍCH
========================= */
function h($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

function ensureDir($dir)
{
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }

    return is_dir($dir) && is_writable($dir);
}

function tableExists($conn, $table)
{
    $safe = mysqli_real_escape_string($conn, $table);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$safe'");

    return $result && mysqli_num_rows($result) > 0;
}

function formatBytes($bytes)
{
    $bytes = floatval($bytes);
    $units = ["B", "KB", "MB", "GB", "TB"];
    $i = 0;

    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }

    return round($bytes, 2) . " " . $units[$i];
}

function getDirectorySize($dir)
{
    if (!is_dir($dir)) {
        return 0;
    }

    $size = 0;

    try {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($items as $item) {
            if ($item->isFile()) {
                $size += $item->getSize();
            }
        }
    } catch (Throwable $e) {
        return 0;
    }

    return $size;
}

function getDbName($conn)
{
    $result = mysqli_query($conn, "SELECT DATABASE() AS db_name");
    $row = $result ? mysqli_fetch_assoc($result) : null;

    return $row["db_name"] ?? "Không xác định";
}

/* =========================
   5. TẠO BẢNG OPS
========================= */
function ensureOpsTables($conn)
{
    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS system_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            level VARCHAR(30) NOT NULL DEFAULT 'info',
            module VARCHAR(100) NOT NULL DEFAULT 'system',
            message TEXT NOT NULL,
            context_json MEDIUMTEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_logs_level (level),
            INDEX idx_logs_module (module),
            INDEX idx_logs_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS system_backups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            file_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(1000) NOT NULL,
            file_size BIGINT DEFAULT 0,
            status VARCHAR(30) NOT NULL DEFAULT 'success',
            note TEXT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_backup_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    mysqli_query($conn, "
        CREATE TABLE IF NOT EXISTS ai_router_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            provider VARCHAR(60) NOT NULL,
            model VARCHAR(120) NULL,
            prompt MEDIUMTEXT NULL,
            response MEDIUMTEXT NULL,
            success TINYINT DEFAULT 0,
            error TEXT NULL,
            latency_ms INT DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_router_created (created_at),
            INDEX idx_router_provider (provider)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function writeSystemLog($conn, $userId, $level, $module, $message, $context = [])
{
    ensureOpsTables($conn);

    $contextJson = json_encode($context, JSON_UNESCAPED_UNICODE);
    $stmt = mysqli_prepare($conn, "
        INSERT INTO system_logs(user_id, level, module, message, context_json)
        VALUES(?,?,?,?,?)
    ");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "issss", $userId, $level, $module, $message, $contextJson);
        mysqli_stmt_execute($stmt);
    }
}

/* =========================
   6. KIỂM TRA HỆ THỐNG
========================= */
function checkSystem($conn, $backupDir, $uploadDir, $logDir, $mainProjectRoot)
{
    $checks = [];

    $checks[] = [
        "name" => "PHP version",
        "status" => version_compare(PHP_VERSION, "7.4.0", ">=") ? "ok" : "warn",
        "detail" => PHP_VERSION
    ];

    $checks[] = [
        "name" => "Database",
        "status" => $conn ? "ok" : "fail",
        "detail" => $conn ? "Đã kết nối database: " . getDbName($conn) : "Không kết nối được database"
    ];

    $checks[] = [
        "name" => "Project chính",
        "status" => is_dir($mainProjectRoot) ? "ok" : "fail",
        "detail" => $mainProjectRoot
    ];

    foreach (["mysqli", "curl", "json", "mbstring", "zip"] as $ext) {
        $checks[] = [
            "name" => "PHP extension: " . $ext,
            "status" => extension_loaded($ext) ? "ok" : ($ext === "zip" ? "warn" : "fail"),
            "detail" => extension_loaded($ext) ? "Đã bật" : "Chưa bật"
        ];
    }

    $checks[] = [
        "name" => "Admin uploads folder",
        "status" => ensureDir($uploadDir) ? "ok" : "warn",
        "detail" => is_dir($uploadDir) ? formatBytes(getDirectorySize($uploadDir)) : "Chưa tạo được thư mục uploads"
    ];

    $checks[] = [
        "name" => "Admin backups folder",
        "status" => ensureDir($backupDir) ? "ok" : "fail",
        "detail" => $backupDir
    ];

    $checks[] = [
        "name" => "Admin logs folder",
        "status" => ensureDir($logDir) ? "ok" : "warn",
        "detail" => $logDir
    ];

    if (function_exists("testLocalAIConnection")) {
        $ai = testLocalAIConnection();

        $checks[] = [
            "name" => "Local AI",
            "status" => !empty($ai["success"]) ? "ok" : "fail",
            "detail" => !empty($ai["success"])
                ? "Provider: " . ($ai["provider"] ?? "local")
                : ($ai["error"] ?? "Không gọi được AI local")
        ];
    } else {
        $checks[] = [
            "name" => "Local AI",
            "status" => "fail",
            "detail" => "Không tìm thấy hàm testLocalAIConnection()"
        ];
    }

    $neededTables = [
        "users",
        "ai_tools",
        "conversations",
        "messages",
        "system_logs",
        "system_backups",
        "ai_router_logs"
    ];

    foreach ($neededTables as $table) {
        $checks[] = [
            "name" => "Table: " . $table,
            "status" => tableExists($conn, $table) ? "ok" : "warn",
            "detail" => tableExists($conn, $table) ? "Tồn tại" : "Chưa có"
        ];
    }

    return $checks;
}

/* =========================
   7. LOG + AI PHÂN TÍCH LOG
========================= */
function getRecentLogs($conn, $limit = 80)
{
    ensureOpsTables($conn);

    $limit = max(10, min(200, intval($limit)));
    $result = mysqli_query($conn, "
        SELECT id, level, module, message, context_json, created_at
        FROM system_logs
        ORDER BY id DESC
        LIMIT $limit
    ");

    $rows = [];

    while ($result && $row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

function analyzeLogsWithAI($conn, $limit = 80)
{
    $logs = getRecentLogs($conn, $limit);

    if (count($logs) === 0) {
        return "Chưa có log để phân tích. Hãy bấm 'Tạo log test' trước.";
    }

    $text = "";

    foreach ($logs as $log) {
        $text .= "[{$log['created_at']}] {$log['level']} | {$log['module']} | {$log['message']}\n";
    }

    $systemPrompt = "
Bạn là trợ lý vận hành hệ thống web PHP/MySQL.
Nhiệm vụ: phân tích log, chỉ ra lỗi quan trọng, nguyên nhân có thể, mức độ rủi ro và cách sửa.
Không hướng dẫn tấn công. Không phóng đại. Trả lời tiếng Việt rõ ràng, thực tế.
";

    if (!function_exists("callLocalAI")) {
        return "Không tìm thấy hàm callLocalAI(). Kiểm tra lại local_ai.php.";
    }

    $ai = callLocalAI("Phân tích các log sau:\n" . $text, $systemPrompt);

    if (!$ai["success"]) {
        return "Không gọi được AI để phân tích log: " . ($ai["error"] ?? "Lỗi không xác định");
    }

    return $ai["reply"] ?? "";
}

/* =========================
   8. BACKUP DATABASE BẰNG PHP
========================= */
function exportDatabaseByPHP($conn, $filePath)
{
    $out = "-- AI Ops Center SQL Backup\n";
    $out .= "-- Created at: " . date("Y-m-d H:i:s") . "\n";
    $out .= "-- Database: " . getDbName($conn) . "\n\n";
    $out .= "SET NAMES utf8mb4;\n";
    $out .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tablesResult = mysqli_query($conn, "SHOW TABLES");

    while ($tablesResult && $tableRow = mysqli_fetch_array($tablesResult)) {
        $table = $tableRow[0];
        $safeTable = str_replace("`", "``", $table);

        $createResult = mysqli_query($conn, "SHOW CREATE TABLE `$safeTable`");
        $createRow = $createResult ? mysqli_fetch_assoc($createResult) : null;
        $createSql = $createRow["Create Table"] ?? "";

        if ($createSql === "") {
            continue;
        }

        $out .= "\n-- ----------------------------\n";
        $out .= "-- Table structure for `$safeTable`\n";
        $out .= "-- ----------------------------\n";
        $out .= "DROP TABLE IF EXISTS `$safeTable`;\n";
        $out .= $createSql . ";\n\n";

        $dataResult = mysqli_query($conn, "SELECT * FROM `$safeTable`");

        if ($dataResult && mysqli_num_rows($dataResult) > 0) {
            $out .= "-- Data for `$safeTable`\n";
        }

        while ($dataResult && $row = mysqli_fetch_assoc($dataResult)) {
            $cols = array_map(function ($col) {
                return "`" . str_replace("`", "``", $col) . "`";
            }, array_keys($row));

            $vals = array_map(function ($val) use ($conn) {
                if ($val === null) {
                    return "NULL";
                }

                return "'" . mysqli_real_escape_string($conn, $val) . "'";
            }, array_values($row));

            $out .= "INSERT INTO `$safeTable` (" . implode(",", $cols) . ") VALUES (" . implode(",", $vals) . ");\n";
        }

        $out .= "\n";
    }

    $out .= "SET FOREIGN_KEY_CHECKS=1;\n";

    return file_put_contents($filePath, $out) !== false;
}

function createDatabaseBackup($conn, $userId, $backupDir)
{
    ensureOpsTables($conn);
    ensureDir($backupDir);

    $fileName = "ai_platform_backup_" . date("Ymd_His") . ".sql";
    $filePath = $backupDir . DIRECTORY_SEPARATOR . $fileName;

    $ok = exportDatabaseByPHP($conn, $filePath);
    $size = $ok && file_exists($filePath) ? filesize($filePath) : 0;
    $status = $ok ? "success" : "failed";
    $note = $ok ? "Backup bằng PHP exporter" : "Không tạo được file backup";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO system_backups(user_id, file_name, file_path, file_size, status, note)
        VALUES(?,?,?,?,?,?)
    ");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ississ", $userId, $fileName, $filePath, $size, $status, $note);
        mysqli_stmt_execute($stmt);
    }

    return [
        "success" => $ok,
        "file_name" => $fileName,
        "file_path" => $filePath,
        "file_size" => $size,
        "note" => $note
    ];
}

function getBackups($conn)
{
    ensureOpsTables($conn);

    $rows = [];
    $result = mysqli_query($conn, "SELECT * FROM system_backups ORDER BY id DESC LIMIT 20");

    while ($result && $row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

/* =========================
   9. ROUTER LOCAL/CLOUD
========================= */
function getConstantValue($name, $default = "")
{
    return defined($name) ? constant($name) : $default;
}

function callOpenRouter($prompt, $systemPrompt = "")
{
    if (!defined("OPENROUTER_API_KEY") || trim(OPENROUTER_API_KEY) === "") {
        return [
            "success" => false,
            "error" => "Chưa cấu hình OPENROUTER_API_KEY trong config/env.php"
        ];
    }

    if (!extension_loaded("curl")) {
        return [
            "success" => false,
            "error" => "PHP chưa bật extension curl"
        ];
    }

    $model = defined("OPENROUTER_MODEL") ? OPENROUTER_MODEL : "openai/gpt-oss-20b";

    $data = [
        "model" => $model,
        "messages" => [
            ["role" => "system", "content" => $systemPrompt ?: "Bạn là trợ lý AI."],
            ["role" => "user", "content" => $prompt]
        ],
        "temperature" => 0.4
    ];

    $ch = curl_init("https://openrouter.ai/api/v1/chat/completions");

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 180,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Authorization: Bearer " . OPENROUTER_API_KEY,
            "HTTP-Referer: http://localhost",
            "X-Title: Promp Book AI"
        ],
        CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE)
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        return ["success" => false, "error" => curl_error($ch)];
    }

    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $json = json_decode($response, true);

    if ($code < 200 || $code >= 300) {
        return ["success" => false, "error" => "OpenRouter HTTP $code", "raw" => $response];
    }

    $reply = $json["choices"][0]["message"]["content"] ?? "";

    if ($reply === "") {
        return ["success" => false, "error" => "OpenRouter trả dữ liệu không đúng dạng", "raw" => $response];
    }

    return [
        "success" => true,
        "reply" => trim($reply),
        "provider" => "openrouter",
        "model" => $model
    ];
}

function saveRouterLog($conn, $userId, $provider, $model, $prompt, $response, $success, $error, $latency)
{
    ensureOpsTables($conn);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO ai_router_logs(user_id, provider, model, prompt, response, success, error, latency_ms)
        VALUES(?,?,?,?,?,?,?,?)
    ");

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "issssisi", $userId, $provider, $model, $prompt, $response, $success, $error, $latency);
        mysqli_stmt_execute($stmt);
    }
}

function routeAI($conn, $userId, $prompt)
{
    $systemPrompt = "Bạn là AI Trainer. Trả lời ngắn gọn, chính xác, dễ hiểu cho sinh viên CNTT.";
    $routes = [];

    if (function_exists("callLocalAI")) {
        $start = microtime(true);
        $local = callLocalAI($prompt, $systemPrompt);
        $latency = intval((microtime(true) - $start) * 1000);

        $routes[] = [
            "provider" => $local["provider"] ?? getConstantValue("AI_PROVIDER", "local"),
            "model" => getConstantValue("OLLAMA_MODEL", getConstantValue("LMSTUDIO_MODEL", "local")),
            "result" => $local,
            "latency" => $latency
        ];

        if (!empty($local["success"])) {
            saveRouterLog(
                $conn,
                $userId,
                $routes[0]["provider"],
                $routes[0]["model"],
                $prompt,
                $local["reply"] ?? "",
                1,
                "",
                $latency
            );

            return [
                "winner" => $routes[0]["provider"],
                "reply" => $local["reply"] ?? "",
                "routes" => $routes
            ];
        }
    } else {
        $routes[] = [
            "provider" => "local",
            "model" => "unknown",
            "result" => ["success" => false, "error" => "Không tìm thấy hàm callLocalAI()"],
            "latency" => 0
        ];
    }

    $start = microtime(true);
    $cloud = callOpenRouter($prompt, $systemPrompt);
    $latency = intval((microtime(true) - $start) * 1000);

    $routes[] = [
        "provider" => "openrouter",
        "model" => $cloud["model"] ?? getConstantValue("OPENROUTER_MODEL", ""),
        "result" => $cloud,
        "latency" => $latency
    ];

    if (!empty($cloud["success"])) {
        saveRouterLog(
            $conn,
            $userId,
            "openrouter",
            $cloud["model"] ?? "",
            $prompt,
            $cloud["reply"] ?? "",
            1,
            "",
            $latency
        );

        return [
            "winner" => "openrouter",
            "reply" => $cloud["reply"] ?? "",
            "routes" => $routes
        ];
    }

    foreach ($routes as $route) {
        if (empty($route["result"]["success"])) {
            saveRouterLog(
                $conn,
                $userId,
                $route["provider"],
                $route["model"] ?? "",
                $prompt,
                "",
                0,
                $route["result"]["error"] ?? "Lỗi không xác định",
                $route["latency"]
            );
        }
    }

    return [
        "winner" => "none",
        "reply" => "Tất cả AI route đều lỗi. Hãy kiểm tra Ollama/LM Studio/OpenRouter API key.",
        "routes" => $routes
    ];
}

function getRouterLogs($conn)
{
    ensureOpsTables($conn);

    $rows = [];
    $result = mysqli_query($conn, "
        SELECT provider, model, success, error, latency_ms, created_at
        FROM ai_router_logs
        ORDER BY id DESC
        LIMIT 20
    ");

    while ($result && $row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    return $rows;
}

/* =========================
   10. XỬ LÝ FORM
========================= */
ensureOpsTables($conn);

$notice = "";
$analysis = "";
$routerResult = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "write_test_log") {
        writeSystemLog(
            $conn,
            $userId,
            "info",
            "manual",
            "Log kiểm tra được tạo thủ công từ Admin AI Ops Center",
            ["user" => $username]
        );

        $notice = "Đã tạo 1 log kiểm tra.";
    }

    if ($action === "analyze_logs") {
        $analysis = analyzeLogsWithAI($conn, 100);
        writeSystemLog($conn, $userId, "info", "ai_log_analyzer", "Đã phân tích log bằng AI");
    }

    if ($action === "backup_database") {
        $backup = createDatabaseBackup($conn, $userId, $backupDir);

        $notice = $backup["success"]
            ? "Đã sao lưu database: " . $backup["file_name"] . " (" . formatBytes($backup["file_size"]) . ")"
            : "Sao lưu thất bại: " . $backup["note"];

        writeSystemLog(
            $conn,
            $userId,
            $backup["success"] ? "info" : "error",
            "backup",
            $notice,
            $backup
        );
    }

    if ($action === "router_test") {
        $prompt = trim($_POST["router_prompt"] ?? "");

        if ($prompt === "") {
            $notice = "Vui lòng nhập prompt để test router.";
        } else {
            $routerResult = routeAI($conn, $userId, $prompt);

            writeSystemLog(
                $conn,
                $userId,
                "info",
                "ai_router",
                "Đã test router AI",
                ["winner" => $routerResult["winner"]]
            );
        }
    }
}

$checks = checkSystem($conn, $backupDir, $uploadDir, $logDir, $mainProjectRoot);
$logs = getRecentLogs($conn, 30);
$backups = getBackups($conn);
$routerLogs = getRouterLogs($conn);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin AI Ops Center</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS riêng của admin -->
    <link rel="stylesheet" href="../css/ai_ops_center.css">
</head>
<body>
<div class="ops-page">
    <aside class="ops-sidebar">
        <div class="brand">🛡️ AI Ops Center</div>

        <a href="../../Promp_Book_Ai/views/giaoDien.php">🏠 Quay lại trang chính</a>
        <a href="#health">✅ Kiểm tra hệ thống</a>
        <a href="#logs">📜 Phân tích log</a>
        <a href="#backup">💾 Sao lưu dữ liệu</a>
        <a href="#router">🧭 Router AI</a>

        <div class="user-box">
            Đăng nhập: <b><?= h($username) ?></b><br>
            Quyền: <?= h($role) ?><br>
            Database: <?= h(getDbName($conn)) ?>
        </div>
    </aside>

    <main class="ops-main">
        <section class="hero">
            <div>
                <p class="eyebrow">Trang admin riêng</p>
                <h1>Trung tâm vận hành AI</h1>
                <p>Kiểm tra hệ thống, phân tích log bằng AI, sao lưu database và test router local/cloud.</p>
            </div>

            <form method="post">
                <input type="hidden" name="action" value="write_test_log">
                <button type="submit">Tạo log test</button>
            </form>
        </section>

        <?php if ($notice !== ""): ?>
            <div class="notice"><?= h($notice) ?></div>
        <?php endif; ?>

        <section class="card" id="health">
            <div class="section-title">
                <h2>1. Kiểm tra hệ thống</h2>
                <span><?= date("d/m/Y H:i:s") ?></span>
            </div>

            <div class="check-grid">
                <?php foreach ($checks as $check): ?>
                    <div class="check-item <?= h($check["status"]) ?>">
                        <div class="check-head">
                            <strong><?= h($check["name"]) ?></strong>
                            <span><?= h(strtoupper($check["status"])) ?></span>
                        </div>
                        <p><?= h($check["detail"]) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card" id="logs">
            <div class="section-title">
                <h2>2. Phân tích log bằng AI</h2>

                <form method="post">
                    <input type="hidden" name="action" value="analyze_logs">
                    <button type="submit">Phân tích 100 log gần nhất</button>
                </form>
            </div>

            <?php if ($analysis !== ""): ?>
                <div class="ai-output"><?= nl2br(h($analysis)) ?></div>
            <?php endif; ?>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Mức</th>
                        <th>Module</th>
                        <th>Nội dung</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= h($log["created_at"]) ?></td>
                            <td><span class="pill <?= h($log["level"]) ?>"><?= h($log["level"]) ?></span></td>
                            <td><?= h($log["module"]) ?></td>
                            <td><?= h($log["message"]) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($logs) === 0): ?>
                        <tr>
                            <td colspan="4">Chưa có log.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card" id="backup">
            <div class="section-title">
                <h2>3. Sao lưu dữ liệu</h2>

                <form method="post" onsubmit="return confirm('Tạo bản sao lưu database ngay?')">
                    <input type="hidden" name="action" value="backup_database">
                    <button type="submit">Tạo backup .sql</button>
                </form>
            </div>

            <p class="muted">Backup được lưu trong thư mục riêng: <b>admin/backups</b></p>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>File</th>
                        <th>Dung lượng</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td><?= h($backup["file_name"]) ?></td>
                            <td><?= h(formatBytes(intval($backup["file_size"]))) ?></td>
                            <td><span class="pill <?= h($backup["status"]) ?>"><?= h($backup["status"]) ?></span></td>
                            <td><?= h($backup["created_at"]) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($backups) === 0): ?>
                        <tr>
                            <td colspan="4">Chưa có bản sao lưu.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card" id="router">
            <div class="section-title">
                <h2>4. Router AI local/cloud</h2>
                <span>Ưu tiên local, lỗi mới fallback cloud</span>
            </div>

            <form method="post" class="router-form">
                <input type="hidden" name="action" value="router_test">

                <textarea name="router_prompt" placeholder="Nhập prompt để test router AI...">Giải thích ngắn gọn sự khác nhau giữa Ollama local và AI cloud.</textarea>

                <button type="submit">Test router</button>
            </form>

            <?php if ($routerResult): ?>
                <div class="router-result">
                    <h3>Route thắng: <?= h($routerResult["winner"]) ?></h3>

                    <div class="ai-output"><?= nl2br(h($routerResult["reply"])) ?></div>

                    <div class="route-list">
                        <?php foreach ($routerResult["routes"] as $route): ?>
                            <div class="route-item">
                                <b><?= h($route["provider"]) ?></b>
                                <span><?= h($route["latency"]) ?> ms</span>
                                <p>
                                    Model: <?= h($route["model"] ?? "") ?><br>
                                    <?= !empty($route["result"]["success"])
                                        ? "Thành công"
                                        : h($route["result"]["error"] ?? "Lỗi") ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <h3 class="sub-title">Lịch sử router gần đây</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Provider</th>
                        <th>Model</th>
                        <th>Trạng thái</th>
                        <th>Độ trễ</th>
                        <th>Lỗi</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($routerLogs as $rlog): ?>
                        <tr>
                            <td><?= h($rlog["created_at"]) ?></td>
                            <td><?= h($rlog["provider"]) ?></td>
                            <td><?= h($rlog["model"]) ?></td>
                            <td>
                                <span class="pill <?= intval($rlog["success"]) === 1 ? "success" : "failed" ?>">
                                    <?= intval($rlog["success"]) === 1 ? "success" : "failed" ?>
                                </span>
                            </td>
                            <td><?= h($rlog["latency_ms"]) ?> ms</td>
                            <td><?= h($rlog["error"]) ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (count($routerLogs) === 0): ?>
                        <tr>
                            <td colspan="6">Chưa có lịch sử router.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>
