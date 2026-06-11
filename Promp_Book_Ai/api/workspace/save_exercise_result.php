<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        "success" => false,
        "error" => "Bạn chưa đăng nhập"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

include __DIR__ . "/../../config/connect.php";

header("Content-Type: application/json; charset=utf-8");

$user_id = intval($_SESSION['user_id']);
$ai_tool_id = intval($_POST['ai_tool_id'] ?? 0);
$exercise_title = trim($_POST['exercise_title'] ?? '');
$user_answer = trim($_POST['user_answer'] ?? '');
$score = floatval($_POST['score'] ?? 0);
$feedback = trim($_POST['feedback'] ?? '');

if ($ai_tool_id <= 0 || $exercise_title === '' || $user_answer === '') {
    echo json_encode([
        "success" => false,
        "error" => "Thiếu dữ liệu bài tập"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO user_exercise_results(
        user_id,
        ai_tool_id,
        exercise_title,
        user_answer,
        score,
        feedback
    )
    VALUES(?,?,?,?,?,?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "iissds",
    $user_id,
    $ai_tool_id,
    $exercise_title,
    $user_answer,
    $score,
    $feedback
);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "success" => true
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
}