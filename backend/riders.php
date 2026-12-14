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

// GET: Fetch all riders
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT * FROM riders ORDER BY rider_id DESC";
    $result = $conn->query($sql);

    $riders = [];

    while ($row = $result->fetch_assoc()) {
        $riders[] = $row;
    }

    echo json_encode($riders);
    exit;
}


// POST: Add new rider
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    $name = trim($data["name"] ?? "");
    $phone = trim($data["phone"] ?? "");
    $vehicle = trim($data["vehicle"] ?? "");
    $vehicle_number = trim($data["vehicle_number"] ?? "");

    if ($name === "" || $phone === "" || $vehicle === "" || $vehicle_number === "") {
        http_response_code(400);
        echo json_encode(["error" => "All fields are required"]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO riders (name, phone, vehicle, vehicle_number, status)
         VALUES (?, ?, ?, ?, 'AVAILABLE')"
    );

    $stmt->bind_param("ssss", $name, $phone, $vehicle, $vehicle_number);

    if ($stmt->execute()) {

        http_response_code(201);

        echo json_encode([
            "message" => "Rider added successfully",
            "rider_id" => $conn->insert_id
        ]);

    } else {

        http_response_code(500);
        echo json_encode(["error" => "Unable to add rider"]);

    }

    $stmt->close();
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed"]);

?>