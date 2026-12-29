
<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $parcel_name_id = (int)($_GET['parcel_name_id'] ?? 0);

    $sql = "
        SELECT
            ps.parcel_service_id,
            ps.parcel_name_id,
            ps.parcel_service,
            ps.parcel_endTime,
            ps.parcel_service_office_location,
            ps.parcel_service_office_phone,
            ps.emp_id,
            ps.status,

            v.village AS parcel_service_name,

            pn.parcel_name,
            pn.parcel_type_id,
            pt.parcel_type

        FROM parcel_services ps

        LEFT JOIN parcel_names pn
            ON ps.parcel_name_id = pn.parcel_name_id

        LEFT JOIN parcel_types pt
            ON pn.parcel_type_id = pt.parcel_type_id

        LEFT JOIN villages v
            ON CAST(ps.parcel_service AS UNSIGNED) = v.id

        WHERE ps.status != 'Deleted'
    ";

    if ($parcel_name_id > 0) {
        $sql .= " AND ps.parcel_name_id = ?";
    }

    $sql .= " ORDER BY v.village ASC";

    $stmt = $conn->prepare($sql);

    if ($parcel_name_id > 0) {
        $stmt->bind_param("i", $parcel_name_id);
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
