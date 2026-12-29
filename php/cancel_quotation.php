
<?php

include "db_head.php";

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $action_by = (int)($_POST['emp_id'] ?? 0);

    if ($quotation_id <= 0) {
        throw new Exception("Invalid quotation ID.");
    }

    if ($action_by <= 0) {
        throw new Exception("Employee session not found.");
    }

    $conn->begin_transaction();

    // --------------------------------------------------
    // 1. GET QUOTATION DETAILS
    // --------------------------------------------------

    $check = $conn->prepare("
        SELECT
            quotation_id,
            cus_id,
            revision_no,
            status,
            workflow_status
        FROM quotation
        WHERE quotation_id = ?
        FOR UPDATE
    ");

    $check->bind_param("i", $quotation_id);
    $check->execute();

    $quotation = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$quotation) {
        throw new Exception("Quotation not found.");
    }

    if ($quotation['status'] === 'cancelled') {
        throw new Exception("Quotation is already cancelled.");
    }

    $cus_id = (int)$quotation['cus_id'];
    $revision_no = (int)$quotation['revision_no'];

    $from_status = $quotation['workflow_status'];
    $to_status = 'cancelled';

    // --------------------------------------------------
    // 2. LOCK DIRECT PAYMENT RECORDS
    // --------------------------------------------------

    $getPayments = $conn->prepare("
        SELECT
            payment_id,
            amount,
            sts
        FROM jaysan_payment
        WHERE qid = ?
        FOR UPDATE
    ");

    $getPayments->bind_param("i", $quotation_id);
    $getPayments->execute();

    $payments = $getPayments->get_result();

    $directPaymentTotal = 0;
    $unapprovedPaymentTotal = 0;

    $transferredPaymentCount = 0;
    $deletedPaymentCount = 0;

    // Insert approved payments into customer advance.
    $insertAdvance = $conn->prepare("
        INSERT INTO sale_payment_advance (
            payment_id,
            amount,
            oid,
            qid,
            cus_id,
            advance_ref_id,
            emp_id
        ) VALUES (?, ?, NULL, NULL, ?, NULL, ?)
    ");

    // Remove quotation link from approved payments.
    $unlinkPayment = $conn->prepare("
        UPDATE jaysan_payment
        SET qid = NULL
        WHERE payment_id = ?
          AND qid = ?
          AND sts = 'approved'
    ");

    // Delete unapproved payments.
    $deletePayment = $conn->prepare("
        DELETE FROM jaysan_payment
        WHERE payment_id = ?
          AND qid = ?
          AND sts <> 'approved'
    ");

    // --------------------------------------------------
    // 3. PROCESS DIRECT PAYMENTS
    // --------------------------------------------------

    while ($payment = $payments->fetch_assoc()) {

        $payment_id = (int)$payment['payment_id'];
        $amount = (float)$payment['amount'];
        $payment_status = $payment['sts'];

        if ($payment_status === 'approved') {

            if ($amount <= 0) {
                throw new Exception(
                    "Invalid approved payment amount for payment ID: " . $payment_id
                );
            }

            // Transfer approved payment to customer advance.
            $insertAdvance->bind_param(
                "idii",
                $payment_id,
                $amount,
                $cus_id,
                $action_by
            );

            $insertAdvance->execute();

            // Remove quotation reference.
            $unlinkPayment->bind_param(
                "ii",
                $payment_id,
                $quotation_id
            );

            $unlinkPayment->execute();

            if ($unlinkPayment->affected_rows !== 1) {
                throw new Exception(
                    "Unable to transfer payment ID: " . $payment_id
                );
            }

            $directPaymentTotal += $amount;
            $transferredPaymentCount++;

        } else {

            // Delete unapproved payment when quotation is cancelled.
            $deletePayment->bind_param(
                "ii",
                $payment_id,
                $quotation_id
            );

            $deletePayment->execute();

            if ($deletePayment->affected_rows !== 1) {
                throw new Exception(
                    "Unable to delete unapproved payment ID: " . $payment_id
                );
            }

            $unapprovedPaymentTotal += $amount;
            $deletedPaymentCount++;
        }
    }

    $getPayments->close();
    $insertAdvance->close();
    $unlinkPayment->close();
    $deletePayment->close();

    // --------------------------------------------------
    // 4. GET ADVANCE PAYMENTS USED BY THIS QUOTATION
    // --------------------------------------------------

    $getAdvanceUsage = $conn->prepare("
        SELECT
            advance_id,
            amount
        FROM sale_payment_advance
        WHERE qid = ?
          AND advance_ref_id IS NOT NULL
        FOR UPDATE
    ");

    $getAdvanceUsage->bind_param("i", $quotation_id);
    $getAdvanceUsage->execute();

    $advanceUsage = $getAdvanceUsage->get_result();

    $advanceReturnedTotal = 0;
    $advanceRows = [];

    while ($row = $advanceUsage->fetch_assoc()) {

        $advanceRows[] = (int)$row['advance_id'];

        $advanceReturnedTotal += (float)$row['amount'];
    }

    $getAdvanceUsage->close();

    // --------------------------------------------------
    // 5. DELETE ADVANCE ALLOCATION ROWS
    // --------------------------------------------------

    if (!empty($advanceRows)) {

        $deleteAdvanceUsage = $conn->prepare("
            DELETE FROM sale_payment_advance
            WHERE advance_id = ?
              AND qid = ?
              AND advance_ref_id IS NOT NULL
        ");

        foreach ($advanceRows as $advance_id) {

            $deleteAdvanceUsage->bind_param(
                "ii",
                $advance_id,
                $quotation_id
            );

            $deleteAdvanceUsage->execute();

            if ($deleteAdvanceUsage->affected_rows !== 1) {
                throw new Exception(
                    "Unable to reverse advance allocation ID: " . $advance_id
                );
            }
        }

        $deleteAdvanceUsage->close();
    }

    // --------------------------------------------------
    // 6. CANCEL QUOTATION
    // --------------------------------------------------

    $update = $conn->prepare("
        UPDATE quotation
        SET
            status = 'cancelled'
        WHERE quotation_id = ?
    ");

    $update->bind_param("i", $quotation_id);
    $update->execute();

    if ($update->affected_rows !== 1) {
        throw new Exception("Unable to cancel quotation.");
    }

    $update->close();

    // --------------------------------------------------
    // 7. INSERT QUOTATION APPROVAL HISTORY
    // --------------------------------------------------

    $approval_level = 'cancellation';
    $action = 'quotation_cancelled';

    $remarks = "Quotation cancelled.";

    $remarks .= " Approved direct payments transferred to customer advance: "
        . number_format($directPaymentTotal, 2, '.', '');

    $remarks .= ". Previously used advance released: "
        . number_format($advanceReturnedTotal, 2, '.', '');

    $remarks .= ". Unapproved payments deleted: "
        . number_format($unapprovedPaymentTotal, 2, '.', '');

    $remarks .= ". Deleted unapproved payment count: "
        . $deletedPaymentCount;

    $history = $conn->prepare("
        INSERT INTO quotation_approval_history (
            quotation_id,
            revision_no,
            action_by,
            approval_level,
            action,
            from_status,
            to_status,
            remarks
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $history->bind_param(
        "iiisssss",
        $quotation_id,
        $revision_no,
        $action_by,
        $approval_level,
        $action,
        $from_status,
        $to_status,
        $remarks
    );

    $history->execute();
    $history->close();

    // --------------------------------------------------
    // 8. COMMIT TRANSACTION
    // --------------------------------------------------

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Quotation cancelled successfully.",

        "direct_payment_transferred" => $directPaymentTotal,
        "transferred_payment_count" => $transferredPaymentCount,

        "advance_payment_returned" => $advanceReturnedTotal,

        "unapproved_payment_deleted" => $unapprovedPaymentTotal,
        "deleted_payment_count" => $deletedPaymentCount
    ]);

} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Ignore rollback errors.
    }

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();

?>
