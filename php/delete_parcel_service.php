
<?php

include 'db_head.php';
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_service_id = (int)($_POST['parcel_service_id'] ?? 0);

    if ($parcel_service_id <= 0) {
        throw new Exception("Invalid parcel service ID.");
    }

    $stmt = $conn->prepare("
        UPDATE parcel_services
        SET status = 'Deleted'
        WHERE parcel_service_id = ?
          AND status != 'Deleted'
    ");

    $stmt->bind_param("i", $parcel_service_id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        throw new Exception("Parcel service not found or already deleted.");
    }

    echo json_encode([
        "status" => "success",
        "message" => "Parcel service deleted successfully."
    ]);

    $stmt->close();
} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
