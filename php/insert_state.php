<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $state = trim($_POST['state'] ?? '');
    $status = $_POST['status'] ?? 'Active';
    $country_id = (int)($_POST['country_id'] ?? 0);

    if ($country_id <= 0) {
        throw new Exception("Please select a country.");
    }
    if ($state === '') {
        throw new Exception("State name is required.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid state status.");
    }

    // Check if the selected country exists and is active
    $checkCountry = $conn->prepare("
        SELECT country_id
        FROM countries
        WHERE country_id = ?
        AND status = 'Active'
        LIMIT 1
    ");

    $checkCountry->bind_param("i", $country_id);
    $checkCountry->execute();

    if ($checkCountry->get_result()->num_rows === 0) {
        throw new Exception("Selected country is not available or inactive.");
    }

    $checkCountry->close();

    // Check duplicate state
    $check = $conn->prepare("
        SELECT state_id
        FROM states
        WHERE country_id = ?
        AND LOWER(TRIM(state)) = LOWER(TRIM(?))
        AND status != 'Deleted'
        LIMIT 1
    ");

    $check->bind_param("is", $country_id, $state);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        throw new Exception("This state already exists.");
    }

    $check->close();

    // Insert state
    $stmt = $conn->prepare("
        INSERT INTO states (state, status, country_id)
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param("ssi", $state, $status, $country_id);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "State added successfully."
    ]);

    $stmt->close();
} catch (Exception $e) {

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
