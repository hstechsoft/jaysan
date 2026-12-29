
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_type_id = (int)($_POST['parcel_type_id'] ?? 0);
    $parcel_type = trim($_POST['parcel_type'] ?? '');
    $status = $_POST['status'] ?? 'Active';
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    if ($parcel_type_id <= 0) {
        throw new Exception("Invalid parcel type ID.");
    }

    if ($parcel_type === '') {
        throw new Exception("Parcel type is required.");
    }

    if ($emp_id <= 0) {
        throw new Exception("Employee ID is required.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid parcel type status.");
    }

    // Check whether parcel type exists
    $stmt = $conn->prepare("
        SELECT parcel_type_id
        FROM parcel_types
        WHERE parcel_type_id = ?
          AND status != 'Deleted'
        LIMIT 1
    ");

    $stmt->bind_param("i", $parcel_type_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("Parcel type not found.");
    }

    $stmt->close();

    // Check duplicate parcel type excluding current record
    $stmt = $conn->prepare("
        SELECT parcel_type_id
        FROM parcel_types
        WHERE LOWER(TRIM(parcel_type)) = LOWER(TRIM(?))
          AND parcel_type_id != ?
          AND status != 'Deleted'
        LIMIT 1
    ");

    $stmt->bind_param("si", $parcel_type, $parcel_type_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("This parcel type already exists.");
    }

    $stmt->close();

    // Update parcel type
    $stmt = $conn->prepare("
        UPDATE parcel_types
        SET
            parcel_type = ?,
            status = ?,
            emp_id = ?
        WHERE parcel_type_id = ?
          AND status != 'Deleted'
    ");

    $stmt->bind_param(
        "ssii",
        $parcel_type,
        $status,
        $emp_id,
        $parcel_type_id
    );

    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Parcel type updated successfully."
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
