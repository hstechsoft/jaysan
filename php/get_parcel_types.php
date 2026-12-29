
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $sql = "
        SELECT
            parcel_type_id,
            parcel_type,
            emp_id,
            status
        FROM parcel_types
        WHERE status != 'Deleted'
        ORDER BY parcel_type ASC
    ";

    $result = $conn->query($sql);

    $rows = [];

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    echo json_encode([
        "status" => true,
        "data" => $rows
    ]);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
