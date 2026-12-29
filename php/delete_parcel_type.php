
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_type_id = (int)($_POST['parcel_type_id'] ?? 0);

    if ($parcel_type_id <= 0) {
        throw new Exception("Invalid parcel type ID.");
    }

    $conn->begin_transaction();

    // Verify parcel type exists
    $stmt = $conn->prepare("
        SELECT parcel_type_id
        FROM parcel_types
        WHERE parcel_type_id = ?
          AND status != 'Deleted'
        FOR UPDATE
    ");

    $stmt->bind_param("i", $parcel_type_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("Parcel type not found or already deleted.");
    }

    $stmt->close();

    // Soft-delete parcel services under this type
    $stmt = $conn->prepare("
        UPDATE parcel_services ps
        INNER JOIN parcel_names pn
            ON ps.parcel_name_id = pn.parcel_name_id
        SET ps.status = 'Deleted'
        WHERE pn.parcel_type_id = ?
          AND ps.status != 'Deleted'
    ");

    $stmt->bind_param("i", $parcel_type_id);
    $stmt->execute();
    $stmt->close();

    // Soft-delete parcel names under this type
    $stmt = $conn->prepare("
        UPDATE parcel_names
        SET status = 'Deleted'
        WHERE parcel_type_id = ?
          AND status != 'Deleted'
    ");

    $stmt->bind_param("i", $parcel_type_id);
    $stmt->execute();
    $stmt->close();

    // Soft-delete parcel type
    $stmt = $conn->prepare("
        UPDATE parcel_types
        SET status = 'Deleted'
        WHERE parcel_type_id = ?
          AND status != 'Deleted'
    ");

    $stmt->bind_param("i", $parcel_type_id);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Parcel type, parcel names and associated services deleted successfully."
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
