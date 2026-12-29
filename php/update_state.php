<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $state_id = (int)($_POST['state_id'] ?? 0);
    $state = trim($_POST['state'] ?? '');
    $status = $_POST['status'] ?? 'Active';
    $country_id = (int)($_POST['country_id'] ?? 0);

    if ($state_id <= 0) {
        throw new Exception("Invalid state ID.");
    }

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

    // Check duplicate state excluding current state
    $check = $conn->prepare("
        SELECT state_id
        FROM states
        WHERE country_id = ?
        AND LOWER(TRIM(state)) = LOWER(TRIM(?))
        AND state_id != ?
        AND status != 'Deleted'
        LIMIT 1
    ");

    $check->bind_param("isi", $country_id, $state, $state_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        throw new Exception("This state name already exists.");
    }

    $check->close();

    // Update state
    $stmt = $conn->prepare("
        UPDATE states
        SET country_id = ?, state = ?, status = ?
        WHERE state_id = ?
        AND status != 'Deleted'
    ");

    $stmt->bind_param(
        "issi",
        $country_id,
        $state,
        $status,
        $state_id
    );
    $stmt->execute();

    if ($stmt->affected_rows >= 0) {

        echo json_encode([
            "status" => "success",
            "message" => "State updated successfully."
        ]);
    }

    $stmt->close();
} catch (Exception $e) {

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
