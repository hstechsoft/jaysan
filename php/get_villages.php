<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $state_id = $_POST['state_id'] ?? '';

    if ($state_id !== '') {

        $stmt = $conn->prepare("
            SELECT
                v.*,
                s.state AS state_name
            FROM villages v
            LEFT JOIN states s
                ON v.state_id = s.state_id
            WHERE v.state_id = ?
            AND v.status != 'Deleted'
            ORDER BY v.village ASC
        ");

        $stmt->bind_param("i", $state_id);

    } else {

        $stmt = $conn->prepare("
            SELECT
                v.*,
                s.state AS state_name
            FROM villages v
            LEFT JOIN states s
                ON v.state_id = s.state_id
            WHERE v.status != 'Deleted'
            ORDER BY v.village ASC
        ");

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

} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        "status" => false,
        "message" => $e->getMessage()
    ]);

}

$conn->close();

?>