<?php
session_start();

include __DIR__ . "/../../config/connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../views/login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);

$goal = trim($_POST['goal'] ?? '');
$level = trim($_POST['level'] ?? '');
$favorite_fields = trim($_POST['favorite_fields'] ?? '');

if ($goal === '' || $level === '') {
    echo "Thiếu mục tiêu hoặc trình độ";
    exit;
}

$goalLabels = [
    "hoc_lap_trinh" => "Học lập trình",
    "lam_bao_cao" => "Làm báo cáo",
    "hoc_ngoai_ngu" => "Học ngoại ngữ",
    "nghien_cuu_tai_lieu" => "Nghiên cứu tài liệu",
    "thiet_ke_hinh_anh" => "Thiết kế hình ảnh",
    "phan_tich_du_lieu" => "Phân tích dữ liệu",
    "khac" => "Khác"
];

$levelLabels = [
    "beginner" => "Mới bắt đầu",
    "intermediate" => "Trung bình",
    "advanced" => "Khá / Nâng cao"
];

$goalText = $goalLabels[$goal] ?? $goal;
$levelText = $levelLabels[$level] ?? $level;

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO user_preferences(user_id, goal, level, favorite_fields)
     VALUES(?, ?, ?, ?)"
);

if (!$stmt) {
    echo "Lỗi SQL INSERT user_preferences: " . mysqli_error($conn);
    exit;
}

mysqli_stmt_bind_param(
    $stmt,
    "isss",
    $user_id,
    $goal,
    $level,
    $favorite_fields
);

mysqli_stmt_execute($stmt);

$preference = "Mục tiêu: " . $goalText .
    " | Trình độ: " . $levelText .
    " | Lĩnh vực quan tâm: " . $favorite_fields;

$stmt2 = mysqli_prepare(
    $conn,
    "UPDATE users SET preference = ? WHERE id = ?"
);

if (!$stmt2) {
    echo "Lỗi SQL UPDATE users: " . mysqli_error($conn);
    exit;
}

mysqli_stmt_bind_param(
    $stmt2,
    "si",
    $preference,
    $user_id
);

mysqli_stmt_execute($stmt2);

header("Location: ../../views/giaoDien.php");
exit;
?>