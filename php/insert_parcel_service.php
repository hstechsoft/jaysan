
<?php

include 'db_head.php';
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_type_id = (int)($_POST['parcel_type_id'] ?? 0);
    $parcel_name_id = (int)($_POST['parcel_name_id'] ?? 0);
    $parcel_service = trim($_POST['parcel_service'] ?? '');

    $parcel_endTime = trim($_POST['parcel_endTime'] ?? '');
    $parcel_office_location = trim($_POST['office_location'] ?? '');
    $parcel_office_phone = trim($_POST['office_phone'] ?? '');

    $status = $_POST['status'] ?? 'Active';
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    if ($parcel_type_id <= 0) {
        throw new Exception("Please select a parcel type.");
    }

    if ($parcel_name_id <= 0) {
        throw new Exception("Please select a parcel name.");
    }

    if ($parcel_service === '' || !ctype_digit($parcel_service) || (int)$parcel_service <= 0) {
        throw new Exception("Please select a valid service area from the suggestions.");
    }

    if ($emp_id <= 0) {
        throw new Exception("Employee ID is missing.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid parcel service status.");
    }

    // Check selected parcel type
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

    // Check parcel name belongs to selected type
    $stmt = $conn->prepare("
        SELECT parcel_name_id
        FROM parcel_names
        WHERE parcel_name_id = ?
          AND parcel_type_id = ?
          AND status = 'Active'
        LIMIT 1
    ");

    $stmt->bind_param("ii", $parcel_name_id, $parcel_type_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("Selected parcel name does not belong to this parcel type or is inactive.");
    }

    $stmt->close();

    // Check selected village
    $village_id = (int)$parcel_service;

    $stmt = $conn->prepare("
        SELECT id
        FROM villages
        WHERE id = ?
          AND status = 'Active'
        LIMIT 1
    ");

    $stmt->bind_param("i", $village_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {
        throw new Exception("Selected service area is unavailable or inactive.");
    }

    $stmt->close();

    // Check duplicate service within the same parcel name
    $stmt = $conn->prepare("
        SELECT parcel_service_id
        FROM parcel_services
        WHERE parcel_name_id = ?
          AND parcel_service = ?
          AND status != 'Deleted'
        LIMIT 1
    ");

    $stmt->bind_param("is", $parcel_name_id, $parcel_service);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("This service area already exists for the selected parcel name.");
    }

    $stmt->close();

    // Insert service
    $stmt = $conn->prepare("
        INSERT INTO parcel_services (
            parcel_name_id,
            parcel_service,
            parcel_service_office_location,
            parcel_service_office_phone,
            parcel_endTime,
            emp_id,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iisssis",
        $parcel_name_id,
        $parcel_service,
        $parcel_office_location,
        $parcel_office_phone,
        $parcel_endTime,
        $emp_id,
        $status
    );

    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Parcel service added successfully."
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
