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

// GET: Fetch all orders
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT
                o.order_id,
                c.name AS customer_name,
                r.name AS restaurant_name,
                o.total_amount,
                o.status,
                o.order_date
            FROM orders o
            JOIN customers c
                ON o.customer_id = c.customer_id
            JOIN restaurants r
                ON o.restaurant_id = r.restaurant_id
            ORDER BY o.order_id DESC";

    $result = $conn->query($sql);

    if (!$result) {
        http_response_code(500);
        echo json_encode(["error" => "Unable to fetch orders"]);
        exit;
    }

    $orders = [];

    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    echo json_encode($orders);
    exit;
}


// POST: Create a new order
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON data"]);
        exit;
    }

    $customer_id = filter_var(
        $data["customer_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $restaurant_id = filter_var(
        $data["restaurant_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $total_amount = $data["total_amount"] ?? null;

    $payment_method = strtoupper(
        trim($data["payment_method"] ?? "UPI")
    );

    if (
        !$customer_id ||
        !$restaurant_id ||
        !is_numeric($total_amount) ||
        $total_amount <= 0
    ) {
        http_response_code(400);
        echo json_encode(["error" => "Valid customer, restaurant and amount are required"]);
        exit;
    }

    $allowed_methods = ["CASH", "UPI", "CARD"];

    if (!in_array($payment_method, $allowed_methods, true)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid payment method"]);
        exit;
    }

    // Start transaction
    $conn->begin_transaction();

    try {

        // Insert order
        $stmt = $conn->prepare(
            "INSERT INTO orders
            (customer_id, restaurant_id, total_amount)
            VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "iid",
            $customer_id,
            $restaurant_id,
            $total_amount
        );

        $stmt->execute();

        $order_id = $conn->insert_id;

        $stmt->close();

        // Create pending payment
        $payment_stmt = $conn->prepare(
            "INSERT INTO payments
            (order_id, amount, payment_method, payment_status)
            VALUES (?, ?, ?, 'PENDING')"
        );

        $payment_stmt->bind_param(
            "ids",
            $order_id,
            $total_amount,
            $payment_method
        );

        $payment_stmt->execute();

        $payment_stmt->close();

        // Commit transaction
        $conn->commit();

        http_response_code(201);

        echo json_encode([
            "message" => "Order created successfully",
            "order_id" => $order_id,
            "payment_status" => "PENDING"
        ]);

    } catch (Exception $e) {

        $conn->rollback();

        http_response_code(500);

        echo json_encode([
            "error" => "Unable to create order"
        ]);
    }

    exit;
}

http_response_code(405);

echo json_encode([
    "error" => "Method not allowed"
]);

?>