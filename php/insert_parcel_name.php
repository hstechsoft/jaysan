
<?php

include 'db_head.php';
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_type_id = (int)($_POST['parcel_type_id'] ?? 0);
    $parcel_name = trim($_POST['parcel_name'] ?? '');
    $parcel_creditor = (int)($_POST['parcel_creditor'] ?? 0);
    $parcel_endTime = trim($_POST['parcel_name_endTime'] ?? '');
    $status = $_POST['status'] ?? 'Active';
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    if ($parcel_type_id <= 0) {
        throw new Exception("Please select a parcel type.");
    }

    if ($emp_id <= 0) {
        throw new Exception("Employee ID is missing.");
    }

    if ($parcel_name === '' || $parcel_creditor <= 0) {
        throw new Exception("Parcel name is required.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid parcel name status.");
    }

    // Check parcel type
    $stmt = $conn->prepare("
        SELECT parcel_type_id
        FROM parcel_types
        WHERE parcel_type_id = ?
          AND status = 'Active'
        LIMIT 1
    ");

    $stmt->bind_param("i", $parcel_type_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("Selected parcel type is unavailable or inactive.");
    }

    $stmt->close();

    // Check duplicate parcel name within the same type
    $stmt = $conn->prepare("
        SELECT parcel_name_id
        FROM parcel_names
        WHERE parcel_type_id = ?
          AND parcel_creditor = ?
          AND status != 'Deleted'
        LIMIT 1
    ");

    $stmt->bind_param("ii", $parcel_type_id, $parcel_creditor);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("This parcel name already exists for the selected parcel type.");
    }

    $stmt->close();

    // Insert parcel name
    $stmt = $conn->prepare("
        INSERT INTO parcel_names (
            parcel_type_id,
            parcel_name,
            parcel_endTime,
            parcel_creditor,
            emp_id,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "issiis",
        $parcel_type_id,
        $parcel_name,
        $parcel_endTime,
        $parcel_creditor,
        $emp_id,
        $status
    );

    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Parcel name added successfully."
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
