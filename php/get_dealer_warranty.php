
<?php

include 'db_head.php';

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $did = (int)($_POST['did'] ?? 0);

    if ($did <= 0) {
        throw new Exception("Invalid dealer ID.");
    }

    $query = "
        SELECT *
        FROM dealer_delivery
        WHERE did = ?
        ORDER BY deid DESC
    ";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $did);
    $stmt->execute();

    $result = $stmt->get_result();

    $warranty_data = $result->fetch_all(MYSQLI_ASSOC);

    if (empty($warranty_data)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'No warranty data found for this dealer.'
        ]);
        exit;
    }

    echo json_encode([
        'status' => 'success',
        'data' => $warranty_data
    ]);

    $stmt->close();
    $conn->close();

} catch (Exception $e) {

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);

}
?>
