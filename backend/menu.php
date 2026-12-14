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

// GET: Fetch Menu Items
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT
                m.item_id,
                m.restaurant_id,
                r.name AS restaurant_name,
                m.item_name,
                m.price
            FROM menu_items m
            JOIN restaurants r
            ON m.restaurant_id = r.restaurant_id
            ORDER BY m.item_id DESC";

    $result = $conn->query($sql);

    $menu = [];

    while ($row = $result->fetch_assoc()) {
        $menu[] = $row;
    }

    echo json_encode($menu);
    exit;
}

// POST: Add Menu Item
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    $restaurant_id = filter_var(
        $data["restaurant_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $item_name = trim($data["item_name"] ?? "");
    $price = $data["price"] ?? null;

    if (
        !$restaurant_id ||
        $item_name === "" ||
        !is_numeric($price) ||
        $price < 0
    ) {
        http_response_code(400);
        echo json_encode(["error" => "Valid restaurant, item name and price are required"]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO menu_items (restaurant_id, item_name, price)
         VALUES (?, ?, ?)"
    );

    $stmt->bind_param("isd", $restaurant_id, $item_name, $price);

    if ($stmt->execute()) {

        http_response_code(201);

        echo json_encode([
            "message" => "Menu item added successfully",
            "item_id" => $conn->insert_id
        ]);

    } else {

        http_response_code(500);
        echo json_encode(["error" => "Unable to add menu item"]);

    }

    $stmt->close();
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);

?>