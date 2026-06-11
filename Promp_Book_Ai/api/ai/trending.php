<?php
session_start();
include __DIR__ . "/../../config/connect.php";
header("Content-Type: application/json; charset=utf-8");

$sql = "
SELECT
    id,
    name,
    logo_url,
    description,
    trend_feature,
    rating,
    trend_score,
    trend_rank,
    tags
FROM ai_tools
ORDER BY
    CASE 
        WHEN trend_rank IS NULL OR trend_rank = 0 THEN 9999
        ELSE trend_rank
    END ASC,
    trend_score DESC,
    rating DESC,
    id ASC
LIMIT 10
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode([
        "success" => false,
        "error" => mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = [];

while ($row = mysqli_fetch_assoc($result)) {
    $data[] = [
        "id" => $row["id"],
        "name" => $row["name"],
        "logo_url" => $row["logo_url"],
        "description" => $row["description"],
        "feature" => $row["trend_feature"] ?: $row["description"],
        "rating" => $row["rating"],
        "trend_score" => $row["trend_score"],
        "trend_rank" => $row["trend_rank"],
        "tags" => $row["tags"],
        "workspace_url" => "ai_workspace.php?id=" . $row["id"]
    ];
}

echo json_encode([
    "success" => true,
    "data" => $data
], JSON_UNESCAPED_UNICODE);
?>