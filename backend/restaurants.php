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

// GET: Fetch Restaurants
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT * FROM restaurants ORDER BY restaurant_id DESC";
    $result = $conn->query($sql);

    $restaurants = [];

    while ($row = $result->fetch_assoc()) {
        $restaurants[] = $row;
    }

    echo json_encode($restaurants);
    exit;
}

// POST: Add Restaurant
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    $name = trim($data["name"] ?? "");
    $phone = trim($data["phone"] ?? "");
    $address = trim($data["address"] ?? "");

    if ($name === "" || $address === "") {
        http_response_code(400);
        echo json_encode(["error" => "Name and address are required"]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO restaurants (name, phone, address) VALUES (?, ?, ?)"
    );

    $stmt->bind_param("sss", $name, $phone, $address);

    if ($stmt->execute()) {

        http_response_code(201);

        echo json_encode([
            "message" => "Restaurant added successfully",
            "restaurant_id" => $conn->insert_id
        ]);

    } else {

        http_response_code(500);
        echo json_encode(["error" => "Unable to add restaurant"]);

    }

    $stmt->close();
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);

?>