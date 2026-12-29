
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $qid = (int)($_POST['qid'] ?? 0);
    $advance_ref_id = (int)($_POST['advance_ref_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    if ($qid <= 0 || $advance_ref_id <= 0 || $emp_id <= 0) {
        throw new Exception("Quotation ID, Advance Reference ID or Employee ID is missing.");
    }

    if ($amount <= 0) {
        throw new Exception("Advance amount must be greater than zero.");
    }

    $conn->begin_transaction();

    // =====================================
    // GET SOURCE ADVANCE
    // =====================================

    $stmt = $conn->prepare("
        SELECT
            advance_id,
            amount,
            cus_id
        FROM sale_payment_advance
        WHERE advance_id = ?
        AND advance_ref_id IS NULL
        FOR UPDATE
    ");

    $stmt->bind_param("i", $advance_ref_id);
    $stmt->execute();

    $sourceAdvance = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$sourceAdvance) {
        throw new Exception("Original advance deposit not found.");
    }

    $source_amount = (float)$sourceAdvance['amount'];
    $customer_id = (int)$sourceAdvance['cus_id'];

    // =====================================
    // GET ALREADY USED ADVANCE
    // =====================================

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(amount), 0) AS used_amount
        FROM sale_payment_advance
        WHERE advance_ref_id = ?
    ");

    $stmt->bind_param("i", $advance_ref_id);
    $stmt->execute();

    $usedResult = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $used_amount = (float)$usedResult['used_amount'];

    $available_advance = $source_amount - $used_amount;

    if ($amount > $available_advance) {
        throw new Exception(
            "Insufficient advance balance. Available: "
                . number_format($available_advance, 2)
        );
    }

    // =====================================
    // GET TARGET QUOTATION
    // =====================================

    $stmt = $conn->prepare("
        SELECT quotation_id, cus_id, total_amount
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

    if ((int)$quotation['cus_id'] !== $customer_id) {
        throw new Exception("Advance belongs to a different customer.");
    }

    // =====================================
    // CALCULATE OUTSTANDING AMOUNT
    // =====================================

    $total_amount = (float)$quotation['total_amount'];

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(amount), 0) AS total_received
        FROM jaysan_payment
        WHERE qid = ?
        AND sts <> 'cancelled'
    ");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $paymentResult = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total_received = (float)$paymentResult['total_received'];

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(amount), 0) AS total_advance_used
        FROM sale_payment_advance
        WHERE qid = ?
        AND advance_ref_id IS NOT NULL
    ");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $advanceResult = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total_advance_used = (float)$advanceResult['total_advance_used'];

    $outstanding = $total_amount - $total_received - $total_advance_used;

    if ($outstanding <= 0) {
        throw new Exception("This quotation has no outstanding amount.");
    }

    if ($amount > $outstanding) {
        throw new Exception(
            "Advance amount exceeds quotation balance. Outstanding: "
                . number_format($outstanding, 2)
        );
    }

    // =====================================
    // INSERT ADVANCE USAGE
    // =====================================

    $stmt = $conn->prepare("
        INSERT INTO sale_payment_advance (
            payment_id,
            amount,
            oid,
            qid,
            cus_id,
            advance_ref_id,
            emp_id,
            dated
        ) VALUES (
            NULL,
            ?,
            NULL,
            ?,
            ?,
            ?,
            ?,
            NOW()
        )
    ");

    $stmt->bind_param(
        "diiii",
        $amount,
        $qid,
        $customer_id,
        $advance_ref_id,
        $emp_id
    );

    $stmt->execute();

    $advance_id = $conn->insert_id;

    $stmt->close();

    if ($advance_id > 0) {
        $stmt = $conn->prepare("
                    UPDATE quotation

                    SET
                        payment_status = 'approved'

                    WHERE quotation_id = ? AND payment_status != 'approved'
                ");

        $stmt->bind_param("i", $qid);

        $stmt->execute();

        $stmt->close();
    }

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Advance successfully applied to quotation.",
        "advance_id" => $advance_id,
        "advance_ref_id" => $advance_ref_id,
        "qid" => $qid,
        "amount" => $amount,
        "remaining_advance" => $available_advance - $amount,
        "quotation_outstanding" => $outstanding - $amount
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
