<?php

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

?>