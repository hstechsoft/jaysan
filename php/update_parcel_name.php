
<?php

include 'db_head.php';
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_type_id = (int)($_POST['parcel_type_id'] ?? 0);
    $parcel_name_id = (int)($_POST['parcel_name_id'] ?? 0);
    $parcel_name = trim($_POST['parcel_name'] ?? '');
    $parcel_creditor = (int)($_POST['parcel_creditor'] ?? 0);
    $parcel_endTime = trim($_POST['parcel_name_endTime'] ?? '');
    $status = $_POST['status'] ?? 'Active';

    if ($parcel_type_id <= 0) {
        throw new Exception("Please select a parcel type.");
    }

    if ($parcel_name_id <= 0) {
        throw new Exception("Invalid parcel name ID.");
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

    // Check duplicate parcel name excluding current record
    $stmt = $conn->prepare("
        SELECT parcel_name_id
        FROM parcel_names
        WHERE parcel_type_id = ?
          AND parcel_creditor = ?
          AND parcel_name_id != ?
          AND status != 'Deleted'
        LIMIT 1
    ");

    $stmt->bind_param(
        "iii",
        $parcel_type_id,
        $parcel_creditor,
        $parcel_name_id
    );

    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("This parcel name already exists for the selected parcel type.");
    }

    $stmt->close();

    // Update parcel name
    $stmt = $conn->prepare("
        UPDATE parcel_names
        SET
            parcel_type_id = ?,
            parcel_name = ?,
            parcel_endTime = ?,
            parcel_creditor = ?,
            status = ?
        WHERE parcel_name_id = ?
        AND status != 'Deleted'
    ");

    $stmt->bind_param(
        "issiis",
        $parcel_type_id,
        $parcel_name,
        $parcel_endTime,
        $parcel_creditor,
        $status,
        $parcel_name_id
    );

    $stmt->execute();

    if ($stmt->affected_rows === 0) {

        $check = $conn->prepare("
            SELECT parcel_name_id
            FROM parcel_names
            WHERE parcel_name_id = ?
              AND status != 'Deleted'
        ");

        $check->bind_param("i", $parcel_name_id);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {
            throw new Exception("Parcel name not found.");
        }

        $check->close();
    }

    echo json_encode([
        "status" => "success",
        "message" => "Parcel name updated successfully."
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
