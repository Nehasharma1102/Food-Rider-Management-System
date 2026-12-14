<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "db.php";

// Fetch rider earnings
$sql = "SELECT
            r.rider_id,
            r.name AS rider_name,
            r.phone,
            COUNT(d.delivery_id) AS total_deliveries,
            COALESCE(SUM(d.delivery_fee), 0) AS total_earnings
        FROM riders r
        LEFT JOIN deliveries d
            ON r.rider_id = d.rider_id
            AND d.status = 'DELIVERED'
        GROUP BY r.rider_id, r.name, r.phone
        ORDER BY total_earnings DESC";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        "error" => "Unable to fetch rider earnings"
    ]);
    exit;
}

$earnings = [];

while ($row = $result->fetch_assoc()) {
    $earnings[] = $row;
}

echo json_encode($earnings);

?>