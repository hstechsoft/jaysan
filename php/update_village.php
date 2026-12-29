<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $state_id = (int)($_POST['state_id'] ?? 0);
    $village_id = (int)($_POST['village_id'] ?? 0);
    $village = trim($_POST['village'] ?? '');
    $status = $_POST['status'] ?? 'Active';

    if ($state_id <= 0) {
        throw new Exception("Please select a state.");
    }

    if ($village_id <= 0) {
        throw new Exception("Invalid village ID.");
    }

    if ($village === '') {
        throw new Exception("Village name is required.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid village status.");
    }

    // Check whether selected state exists and is active
    $checkState = $conn->prepare("
        SELECT state_id
        FROM states
        WHERE state_id = ?
        AND status = 'Active'
        LIMIT 1
    ");

    $checkState->bind_param("i", $state_id);
    $checkState->execute();

    if ($checkState->get_result()->num_rows === 0) {
        throw new Exception("Selected state is not available or inactive.");
    }

    $checkState->close();

    // Check duplicate village excluding current village
    $check = $conn->prepare("
        SELECT id
        FROM villages
        WHERE state_id = ?
        AND LOWER(TRIM(village)) = LOWER(TRIM(?))
        AND id != ?
        AND status != 'Deleted'
        LIMIT 1
    ");

    $check->bind_param("isi", $state_id, $village, $village_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        throw new Exception("This village already exists in the selected state.");
    }

    $check->close();

    // Update village
    $stmt = $conn->prepare("
        UPDATE villages
        SET state_id = ?, village = ?, status = ?
        WHERE id = ?
        AND status != 'Deleted'
    ");

    $stmt->bind_param("issi", $state_id, $village, $status, $village_id);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Village updated successfully."
    ]);

    $stmt->close();

} catch (Exception $e) {

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);

}

$conn->close();
?>