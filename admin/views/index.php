<?php
/*
    LTUDWEB/admin/views/index.php
    Trang vào nhanh khu admin.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../Promp_Book_Ai/views/login.php");
    exit;
}

$role = $_SESSION["role"] ?? "user";

if ($role !== "admin") {
    http_response_code(403);
    echo "<h1>403 - Không có quyền truy cập</h1>";
    echo "<p>Trang này chỉ dành cho admin.</p>";
    echo "<p><a href='../../Promp_Book_Ai/views/giaoDien.php'>Quay lại trang chính</a></p>";
    exit;
}

header("Location: ai_ops_center.php");
exit;
