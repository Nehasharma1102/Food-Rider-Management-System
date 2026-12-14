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

// GET: Fetch all deliveries
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT
                d.delivery_id,
                d.order_id,
                c.name AS customer_name,
                r.name AS restaurant_name,
                rd.name AS rider_name,
                d.delivery_fee,
                d.status,
                d.assigned_at,
                d.picked_at,
                d.delivered_at
            FROM deliveries d
            JOIN orders o ON d.order_id = o.order_id
            JOIN customers c ON o.customer_id = c.customer_id
            JOIN restaurants r ON o.restaurant_id = r.restaurant_id
            JOIN riders rd ON d.rider_id = rd.rider_id
            ORDER BY d.delivery_id DESC";

    $result = $conn->query($sql);

    if (!$result) {
        http_response_code(500);
        echo json_encode(["error" => "Unable to fetch deliveries"]);
        exit;
    }

    $deliveries = [];

    while ($row = $result->fetch_assoc()) {
        $deliveries[] = $row;
    }

    echo json_encode($deliveries);
    exit;
}


// POST: Update delivery status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON data"]);
        exit;
    }

    $delivery_id = filter_var(
        $data["delivery_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $new_status = strtoupper(trim($data["status"] ?? ""));

    $allowed_statuses = [
        "PICKED_UP",
        "OUT_FOR_DELIVERY",
        "DELIVERED",
        "CANCELLED"
    ];

    if (!$delivery_id || !in_array($new_status, $allowed_statuses, true)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid delivery ID or status"]);
        exit;
    }

    $conn->begin_transaction();

    try {

        // Get delivery details
        $stmt = $conn->prepare(
            "SELECT order_id, rider_id, status
             FROM deliveries
             WHERE delivery_id = ?
             FOR UPDATE"
        );

        $stmt->bind_param("i", $delivery_id);
        $stmt->execute();

        $delivery = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$delivery) {
            throw new Exception("Delivery not found");
        }

        $current_status = $delivery["status"];
        $order_id = $delivery["order_id"];
        $rider_id = $delivery["rider_id"];

        // Check valid status transition
        $valid_transitions = [
            "ASSIGNED" => ["PICKED_UP", "CANCELLED"],
            "PICKED_UP" => ["OUT_FOR_DELIVERY", "CANCELLED"],
            "OUT_FOR_DELIVERY" => ["DELIVERED", "CANCELLED"]
        ];

        if (
            !isset($valid_transitions[$current_status]) ||
            !in_array($new_status, $valid_transitions[$current_status], true)
        ) {
            throw new Exception("Invalid delivery status transition");
        }

        // Update delivery status
        if ($new_status === "PICKED_UP") {

            $update = $conn->prepare(
                "UPDATE deliveries
                 SET status = 'PICKED_UP', picked_at = NOW()
                 WHERE delivery_id = ?"
            );

        } elseif ($new_status === "DELIVERED") {

            $update = $conn->prepare(
                "UPDATE deliveries
                 SET status = 'DELIVERED', delivered_at = NOW()
                 WHERE delivery_id = ?"
            );

        } else {

            $update = $conn->prepare(
                "UPDATE deliveries
                 SET status = ?
                 WHERE delivery_id = ?"
            );

            $update->bind_param("si", $new_status, $delivery_id);
            $update->execute();
            $update->close();
            $update = null;
        }

        if ($update !== null) {
            $update->bind_param("i", $delivery_id);
            $update->execute();
            $update->close();
        }

        // Update order status
        $order_status = $new_status;

        if ($new_status === "PICKED_UP") {
            $order_status = "ASSIGNED";
        }

        if ($new_status === "OUT_FOR_DELIVERY") {
            $order_status = "OUT_FOR_DELIVERY";
        }

        $order_stmt = $conn->prepare(
            "UPDATE orders SET status = ?
             WHERE order_id = ?"
        );

        $order_stmt->bind_param("si", $order_status, $order_id);
        $order_stmt->execute();
        $order_stmt->close();

        // Make rider available after delivery or cancellation
        if (in_array($new_status, ["DELIVERED", "CANCELLED"], true)) {

            $rider_stmt = $conn->prepare(
                "UPDATE riders SET status = 'AVAILABLE'
                 WHERE rider_id = ?"
            );

            $rider_stmt->bind_param("i", $rider_id);
            $rider_stmt->execute();
            $rider_stmt->close();
        }

        $conn->commit();

        echo json_encode([
            "message" => "Delivery status updated successfully",
            "delivery_id" => $delivery_id,
            "new_status" => $new_status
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