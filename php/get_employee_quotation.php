
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $emp_id = (int)($_GET['emp_id'] ?? 0);
    $approval_level = trim($_GET['approval_level'] ?? '');

    if ($emp_id <= 0) {
        throw new Exception("Invalid employee ID.");
    }

    $filter = "";
    $params = [$emp_id];
    $types = "i";

    if ($approval_level === 'cancelled') {

        $filter = " AND q.status = ? ";
        $params[] = 'cancelled';
        $types .= "s";

    } else if ($approval_level !== '') {

        $filter = " AND q.current_approval_level = ? ";
        $params[] = $approval_level;
        $types .= "s";

    }

    $sql = "
        SELECT
            q.*,

            (
                SELECT parent.quotation_no
                FROM quotation parent
                WHERE parent.quotation_id = q.parent_quotation_id
            ) AS parent_quotation_no,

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

        INNER JOIN employee e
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

            INNER JOIN sale_payment_advance source_advance
                ON spa.advance_ref_id = source_advance.advance_id

            INNER JOIN jaysan_payment jp
                ON source_advance.payment_id = jp.payment_id

            WHERE spa.qid IS NOT NULL
              AND spa.advance_ref_id IS NOT NULL
              AND jp.sts = 'approved'

            GROUP BY spa.qid
        ) a ON a.qid = q.quotation_id

        WHERE q.emp_id = ?
        $filter

        ORDER BY q.quotation_id DESC
    ";

    $stmt = $conn->prepare($sql);

    // Bind dynamic parameters
    $bindParams = [$types];

    foreach ($params as $key => &$value) {
        $bindParams[] = &$value;
    }

    call_user_func_array(
        [$stmt, 'bind_param'],
        $bindParams
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $quotations = $result->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        "status" => "success",
        "data" => $quotations
    ]);

    $stmt->close();

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);

}

$conn->close();

?>
