
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $qid = (int)($_POST['qid'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment_date = trim($_POST['payment_date'] ?? '');
    $ref_no = trim($_POST['ref_no'] ?? '');
    $utr_no = trim($_POST['utr_no'] ?? '');
    $emp_id = (int)($_POST['emp_id'] ?? 0);
    $bank_id = (int)($_POST['bank_id'] ?? 0);

    if ($qid <= 0 || $emp_id <= 0 || $bank_id <= 0) {
        throw new Exception("Quotation ID, Employee ID or Bank ID is missing.");
    }

    if ($amount <= 0) {
        throw new Exception("Payment amount must be greater than zero.");
    }

    if ($payment_date === '') {
        throw new Exception("Payment date is required.");
    }

    $conn->begin_transaction();

    // =====================================
    // GET QUOTATION DETAILS
    // =====================================

    $stmt = $conn->prepare("
        SELECT
            quotation_id,
            quotation_no,
            cus_id,
            total_amount
        FROM quotation
        WHERE quotation_id = ?
        FOR UPDATE
    ");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $quotation = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$quotation) {
        throw new Exception("Quotation not found.");
    }

    $customer_id = (int)$quotation['cus_id'];
    $quotation_no = $quotation['quotation_no'];

    // =====================================
    // INSERT PAYMENT
    // =====================================

    $oid = null;

    $insert = $conn->prepare("
        INSERT INTO jaysan_payment (
            amount,
            payment_date,
            oid,
            qid,
            ref_no,
            bank_id,
            sts,
            utr_no
        ) VALUES (?, ?, ?, ?, ?, ?, 'not_approve', ?)
    ");

    $insert->bind_param(
        "dsiisis",
        $amount,
        $payment_date,
        $oid,
        $qid,
        $ref_no,
        $bank_id,
        $utr_no
    );

    $insert->execute();

    $payment_id = $conn->insert_id;

    $insert->close();

    // =====================================
    // DISTRIBUTE PAYMENT / EXCESS ADVANCE
    // =====================================

    require_once __DIR__ . '/modify_quotation_payment.php';

    $summary = modify_quotation_payment(
        $conn,
        $qid,
        $customer_id,
        $emp_id
    );

    $conn->commit();

    // =====================================
    // SEND ADMIN NOTIFICATION
    // =====================================

    try {

        $admin_firebase_uids = [];

        $result = $conn->query("
            SELECT firebase_uid
            FROM employee
            WHERE emp_role = 'admin'
            AND firebase_uid IS NOT NULL
            AND firebase_uid <> ''
        ");

        while ($row = $result->fetch_assoc()) {
            $admin_firebase_uids[] = $row['firebase_uid'];
        }

        if (count($admin_firebase_uids) > 0) {

            require_once __DIR__ . '/send_fcm.php';

            $title = "Quotation Payment: " . $quotation_no;

            $body = "A payment of ₹"
                . number_format($amount, 2)
                . " has been received for quotation "
                . $quotation_no
                . ". UTR No: "
                . $utr_no
                . ". Please review and approve the payment.";

            $url = "https://jaysan.cloud/sales_payment_approval.html";

            send_fcm(
                $admin_firebase_uids,
                $title,
                $body,
                $url
            );
        }

    } catch (Throwable $notificationError) {
        // Payment is already saved. Notification failure must not undo it.
        error_log($notificationError->getMessage());
    }

    echo json_encode([
        "status" => "success",
        "message" => "Quotation payment inserted successfully.",
        "payment_id" => $payment_id,
        "quotation_id" => $qid,
        "quotation_no" => $quotation_no,
        "amount" => $amount,
        "advance_summary" => $summary
    ]);

} catch (Throwable $e) {

    if (isset($conn)) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
        }
    }

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

?>
