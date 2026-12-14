
<?php

header("Content-Type: application/json");

require_once "db.php";

// =================================
// 1. MONTHLY REVENUE
// =================================

$revenueQuery = "
    SELECT
        YEAR(order_date) AS yr,
        MONTH(order_date) AS mn,
        SUM(total_amount) AS revenue
    FROM orders
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
    AND status != 'CANCELLED'
    GROUP BY YEAR(order_date), MONTH(order_date)
    ORDER BY yr, mn
";

$revenueResult = $conn->query($revenueQuery);

$monthlyRevenue = [];

while ($row = $revenueResult->fetch_assoc()) {

    $monthlyRevenue[] = [
        "month" => date(
            "M Y",
            mktime(0, 0, 0, $row['mn'], 1, $row['yr'])
        ),
        "revenue" => (float)$row['revenue']
    ];
}


// =================================
// 2. ORDER STATISTICS
// =================================

$statusQuery = "
    SELECT
        status,
        COUNT(*) AS total
    FROM orders
    GROUP BY status
";

$statusResult = $conn->query($statusQuery);

$orderStats = [];

while ($row = $statusResult->fetch_assoc()) {

    $orderStats[] = [
        "status" => $row['status'],
        "total" => (int)$row['total']
    ];
}


// =================================
// 3. FINAL JSON RESPONSE
// =================================

echo json_encode([
    "success" => true,
    "monthly_revenue" => $monthlyRevenue,
    "order_statistics" => $orderStats
]);

?>
