<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once "db.php";

$sql = "SELECT
    (SELECT COUNT(*) FROM customers) AS total_customers,

    (SELECT COUNT(*) FROM restaurants) AS total_restaurants,

    (SELECT COUNT(*) FROM riders) AS total_riders,

    (SELECT COUNT(*) FROM orders) AS total_orders,

    (SELECT COUNT(*) FROM orders
        WHERE status = 'PLACED') AS pending_orders,

    (SELECT COUNT(*) FROM deliveries
        WHERE status = 'DELIVERED') AS completed_deliveries,

    (SELECT COALESCE(SUM(total_amount), 0)
        FROM orders
        WHERE status != 'CANCELLED') AS total_revenue,

    (SELECT COALESCE(SUM(delivery_fee), 0)
        FROM deliveries
        WHERE status = 'DELIVERED') AS total_rider_earnings";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);

    echo json_encode([
        "error" => "Unable to fetch dashboard data"
    ]);

    exit;
}

$dashboard = $result->fetch_assoc();

echo json_encode($dashboard);

?>