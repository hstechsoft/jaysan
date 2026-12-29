
<?php
include 'db_head.php';
header('Content-Type: application/json');

try {
    $stmt = $conn->prepare("
        SELECT country_id, country, status
        FROM countries
        WHERE status != 'Deleted'
        ORDER BY country ASC
    ");

    $stmt->execute();
    $result = $stmt->get_result();

    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode([
        "status" => true,
        "data" => $data
    ]);

    $stmt->close();

} catch (Exception $e) {
    echo json_encode([
        "status" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
