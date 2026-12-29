
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    if ($quotation_id <= 0) {
        throw new Exception('Invalid quotation ID.');
    }

    if ($emp_id <= 0) {
        throw new Exception('Invalid employee ID.');
    }

    $conn->begin_transaction();

    // =========================================
    // 1. GET CURRENT QUOTATION
    // =========================================

    $getQuotation = $conn->prepare("
        SELECT *
        FROM quotation
        WHERE quotation_id = ?
        FOR UPDATE
    ");

    $getQuotation->bind_param('i', $quotation_id);
    $getQuotation->execute();

    $quotationResult = $getQuotation->get_result();
    $quotation = $quotationResult->fetch_assoc();

    $getQuotation->close();

    if (!$quotation) {
        throw new Exception('Quotation not found.');
    }

    $fromStatus = $quotation['workflow_status'];
    $newRevisionNo = (int)$quotation['revision_no'] + 1;

    // Do not create a new revision if already draft
    if ($fromStatus === 'pending_store') {
        throw new Exception('Quotation is already in pending store status.');
    }

    // =========================================
    // 2. GET ALL QUOTATION PRODUCTS
    // =========================================

    $getProducts = $conn->prepare("
        SELECT *
        FROM quotation_product
        WHERE quotation_id = ?
        ORDER BY id ASC
    ");

    $getProducts->bind_param('i', $quotation_id);
    $getProducts->execute();

    $productResult = $getProducts->get_result();

    $products = [];

    while ($product = $productResult->fetch_assoc()) {
        $products[] = $product;
    }

    $getProducts->close();

    // =========================================
    // 3. CREATE QUOTATION SNAPSHOT
    // =========================================

    $snapshot = json_encode([
        'quotation' => $quotation,
        'products' => $products
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

    $revisionType = 'employee_update';

    $revisionRemark = 'Quotation reopened for editing by employee. Previous workflow status: ' . $fromStatus;

    $insertRevision = $conn->prepare("
        INSERT INTO quotation_revision (
            quotation_id,
            revision_no,
            revised_by_emp_id,
            revision_type,
            quotation_snapshot,
            remark
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $insertRevision->bind_param(
        'iiisss',
        $quotation_id,
        $newRevisionNo,
        $emp_id,
        $revisionType,
        $snapshot,
        $revisionRemark
    );

    $insertRevision->execute();
    $insertRevision->close();

    // =========================================
    // 4. UPDATE QUOTATION WORKFLOW
    // =========================================

    $toStatus = 'pending_store';
    $currentApprovalLevel = 'store';

    $update = $conn->prepare("
        UPDATE quotation
        SET
            workflow_status = ?,
            current_approval_level = ?,
            section_status = 'store',
            revision_no = ?,
            updated_at = NOW()
        WHERE quotation_id = ?
    ");

    $update->bind_param(
        'ssii',
        $toStatus,
        $currentApprovalLevel,
        $newRevisionNo,
        $quotation_id
    );

    $update->execute();
    $update->close();

    // =========================================
    // 5. INSERT APPROVAL HISTORY
    // =========================================

    $action = 'Employee Reopened and Move to Store';
    $approvalLevel = 'store';

    $historyRemark = 'Employee moved the quotation to store. Previous status: '
        . $fromStatus . '. Revision: ' . $newRevisionNo;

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
        'iiisssss',
        $quotation_id,
        $newRevisionNo,
        $emp_id,
        $approvalLevel,
        $action,
        $fromStatus,
        $toStatus,
        $historyRemark
    );

    $history->execute();
    $history->close();

    // =========================================
    // 6. COMMIT
    // =========================================

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Quotation successfully moved to store.',
        'quotation_id' => $quotation_id,
        'revision_no' => $newRevisionNo,
        'workflow_status' => 'pending_store'
    ]);
} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Ignore rollback errors
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}

$conn->close();

?>
