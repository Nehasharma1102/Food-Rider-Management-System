<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once "db.php";

// GET: View all assignments
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT
                d.delivery_id,
                o.order_id,
                c.name AS customer_name,
                r.name AS restaurant_name,
                rd.name AS rider_name,
                d.status,
                d.assigned_at
            FROM deliveries d
            JOIN orders o ON d.order_id = o.order_id
            JOIN customers c ON o.customer_id = c.customer_id
            JOIN restaurants r ON o.restaurant_id = r.restaurant_id
            JOIN riders rd ON d.rider_id = rd.rider_id
            ORDER BY d.delivery_id DESC";

    $result = $conn->query($sql);

    if (!$result) {
        http_response_code(500);
        echo json_encode(["error" => "Unable to fetch assignments"]);
        exit;
    }

    $assignments = [];

    while ($row = $result->fetch_assoc()) {
        $assignments[] = $row;
    }

    echo json_encode($assignments);
    exit;
}


// POST: Assign rider to order
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON data"]);
        exit;
    }

    $order_id = filter_var(
        $data["order_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $rider_id = filter_var(
        $data["rider_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$order_id || !$rider_id) {
        http_response_code(400);
        echo json_encode(["error" => "Valid order ID and rider ID are required"]);
        exit;
    }

    $conn->begin_transaction();

    try {

        // Lock and check order
        $order_stmt = $conn->prepare(
            "SELECT status FROM orders
             WHERE order_id = ? FOR UPDATE"
        );

        $order_stmt->bind_param("i", $order_id);
        $order_stmt->execute();

        $order = $order_stmt->get_result()->fetch_assoc();
        $order_stmt->close();

        if (!$order || $order["status"] !== "PLACED") {
            throw new Exception("Order does not exist or is not available");
        }

        // Lock and check rider
        $rider_stmt = $conn->prepare(
            "SELECT status FROM riders
             WHERE rider_id = ? FOR UPDATE"
        );

        $rider_stmt->bind_param("i", $rider_id);
        $rider_stmt->execute();

        $rider = $rider_stmt->get_result()->fetch_assoc();
        $rider_stmt->close();

        if (!$rider || $rider["status"] !== "AVAILABLE") {
            throw new Exception("Rider is not available");
        }

        // Create delivery assignment
        $fee = 40.00;

        $delivery_stmt = $conn->prepare(
            "INSERT INTO deliveries
             (order_id, rider_id, delivery_fee, status)
             VALUES (?, ?, ?, 'ASSIGNED')"
        );

        $delivery_stmt->bind_param("iid", $order_id, $rider_id, $fee);
        $delivery_stmt->execute();
        $delivery_stmt->close();

        // Update order status
        $update_order = $conn->prepare(
            "UPDATE orders SET status = 'ASSIGNED'
             WHERE order_id = ?"
        );

        $update_order->bind_param("i", $order_id);
        $update_order->execute();
        $update_order->close();

        // Update rider status
        $update_rider = $conn->prepare(
            "UPDATE riders SET status = 'BUSY'
             WHERE rider_id = ?"
        );

        $update_rider->bind_param("i", $rider_id);
        $update_rider->execute();
        $update_rider->close();

        $conn->commit();

        http_response_code(201);

        echo json_encode([
            "message" => "Rider assigned successfully",
            "order_id" => $order_id,
            "rider_id" => $rider_id,
            "delivery_fee" => $fee
        ]);

    } catch (Exception $e) {

        $conn->rollback();

        http_response_code(400);

        echo json_encode([
            "error" => $e->getMessage()
        ]);
    }

    exit;
}

http_response_code(405);

echo json_encode([
    "error" => "Method not allowed"
]);

?>