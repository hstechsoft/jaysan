
<?php

include 'db_head.php';
include 'price_validation.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $emp_id = (int)($_POST['emp_id'] ?? 0);
    $part_id = (int)($_POST['part_id'] ?? 0);

    $valid_from = normalizeDateTime($_POST['valid_from'] ?? '');
    $valid_to = normalizeDateTime($_POST['valid_to'] ?? '');

    $purchase_price = $_POST['purchase_price'] ?? null;
    $selling_price = $_POST['selling_price'] ?? null;
    $mrp_price = $_POST['mrp_price'] ?? null;

    $purchase_price = ($purchase_price === '' || $purchase_price === null)
        ? null : (float)$purchase_price;

    $selling_price = ($selling_price === '' || $selling_price === null)
        ? null : (float)$selling_price;

    $mrp_price = ($mrp_price === '' || $mrp_price === null)
        ? null : (float)$mrp_price;

    if (!$emp_id || !$part_id || !$valid_from) {
        throw new Exception("Required fields are missing.");
    }

    if (
        $purchase_price === null &&
        $selling_price === null &&
        $mrp_price === null
    ) {
        throw new Exception(
            "At least one price is required."
        );
    }

    $conn->begin_transaction();

    validatePriceTimeline(
        $conn,
        $part_id,
        $valid_from,
        $valid_to
    );

    $now = date('Y-m-d H:i:s');

    if ($valid_from > $now) {
        $status = 'Upcoming';
    } elseif ($valid_to !== null && $valid_to <= $now) {
        $status = 'Expired';
    } else {
        $status = 'Active';
    }

    $stmt = $conn->prepare("
        INSERT INTO price (
            emp_id,
            part_id,
            valid_from_date,
            valid_to_date,
            purchase_price,
            selling_price,
            mrp_price,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iissddds",
        $emp_id,
        $part_id,
        $valid_from,
        $valid_to,
        $purchase_price,
        $selling_price,
        $mrp_price,
        $status
    );

    $stmt->execute();

    $stmt->close();

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Price details inserted successfully.'
    ]);

} catch (Throwable $e) {

    if ($conn->connect_errno === 0) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {}
    }

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);

}

$conn->close();
exit;
?>
