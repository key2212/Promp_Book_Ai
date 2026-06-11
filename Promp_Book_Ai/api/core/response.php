<?php

function jsonResponse($data)
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError($message, $extra = [])
{
    echo json_encode(array_merge([
        "error" => $message
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

?>