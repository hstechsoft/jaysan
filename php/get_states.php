<?php

include 'db_head.php';
header('Content-Type: application/json');

$country_id = (int)($_POST['country_id'] ?? 0);

try {

    $sql = "SELECT
    s.state_id,
    s.country_id,
    s.state,
    s.status,
    c.country AS country_name
FROM states s
INNER JOIN countries c
    ON c.country_id = s.country_id
WHERE s.status != 'Deleted'
AND c.status = 'Active'
AND (? = 0 OR s.country_id = ?)
ORDER BY s.state ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $country_id, $country_id);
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
} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        "status" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
