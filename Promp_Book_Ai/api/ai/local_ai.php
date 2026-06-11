<?php

include_once __DIR__ . "/../../config/env.php";

function callLocalAI($userPrompt, $systemPrompt = "")
{
    $provider = defined("AI_PROVIDER") ? AI_PROVIDER : "ollama";

    if ($provider === "lmstudio") {
        return callLMStudio($userPrompt, $systemPrompt);
    }

    if ($provider === "ollama") {
        return callOllama($userPrompt, $systemPrompt);
    }

    return [
        "success" => false,
        "error" => "AI_PROVIDER không hợp lệ: " . $provider
    ];
}

function callOllama($userPrompt, $systemPrompt = "")
{
    if (!defined("OLLAMA_URL") || !defined("OLLAMA_MODEL")) {
        return [
            "success" => false,
            "error" => "Thiếu cấu hình OLLAMA_URL hoặc OLLAMA_MODEL trong env.php"
        ];
    }

    $finalPrompt = trim($systemPrompt . "\n\n" . $userPrompt);

    $data = [
        "model" => OLLAMA_MODEL,
        "prompt" => $finalPrompt,
        "stream" => false
    ];

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => OLLAMA_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => defined("AI_TIMEOUT") ? AI_TIMEOUT : 180,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE)
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        

        return [
            "success" => false,
            "error" => "Không gọi được Ollama: " . $error
        ];
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    

    if ($httpCode !== 200) {
        return [
            "success" => false,
            "error" => "Ollama trả HTTP code: " . $httpCode,
            "raw" => $response
        ];
    }

    $json = json_decode($response, true);

    if (!isset($json["response"])) {
        return [
            "success" => false,
            "error" => "Ollama trả dữ liệu không đúng dạng",
            "raw" => $response
        ];
    }

    return [
        "success" => true,
        "reply" => trim($json["response"]),
        "provider" => "ollama",
        "raw" => $json
    ];
}

function callLMStudio($userPrompt, $systemPrompt = "")
{
    if (!defined("LMSTUDIO_URL") || !defined("LMSTUDIO_MODEL")) {
        return [
            "success" => false,
            "error" => "Thiếu cấu hình LMSTUDIO_URL hoặc LMSTUDIO_MODEL trong env.php"
        ];
    }

    $messages = [];

    if (trim($systemPrompt) !== "") {
        $messages[] = [
            "role" => "system",
            "content" => $systemPrompt
        ];
    }

    $messages[] = [
        "role" => "user",
        "content" => $userPrompt
    ];

    $data = [
        "model" => LMSTUDIO_MODEL,
        "messages" => $messages,
        "temperature" => 0.7,
        "stream" => false
    ];

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => LMSTUDIO_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => defined("AI_TIMEOUT") ? AI_TIMEOUT : 180,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE)
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        

        return [
            "success" => false,
            "error" => "Không gọi được LM Studio: " . $error
        ];
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($httpCode !== 200) {
        return [
            "success" => false,
            "error" => "LM Studio trả HTTP code: " . $httpCode,
            "raw" => $response
        ];
    }

    $json = json_decode($response, true);

    if (!isset($json["choices"][0]["message"]["content"])) {
        return [
            "success" => false,
            "error" => "LM Studio trả dữ liệu không đúng dạng",
            "raw" => $response
        ];
    }

    return [
        "success" => true,
        "reply" => trim($json["choices"][0]["message"]["content"]),
        "provider" => "lmstudio",
        "raw" => $json
    ];
}

// Dùng cho các chức năng bắt AI trả JSON.
function extractJsonFromAIText($text)
{
    $text = trim($text);

    $text = str_replace("```json", "", $text);
    $text = str_replace("```JSON", "", $text);
    $text = str_replace("```", "", $text);
    $text = trim($text);

    $firstBrace = strpos($text, "{");
    $lastBrace = strrpos($text, "}");

    if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
        $text = substr($text, $firstBrace, $lastBrace - $firstBrace + 1);
    }

    return json_decode($text, true);
}

// Hàm test nhanh AI, dùng cho system_check.php.
function testLocalAIConnection()
{
    $result = callLocalAI(
        "Chỉ trả lời đúng một chữ: OK",
        "Bạn là hệ thống kiểm tra kết nối."
    );

    return $result;
}
?>