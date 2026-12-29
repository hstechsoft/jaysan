
<?php

include 'db_head.php';

header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $stmt = $conn->prepare("
        SELECT
            category_id AS id,
            part_category AS name,
            primary_status,
            under_category,
            description,
            status
        FROM part_categories
        ORDER BY category_id DESC
    ");

    $stmt->execute();

    $result = $stmt->get_result();
    $categories = $result->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'status' => 'success',
        'message' => 'Category retrieved successfully.',
        'data' => $categories
    ]);

    $stmt->close();

} catch (Throwable $e) {

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

$conn->close();
exit;
?>
