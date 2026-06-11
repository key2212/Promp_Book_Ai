<?php

function requireLoginJson()
{
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            "error" => "Chưa đăng nhập"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    return intval($_SESSION['user_id']);
}

function requireLoginPage()
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }

    return intval($_SESSION['user_id']);
}

?>