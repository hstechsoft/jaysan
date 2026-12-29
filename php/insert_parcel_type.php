
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_type = trim($_POST['parcel_type'] ?? '');
    $status = $_POST['status'] ?? 'Active';
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    if ($parcel_type === '') {
        throw new Exception("Parcel type is required.");
    }

    if ($emp_id <= 0) {
        throw new Exception("Employee ID is required.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid parcel type status.");
    }

    // Check duplicate parcel type
    $stmt = $conn->prepare("
        SELECT parcel_type_id
        FROM parcel_types
        WHERE LOWER(TRIM(parcel_type)) = LOWER(TRIM(?))
          AND status != 'Deleted'
        LIMIT 1
    ");

    $stmt->bind_param("s", $parcel_type);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("This parcel type already exists.");
    }

    $stmt->close();

    // Insert parcel type
    $stmt = $conn->prepare("
        INSERT INTO parcel_types (
            parcel_type,
            emp_id,
            status
        )
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param("sis", $parcel_type, $emp_id, $status);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Parcel type added successfully."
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
