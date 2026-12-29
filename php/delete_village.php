<?php

include 'db_head.php';
header('Content-Type: application/json');

try {

    $village_id = (int)($_POST['village_id'] ?? 0);

    if ($village_id <= 0) {
        throw new Exception("Invalid area ID.");
    }

    $stmt = $conn->prepare("
        UPDATE villages
        SET status = 'Deleted'
        WHERE id = ?
    ");

    $stmt->bind_param("i", $village_id);
    $stmt->execute();

    echo json_encode([
        "status" => "success"
    ]);

    $stmt->close();

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);

}

$conn->close();
?>