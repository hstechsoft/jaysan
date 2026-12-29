
<?php

include 'db_head.php';

header('Content-Type: application/json');

$qid = intval($_GET['qid'] ?? 0);

if ($qid <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid quotation ID"
    ]);
    exit;
}

$sql = "
    SELECT
        x.*,

        ROUND(
            x.taxable_amount * COALESCE(x.gst, 0) / 100,
            2
        ) AS gst_amount,

        ROUND(
            x.taxable_amount +
            (x.taxable_amount * COALESCE(x.gst, 0) / 100),
            2
        ) AS amount

    FROM (
        SELECT
            qp.id AS quotation_product_id,
            qp.part_id,
            qp.discount,
            qp.gst,
            qp.qty,
            qp.uom,
            qp.price,

            q.quotation_no,

            ROUND(qp.qty * qp.price, 2) AS base_amount,

            ROUND(
                (qp.qty * qp.price) *
                COALESCE(qp.discount, 0) / 100,
                2
            ) AS discount_amount,

            ROUND(
                (qp.qty * qp.price) -
                ((qp.qty * qp.price) *
                COALESCE(qp.discount, 0) / 100),
                2
            ) AS taxable_amount

        FROM quotation_product qp

        INNER JOIN quotation q
            ON q.quotation_id = qp.quotation_id

        WHERE qp.quotation_id = ?
    ) x
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $qid);
$stmt->execute();

$result = $stmt->get_result();

$data = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    "status" => "success",
    "data" => $data
]);

$stmt->close();
$conn->close();

?>
