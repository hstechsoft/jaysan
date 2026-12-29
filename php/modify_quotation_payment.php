
<?php

function modify_quotation_payment(
    mysqli $conn,
    int $qid,
    int $customer_id,
    int $emp_id
) {

    // ==========================================
    // 1. GET QUOTATION TOTAL
    // ==========================================

    $stmt = $conn->prepare("
        SELECT total_amount, workflow_status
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

    $total_amount = (float)$quotation['total_amount'];

    // ==========================================
    // 2. GET APPROVED ADVANCE ALREADY USED
    // ==========================================

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(spa.amount), 0) AS total_advance_used

        FROM sale_payment_advance spa

        INNER JOIN sale_payment_advance source
            ON spa.advance_ref_id = source.advance_id

        INNER JOIN jaysan_payment jp
            ON source.payment_id = jp.payment_id

        WHERE spa.qid = ?
          AND spa.advance_ref_id IS NOT NULL
          AND jp.sts = 'approved'
    ");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $advanceResult = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total_advance_used = (float)$advanceResult['total_advance_used'];

    // ==========================================
    // 3. REMAINING QUOTATION AMOUNT
    // ==========================================

    $remaining_debit = max(
        0,
        $total_amount - $total_advance_used
    );

    // ==========================================
    // 4. FETCH QUOTATION PAYMENTS
    // ==========================================

    $stmt = $conn->prepare("
        SELECT payment_id, amount
        FROM jaysan_payment
        WHERE qid = ?
          AND sts <> 'cancelled'
        ORDER BY payment_id ASC
        FOR UPDATE
    ");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // ==========================================
    // 5. ALLOCATE PAYMENT / CREATE ADVANCE
    // ==========================================

    foreach ($payments as $payment) {

        $payment_id = (int)$payment['payment_id'];
        $payment_amount = (float)$payment['amount'];

        $allocated_amount = min(
            $payment_amount,
            $remaining_debit
        );

        $remaining_debit -= $allocated_amount;

        $advance_amount = $payment_amount - $allocated_amount;

        // Get existing advance deposit
        $advanceStmt = $conn->prepare("
            SELECT advance_id
            FROM sale_payment_advance
            WHERE payment_id = ?
              AND qid = ?
              AND advance_ref_id IS NULL
            LIMIT 1
            FOR UPDATE
        ");

        $advanceStmt->bind_param("ii", $payment_id, $qid);
        $advanceStmt->execute();

        $existingAdvance = $advanceStmt->get_result()->fetch_assoc();
        $advanceStmt->close();

        if ($advance_amount > 0) {

            if ($existingAdvance) {

                $advance_id = (int)$existingAdvance['advance_id'];

                $updateAdvance = $conn->prepare("
                    UPDATE sale_payment_advance
                    SET amount = ?,
                        cus_id = ?,
                        emp_id = ?,
                        dated = NOW()
                    WHERE advance_id = ?
                ");

                $updateAdvance->bind_param(
                    "diii",
                    $advance_amount,
                    $customer_id,
                    $emp_id,
                    $advance_id
                );

                $updateAdvance->execute();
                $updateAdvance->close();

            } else {

                $insertAdvance = $conn->prepare("
                    INSERT INTO sale_payment_advance (
                        payment_id,
                        amount,
                        oid,
                        qid,
                        cus_id,
                        advance_ref_id,
                        emp_id,
                        dated
                    ) VALUES (?, ?, NULL, ?, ?, NULL, ?, NOW())
                ");

                $insertAdvance->bind_param(
                    "idiii",
                    $payment_id,
                    $advance_amount,
                    $qid,
                    $customer_id,
                    $emp_id
                );

                $insertAdvance->execute();
                $insertAdvance->close();
            }

        } elseif ($existingAdvance) {

            $advance_id = (int)$existingAdvance['advance_id'];

            $deleteAdvance = $conn->prepare("
                DELETE FROM sale_payment_advance
                WHERE advance_id = ?
            ");

            $deleteAdvance->bind_param("i", $advance_id);
            $deleteAdvance->execute();
            $deleteAdvance->close();
        }
    }

    // ==========================================
    // 6. CHECK TOTAL APPROVED DIRECT PAYMENTS
    // ==========================================

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(amount), 0) AS total_paid
        FROM jaysan_payment
        WHERE qid = ?
          AND sts = 'approved'
    ");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $paymentResult = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $total_paid = (float)$paymentResult['total_paid'];

    // ==========================================
    // 7. CHECK APPROVED ADVANCE USED
    // ==========================================

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(spa.amount), 0) AS total_advance_used

        FROM sale_payment_advance spa

        INNER JOIN sale_payment_advance source
            ON spa.advance_ref_id = source.advance_id

        INNER JOIN jaysan_payment jp
            ON source.payment_id = jp.payment_id

        WHERE spa.qid = ?
          AND spa.advance_ref_id IS NOT NULL
          AND jp.sts = 'approved'
    ");

    $stmt->bind_param("i", $qid);
    $stmt->execute();

    $approvedAdvanceResult = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $approved_advance_used = (float)$approvedAdvanceResult['total_advance_used'];

    // ==========================================
    // 8. CHECK FULL PAYMENT RECEIVED
    // ==========================================

    $total_approved_received = $total_paid + $approved_advance_used;

    $balance = max(
        0,
        $total_amount - $total_approved_received
    );

    $full_payment_received = (
        $total_approved_received >= 1
        // $total_approved_received >= $total_amount
    );

    // ==========================================
    // 9. MOVE QUOTATION TO DISPATCH
    // ==========================================

    $dispatch_updated = false;

    if (
        $full_payment_received &&
        !in_array($quotation['workflow_status'], ['delivered'], true)
    ) {

        $updateQuotation = $conn->prepare("
            UPDATE quotation
            SET payment_status = 'approved'
            WHERE quotation_id = ?
        ");

        $updateQuotation->bind_param("i", $qid);
        $updateQuotation->execute();

        $dispatch_updated = ($updateQuotation->affected_rows >= 0);

        $updateQuotation->close();
    }

    // ==========================================
    // 10. RETURN RESPONSE
    // ==========================================

    return [
        "quotation_total" => $total_amount,
        "total_paid" => $total_paid,
        "advance_used" => $approved_advance_used,
        "total_approved_received" => $total_approved_received,
        "balance" => $balance,
        "full_payment_received" => $full_payment_received,
        "dispatch_updated" => $dispatch_updated,
        "remaining_amount" => $remaining_debit
    ];
}

?>
