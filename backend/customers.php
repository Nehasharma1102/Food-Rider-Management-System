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

// Fetch all customers
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT * FROM customers ORDER BY customer_id DESC";

    $result = $conn->query($sql);

    $customers = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }
    }

    echo json_encode($customers);
    exit;
}


// Add new customer
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    $name = trim($data["name"] ?? "");
    $phone = trim($data["phone"] ?? "");
    $address = trim($data["address"] ?? "");

    if ($name === "" || $phone === "" || $address === "") {
        http_response_code(400);
        echo json_encode(["error" => "All fields are required"]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)"
    );

    $stmt->bind_param("sss", $name, $phone, $address);

    if ($stmt->execute()) {
        http_response_code(201);

        echo json_encode([
            "message" => "Customer added successfully",
            "customer_id" => $conn->insert_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Unable to add customer"]);
    }

    $stmt->close();
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);

?>