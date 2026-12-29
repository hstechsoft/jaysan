
<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $term = trim($_GET['term'] ?? '');

    $search = "%{$term}%";

    $stmt = $conn->prepare("
        SELECT
            *
        FROM creditors
        WHERE creditor_name LIKE ?
        ORDER BY creditor_name ASC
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
