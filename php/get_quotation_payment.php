
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $qid = (int)($_GET['qid'] ?? 0);

    if ($qid <= 0) {
        throw new Exception("Quotation ID is missing.");
    }

    // =====================================
    // GET QUOTATION PAYMENT SUMMARY
    // =====================================

    $stmt = $conn->prepare("
    SELECT
        q.quotation_id,
        q.quotation_no,
        q.total_amount,

        COALESCE(SUM(
            CASE
                WHEN LOWER(jp.sts) NOT IN ('cancelled', 'decline')
                THEN jp.amount
                ELSE 0
            END
        ), 0) AS total_paid

    FROM quotation q

    LEFT JOIN jaysan_payment jp
        ON q.quotation_id = jp.qid

    WHERE q.quotation_id = ?

    GROUP BY
        q.quotation_id,
        q.quotation_no,
        q.total_amount
");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $payment = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$payment) {
        throw new Exception("Quotation not found.");
    }

    // =====================================
    // GET ADVANCE USED FOR THIS QUOTATION
    // =====================================

    $advanceStmt = $conn->prepare("
        SELECT
            COALESCE(SUM(amount), 0) AS total_advance_used

        FROM sale_payment_advance

        WHERE qid = ?
        AND advance_ref_id IS NOT NULL
    ");

    $advanceStmt->bind_param("i", $qid);
    $advanceStmt->execute();

    $advanceData = $advanceStmt->get_result()->fetch_assoc();
    $advanceStmt->close();

    // =====================================
    // CALCULATE TOTALS
    // =====================================

    $total_amount = (float)$payment['total_amount'];

    $total_paid = (float)$payment['total_paid'];

    $total_advance_used = (float)$advanceData['total_advance_used'];

    $total_received = $total_paid + $total_advance_used;

    $balance = $total_amount - $total_received;

    // =====================================
    // GET COMPLETE PAYMENT DETAILS
    // =====================================

    $detailsStmt = $conn->prepare("
        SELECT *
        FROM quotation_payment_full
        WHERE qid = ?
    ");

    $detailsStmt->bind_param("i", $qid);
    $detailsStmt->execute();

    $quotationPaymentDetails = $detailsStmt->get_result()->fetch_assoc();

    $detailsStmt->close();

    // =====================================
    // RESPONSE
    // =====================================

    echo json_encode([

        "status" => "success",

        "payment" => [

            "quotation_id" => $qid,

            "quotation_no" => $payment['quotation_no'],

            "total_amount" => $total_amount,

            "total_paid" => $total_paid,

            "total_advance_used" => $total_advance_used,

            "total_received" => $total_received,

            "balance" => $balance

        ],

        "payment_details" => $quotationPaymentDetails

    ]);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

?>
