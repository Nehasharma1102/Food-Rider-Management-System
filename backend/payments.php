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

// GET: Fetch all payments
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT
                p.payment_id,
                p.order_id,
                c.name AS customer_name,
                p.amount,
                p.payment_method,
                p.payment_status,
                p.payment_date
            FROM payments p
            JOIN orders o ON p.order_id = o.order_id
            JOIN customers c ON o.customer_id = c.customer_id
            ORDER BY p.payment_id DESC";

    $result = $conn->query($sql);

    if (!$result) {
        http_response_code(500);
        echo json_encode(["error" => "Unable to fetch payments"]);
        exit;
    }

    $payments = [];

    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
    }

    echo json_encode($payments);
    exit;
}


// POST: Update payment status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid JSON data"]);
        exit;
    }

    $payment_id = filter_var(
        $data["payment_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $payment_status = strtoupper(
        trim($data["payment_status"] ?? "")
    );

    $allowed_statuses = ["PAID", "FAILED", "REFUNDED"];

    if (
        !$payment_id ||
        !in_array($payment_status, $allowed_statuses, true)
    ) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid payment ID or status"]);
        exit;
    }

    $stmt = $conn->prepare(
        "UPDATE payments
         SET payment_status = ?
         WHERE payment_id = ?"
    );

    $stmt->bind_param("si", $payment_status, $payment_id);

    if ($stmt->execute() && $stmt->affected_rows >= 0) {

        if ($stmt->affected_rows === 0) {
            $check = $conn->prepare(
                "SELECT payment_id FROM payments WHERE payment_id = ?"
            );
            $check->bind_param("i", $payment_id);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();

            if (!$exists) {
                http_response_code(404);
                echo json_encode(["error" => "Payment not found"]);
                $stmt->close();
                exit;
            }
        }

        echo json_encode([
            "message" => "Payment status updated successfully",
            "payment_id" => $payment_id,
            "payment_status" => $payment_status
        ]);

    } else {
        http_response_code(500);
        echo json_encode(["error" => "Unable to update payment"]);
    }

    $stmt->close();
    exit;
}

http_response_code(405);

echo json_encode([
    "error" => "Method not allowed"
]);

?>