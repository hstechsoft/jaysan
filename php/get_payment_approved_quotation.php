<?php

include 'db_head.php';

header('Content-Type: application/json');

$emp_id = $_GET['emp_id'] ?? '';

$sql = "SELECT
        q.*, (select quotation_no from quotation where quotation_id = q.parent_quotation_id) as parent_quotation_no,
        e.emp_name AS employee_name,

        COALESCE(p.total_paid, 0) AS total_paid,
        COALESCE(a.advance_used, 0) AS advance_used,

        (
            COALESCE(p.total_paid, 0) +
            COALESCE(a.advance_used, 0)
        ) AS total_received,

        (
            q.total_amount -
            COALESCE(p.total_paid, 0) -
            COALESCE(a.advance_used, 0)
        ) AS balance

    FROM quotation q

    JOIN employee e
        ON q.emp_id = e.emp_id

    LEFT JOIN (
        SELECT
            qid,
            SUM(amount) AS total_paid
        FROM jaysan_payment
        WHERE sts = 'approved'
          AND qid IS NOT NULL
        GROUP BY qid
    ) p ON p.qid = q.quotation_id

    LEFT JOIN (
        SELECT
            spa.qid,
            SUM(spa.amount) AS advance_used
        FROM sale_payment_advance spa

        JOIN sale_payment_advance source_advance
            ON spa.advance_ref_id = source_advance.advance_id

        JOIN jaysan_payment jp
            ON source_advance.payment_id = jp.payment_id

        WHERE spa.qid IS NOT NULL
          AND spa.advance_ref_id IS NOT NULL
          AND jp.sts = 'approved'

        GROUP BY spa.qid
    ) a ON a.qid = q.quotation_id

    WHERE q.section_status = 'dispatch' AND q.workflow_status = 'ready_to_parcel' AND q.status = 'created'

    ORDER BY q.quotation_id DESC
";

$stmt = $conn->prepare($sql);
// $stmt->bind_param("i", $emp_id);
$stmt->execute();

$result = $stmt->get_result();

$quotations = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    "status" => "success",
    "data" => $quotations
]);

$stmt->close();
$conn->close();

?>