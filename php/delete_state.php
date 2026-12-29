
<?php

include 'db_head.php';

header('Content-Type: application/json');

try {

    $state_id = (int)($_POST['state_id'] ?? 0);

    if ($state_id <= 0) {
        throw new Exception("Invalid state ID.");
    }

    // Start transaction
    $conn->begin_transaction();

    // Check whether state exists
    $check = $conn->prepare("
        SELECT state_id
        FROM states
        WHERE state_id = ?
        AND status != 'Deleted'
        FOR UPDATE
    ");

    $check->bind_param("i", $state_id);
    $check->execute();

    $state = $check->get_result()->fetch_assoc();

    if (!$state) {
        throw new Exception("State not found or already deleted.");
    }

    // Delete all villages that are not already deleted
    $updateVillages = $conn->prepare("
        UPDATE villages
        SET status = 'Deleted'
        WHERE state_id = ?
        AND status != 'Deleted'
    ");

    $updateVillages->bind_param("i", $state_id);
    $updateVillages->execute();

    // Delete state
    $updateState = $conn->prepare("
        UPDATE states
        SET status = 'Deleted'
        WHERE state_id = ?
    ");

    $updateState->bind_param("i", $state_id);
    $updateState->execute();

    // Commit transaction
    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "State and its associated villages deleted successfully."
    ]);

    $check->close();
    $updateVillages->close();
    $updateState->close();

} catch (Exception $e) {

    $conn->rollback();

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);

}

$conn->close();

?>
