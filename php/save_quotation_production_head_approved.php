
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // ========= RECEIVE DATA ===============

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $pro_head_emp_id = (int)($_POST['emp_id'] ?? 0);
    $pro_head_remark = trim($_POST['remark'] ?? '');

    if ($quotation_id <= 0 || $pro_head_emp_id <= 0) {
        throw new Exception("Quotation ID or Employee ID is missing.");
    }

    // ======== START TRANSACTION =============

    $conn->begin_transaction();

    // =========== CHECK QUOTATION =========

    $check = $conn->prepare("
        SELECT
            quotation_id,
            workflow_status,
            current_approval_level,
            revision_no
        FROM quotation
        WHERE quotation_id = ?
        FOR UPDATE
    ");

    $check->bind_param("i", $quotation_id);
    $check->execute();

    $result = $check->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Quotation not found.");
    }

    $quotation = $result->fetch_assoc();

    $check->close();

    // ============= VALIDATE WORKFLOW STATUS =============

    if ($quotation['workflow_status'] !== 'pending_production' && $quotation['workflow_status'] !== 'pending_production_head_review') {
        throw new Exception(
            "This quotation is not pending Production Head approval."
        );
    }

    if ($quotation['current_approval_level'] !== 'production') {
        throw new Exception(
            "This quotation is not assigned to the Production Head."
        );
    }

    $revision_no = (int)$quotation['revision_no'];

    // ========== START UPDATE QUOTATION =========

    $from_status = $quotation['workflow_status'] == 'pending_production' ? 'pending_production' : 'pending_production_head_review';
    $to_status = $quotation['workflow_status'] == 'pending_production_head_review' ? 'pending_store' : 'accounts_pending';
    $cal = $quotation['workflow_status'] == 'pending_production_head_review' ? 'store' : 'accounts';
    $update = $conn->prepare("
        UPDATE quotation SET

            pro_head_emp_id = ?,
            pro_head_remark = ?,

            workflow_status = ?,
            current_approval_level = ?,

            updated_at = NOW()

        WHERE quotation_id = ?
        AND (workflow_status = 'pending_production' OR workflow_status = 'pending_production_head_review')
    ");

    $update->bind_param(
        "isssi",
        $pro_head_emp_id,
        $pro_head_remark,
        $to_status,
        $cal,
        $quotation_id
    );

    $update->execute();

    if ($update->affected_rows !== 1) {
        throw new Exception("Unable to approve quotation.");
    }

    $update->close();

    // ========== START INSERT APPROVAL HISTORY =========

    $action = 'approved';
    $approval_level = 'production';

    $history_remark = $pro_head_remark;

    if ($history_remark === '') {
        $history_remark = 'Quotation approved by Production Head.';
    }

    $action_by = $pro_head_emp_id;

    $history = $conn->prepare("
        INSERT INTO quotation_approval_history (

            quotation_id,
            revision_no,
            action,
            from_status,
            to_status,
            approval_level,
            action_by,
            remarks

        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $history->bind_param(
        "iissssis",
        $quotation_id,
        $revision_no,
        $action,
        $from_status,
        $to_status,
        $approval_level,
        $action_by,
        $history_remark
    );

    $history->execute();
    $history->close();

    // ========== START COMMIT =========

    $conn->commit();

    echo json_encode([

        "status" => "success",

        "message" =>  $quotation['workflow_status'] == 'pending_production' ? "Quotation approved successfully and forwarded to Accounts for price approval." : "Quotation split approval status has rejected by Production Head.",

        "quotation_id" => $quotation_id,

        "workflow_status" => "accounts_pending",

        "current_approval_level" => "accounts"

    ]);
} catch (Throwable $e) {

    if (isset($conn)) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            // Ignore rollback errors.
        }
    }

    http_response_code(500);

    echo json_encode([

        "status" => "error",

        "message" => $e->getMessage()

    ]);
}

?>
