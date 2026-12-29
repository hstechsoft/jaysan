
<?php

include 'db_head.php';
header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $parcel_type_id = (int)($_POST['parcel_type_id'] ?? 0);

    $sql = "
        SELECT
            pn.parcel_name_id,
            pn.parcel_type_id,
            pn.parcel_name,
            pn.parcel_endTime,
            pn.emp_id,
            pn.status,
            pt.parcel_type AS parcel_type_name
        FROM parcel_names pn
        INNER JOIN parcel_types pt
            ON pn.parcel_type_id = pt.parcel_type_id
        WHERE pn.status != 'Deleted'
          AND pt.status != 'Deleted'
    ";

    if ($parcel_type_id > 0) {
        $sql .= " AND pn.parcel_type_id = ?";
    }

    $sql .= " ORDER BY pn.parcel_name ASC";

    $stmt = $conn->prepare($sql);

    if ($parcel_type_id > 0) {
        $stmt->bind_param("i", $parcel_type_id);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    echo json_encode([
        "status" => true,
        "data" => $rows
    ]);

    $stmt->close();
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
