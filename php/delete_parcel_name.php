
<?php

include 'db_head.php';
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_name_id = (int)($_POST['parcel_name_id'] ?? 0);

    if ($parcel_name_id <= 0) {
        throw new Exception("Invalid parcel name ID.");
    }

    $conn->begin_transaction();

    // Check parcel name
    $stmt = $conn->prepare("
        SELECT parcel_name_id
        FROM parcel_names
        WHERE parcel_name_id = ?
          AND status != 'Deleted'
        FOR UPDATE
    ");

    $stmt->bind_param("i", $parcel_name_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("Parcel name not found or already deleted.");
    }

    $stmt->close();

    // Delete associated services
    $stmt = $conn->prepare("
        UPDATE parcel_services
        SET status = 'Deleted'
        WHERE parcel_name_id = ?
          AND status != 'Deleted'
    ");

    $stmt->bind_param("i", $parcel_name_id);
    $stmt->execute();
    $stmt->close();

    // Delete parcel name
    $stmt = $conn->prepare("
        UPDATE parcel_names
        SET status = 'Deleted'
        WHERE parcel_name_id = ?
          AND status != 'Deleted'
    ");

    $stmt->bind_param("i", $parcel_name_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Parcel name and its associated services deleted successfully."
    ]);
} catch (Throwable $e) {

    $conn->rollback();

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
