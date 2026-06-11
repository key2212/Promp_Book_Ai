<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ini_set("display_errors", 0);
ini_set("html_errors", 0);
error_reporting(E_ALL);

if (ob_get_level() === 0) {
    ob_start();
}

header("Content-Type: application/json; charset=utf-8");

if (!function_exists("apiJson")) {
    function apiJson($data)
    {
        if (ob_get_length()) {
            ob_clean();
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists("apiOk")) {
    function apiOk($data = [])
    {
        apiJson(array_merge(["success" => true], $data));
    }
}

if (!function_exists("apiFail")) {
    function apiFail($message, $extra = [])
    {
        apiJson(array_merge([
            "success" => false,
            "error" => $message
        ], $extra));
    }
}

if (!function_exists("apiUserId")) {
    function apiUserId()
    {
        if (!isset($_SESSION["user_id"])) {
            apiFail("Bạn chưa đăng nhập");
        }

        return intval($_SESSION["user_id"]);
    }
}

set_error_handler(function ($severity, $message, $file, $line) {
    apiFail("PHP Warning: " . $message, [
        "file" => $file,
        "line" => $line
    ]);
});

if (!function_exists("textLower")) {
    function textLower($text)
    {
        return function_exists("mb_strtolower")
            ? mb_strtolower($text, "UTF-8")
            : strtolower($text);
    }
}

if (!function_exists("textLen")) {
    function textLen($text)
    {
        return function_exists("mb_strlen")
            ? mb_strlen($text, "UTF-8")
            : strlen($text);
    }
}

if (!function_exists("textCut")) {
    function textCut($text, $limit)
    {
        return function_exists("mb_substr")
            ? mb_substr($text, 0, $limit, "UTF-8")
            : substr($text, 0, $limit);
    }
}

if (!function_exists("hasAny")) {
    function hasAny($text, $keywords)
    {
        foreach ($keywords as $kw) {
            if (strpos($text, $kw) !== false) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists("safeTableName")) {
    function safeTableName($table)
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            apiFail("Tên bảng không hợp lệ");
        }

        return $table;
    }
}

if (!function_exists("fetchOneById")) {
    function fetchOneById($conn, $table, $id)
    {
        $table = safeTableName($table);

        $stmt = mysqli_prepare($conn, "SELECT * FROM `$table` WHERE id = ?");

        if (!$stmt) {
            apiFail("Lỗi SQL SELECT $table: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        return mysqli_fetch_assoc($result);
    }
}

if (!function_exists("readDocxText")) {
    function readDocxText($path)
    {
        if (!class_exists("ZipArchive")) {
            apiFail("PHP chưa bật extension ZipArchive. Không đọc được file docx.");
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            apiFail("Không mở được file docx.");
        }

        $xml = $zip->getFromName("word/document.xml");
        $zip->close();

        if (!$xml) {
            apiFail("File docx không có nội dung word/document.xml.");
        }

        $xml = str_replace("</w:p>", "\n", $xml);

        return trim(
            html_entity_decode(
                strip_tags($xml),
                ENT_QUOTES | ENT_XML1,
                "UTF-8"
            )
        );
    }
}

if (!function_exists("readUploadedText")) {
    function readUploadedText($fieldName, $allowedExt, $limit = 12000)
    {
        if (!isset($_FILES[$fieldName])) {
            apiFail("Chưa chọn file hướng dẫn");
        }

        $file = $_FILES[$fieldName];

        if ($file["error"] !== UPLOAD_ERR_OK) {
            apiFail("Upload file thất bại. Mã lỗi: " . $file["error"]);
        }

        $name = $file["name"];
        $tmp = $file["tmp_name"];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt)) {
            apiFail("Định dạng file không được hỗ trợ");
        }

        $content = $ext === "docx"
            ? readDocxText($tmp)
            : file_get_contents($tmp);

        $content = trim($content ?? "");

        if ($content === "") {
            apiFail("Không đọc được nội dung file hoặc file rỗng");
        }

        if (textLen($content) > $limit) {
            $content = textCut($content, $limit);
        }

        return [
            "name" => $name,
            "type" => $ext,
            "content" => $content
        ];
    }
}