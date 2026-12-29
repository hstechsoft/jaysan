
<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $term = trim($_GET['term'] ?? '');

    $search = "%{$term}%";

    $stmt = $conn->prepare("
        SELECT
            v.id,
            v.village,
            v.state_id,
            s.state AS state_name
        FROM villages v
        INNER JOIN states s
            ON v.state_id = s.state_id
        WHERE v.village LIKE ?
          AND v.status = 'Active'
          AND s.status = 'Active'
        ORDER BY v.village ASC
        -- LIMIT 20
    ");

    $stmt->bind_param("s", $search);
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
