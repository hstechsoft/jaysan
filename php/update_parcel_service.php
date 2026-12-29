
<?php

include 'db_head.php';
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_service_id = (int)($_POST['parcel_service_id'] ?? 0);
    $parcel_type_id = (int)($_POST['parcel_type_id'] ?? 0);
    $parcel_name_id = (int)($_POST['parcel_name_id'] ?? 0);
    $parcel_service = trim($_POST['parcel_service'] ?? '');

    $parcel_endTime = trim($_POST['parcel_endTime'] ?? '');
    $parcel_office_location = trim($_POST['office_location'] ?? '');
    $parcel_office_phone = trim($_POST['office_phone'] ?? '');

    $status = $_POST['status'] ?? 'Active';

    if ($parcel_service_id <= 0) {
        throw new Exception("Parcel service ID is required.");
    }

    if ($parcel_type_id <= 0 || $parcel_name_id <= 0) {
        throw new Exception("Please select parcel type and parcel name.");
    }

    if ($parcel_service === '' || !ctype_digit($parcel_service) || (int)$parcel_service <= 0) {
        throw new Exception("Please select a valid service area from the suggestions.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid parcel service status.");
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

    // Check village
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

    // Duplicate check excluding current record
    $stmt = $conn->prepare("
        SELECT parcel_service_id
        FROM parcel_services
        WHERE parcel_service_id != ?
          AND parcel_name_id = ?
          AND parcel_service = ?
          AND status != 'Deleted'
        LIMIT 1
    ");

    $stmt->bind_param(
        "iis",
        $parcel_service_id,
        $parcel_name_id,
        $parcel_service
    );

    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("This service area already exists for the selected parcel name.");
    }

    $stmt->close();

    // Update service
    $stmt = $conn->prepare("
        UPDATE parcel_services
        SET
            parcel_name_id = ?,
            parcel_service = ?,
            parcel_service_office_location = ?,
            parcel_service_office_phone = ?,
            parcel_endTime = ?,
            status = ?
        WHERE parcel_service_id = ?
          AND status != 'Deleted'
    ");

    $stmt->bind_param(
        "iissssi",
        $parcel_name_id,
        $parcel_service,
        $parcel_office_location,
        $parcel_office_phone,
        $parcel_endTime,
        $status,
        $parcel_service_id
    );

    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        // A matching record may have been submitted without any changes.
        $check = $conn->prepare("
            SELECT parcel_service_id
            FROM parcel_services
            WHERE parcel_service_id = ?
              AND status != 'Deleted'
        ");
        $check->bind_param("i", $parcel_service_id);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {
            throw new Exception("Parcel service not found.");
        }

        $check->close();
    }

    echo json_encode([
        "status" => "success",
        "message" => "Parcel service updated successfully."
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
