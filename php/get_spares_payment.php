
<?php

include 'db_head.php';

header('Content-Type: application/json');

$oid_arr = json_decode($_GET['oid_arr'] ?? '[]', true);
$qid_arr = json_decode($_GET['qid_arr'] ?? '[]', true);

if (!is_array($oid_arr)) $oid_arr = [];
if (!is_array($qid_arr)) $qid_arr = [];

$oid_arr = array_values(array_filter(array_map('intval', $oid_arr)));
$qid_arr = array_values(array_filter(array_map('intval', $qid_arr)));

$conditions = [];
$params = [];
$types = "";

// -----------------------------------------
// Direct Sales Order Payments
// -----------------------------------------

if (!empty($oid_arr)) {

    $placeholders = implode(',', array_fill(0, count($oid_arr), '?'));

    $conditions[] = "
        SELECT
            jp.amount,
            DATE_FORMAT(jp.payment_date, '%d-%m-%Y %h:%i %p') AS date_f,
            jp.sts,
            sof.order_no AS document_no,
            jp.ref_no,
            jp.utr_no,
            'payment' AS pay_sts,
            'Sales Order' AS document_type

        FROM jaysan_payment jp

        INNER JOIN sales_order_form sof
            ON jp.oid = sof.oid

        WHERE jp.sts = 'approved'
          AND sof.oid IN ($placeholders)
    ";

    $params = array_merge($params, $oid_arr);
    $types .= str_repeat('i', count($oid_arr));
}

// -----------------------------------------
// Direct Quotation Payments
// -----------------------------------------

if (!empty($qid_arr)) {

    $placeholders = implode(',', array_fill(0, count($qid_arr), '?'));

    $conditions[] = "
        SELECT
            jp.amount,
            DATE_FORMAT(jp.payment_date, '%d-%m-%Y %h:%i %p') AS date_f,
            jp.sts,
            q.quotation_no AS document_no,
            jp.ref_no,
            jp.utr_no,
            'payment' AS pay_sts,
            'Quotation' AS document_type

        FROM jaysan_payment jp

        INNER JOIN quotation q
            ON jp.qid = q.quotation_id

        WHERE jp.sts = 'approved'
          AND q.quotation_id IN ($placeholders)
    ";

    $params = array_merge($params, $qid_arr);
    $types .= str_repeat('i', count($qid_arr));
}

// -----------------------------------------
// Advance Taken - Sales Orders
// -----------------------------------------

if (!empty($oid_arr)) {

    $placeholders = implode(',', array_fill(0, count($oid_arr), '?'));

    $conditions[] = "
        SELECT
            spa.amount,
            DATE_FORMAT(spa.dated, '%d-%m-%Y %h:%i %p') AS date_f,

            CONCAT(
                'Advance taken from - ',
                COALESCE(sf1.order_no, q1.quotation_no, 'Unknown')
            ) AS sts,

            sof.order_no AS document_no,
            jp.ref_no,
            jp.utr_no,
            'advance' AS pay_sts,
            'Sales Order' AS document_type

        FROM sale_payment_advance spa

        INNER JOIN sales_order_form sof
            ON spa.oid = sof.oid

        INNER JOIN sale_payment_advance source_advance
            ON spa.advance_ref_id = source_advance.advance_id

        INNER JOIN jaysan_payment jp
            ON source_advance.payment_id = jp.payment_id
           AND jp.sts = 'approved'

        LEFT JOIN sales_order_form sf1
            ON source_advance.oid = sf1.oid

        LEFT JOIN quotation q1
            ON source_advance.qid = q1.quotation_id

        WHERE spa.advance_ref_id IS NOT NULL
          AND spa.oid IN ($placeholders)
    ";

    $params = array_merge($params, $oid_arr);
    $types .= str_repeat('i', count($oid_arr));
}

// -----------------------------------------
// Advance Taken - Quotations
// -----------------------------------------

if (!empty($qid_arr)) {

    $placeholders = implode(',', array_fill(0, count($qid_arr), '?'));

    $conditions[] = "
        SELECT
            spa.amount,
            DATE_FORMAT(spa.dated, '%d-%m-%Y %h:%i %p') AS date_f,

            CONCAT(
                'Advance taken from - ',
                COALESCE(sf1.order_no, q1.quotation_no, 'Unknown')
            ) AS sts,

            q.quotation_no AS document_no,
            jp.ref_no,
            jp.utr_no,
            'advance' AS pay_sts,
            'Quotation' AS document_type

        FROM sale_payment_advance spa

        INNER JOIN quotation q
            ON spa.qid = q.quotation_id

        INNER JOIN sale_payment_advance source_advance
            ON spa.advance_ref_id = source_advance.advance_id

        INNER JOIN jaysan_payment jp
            ON source_advance.payment_id = jp.payment_id
           AND jp.sts = 'approved'

        LEFT JOIN sales_order_form sf1
            ON source_advance.oid = sf1.oid

        LEFT JOIN quotation q1
            ON source_advance.qid = q1.quotation_id

        WHERE spa.advance_ref_id IS NOT NULL
          AND spa.qid IN ($placeholders)
    ";

    $params = array_merge($params, $qid_arr);
    $types .= str_repeat('i', count($qid_arr));
}

// -----------------------------------------
// Execute
// -----------------------------------------

if (empty($conditions)) {
    echo json_encode([
        "status" => "success",
        "data" => []
    ]);
    exit;
}

$sql = implode(" UNION ALL ", $conditions);
$sql .= " ORDER BY date_f ASC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "status" => "error",
        "message" => $conn->error
    ]);
    exit;
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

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
