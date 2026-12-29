
<?php

include 'db_head.php';

header('Content-Type: application/json');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transaction_started = false;

try {

    $conn->begin_transaction();
    $transaction_started = true;

    $stmt = $conn->prepare("
        SELECT group_id, group_name
        FROM customer_group_master
    ");

    $stmt->execute();
    $result = $stmt->get_result();
    $customer_groups = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $conn->commit();
    $transaction_started = false;

    echo json_encode([
        'status' => 'success',
        'data' => $customer_groups
    ]);
    exit;
    

} catch (Throwable $e) {

    if ($transaction_started) {
        $conn->rollback();
    }

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

$conn->close();
exit;
?>
    