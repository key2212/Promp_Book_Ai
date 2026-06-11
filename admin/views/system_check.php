<?php
/*
    LTUDWEB/admin/views/system_check.php
    File chuyển hướng về khu kiểm tra hệ thống trong AI Ops Center.
    Giữ file này để tránh lỗi link cũ.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../Promp_Book_Ai/views/login.php");
    exit;
}

if (($_SESSION["role"] ?? "user") !== "admin") {
    http_response_code(403);
    echo "<h1>403 - Không có quyền truy cập</h1>";
    echo "<p>Trang này chỉ dành cho admin.</p>";
    echo "<p><a href='../../Promp_Book_Ai/views/giaoDien.php'>Quay lại trang chính</a></p>";
    exit;
}

header("Location: ai_ops_center.php#health");
exit;
