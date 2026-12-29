<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $action_by = (int)($_POST['emp_id'] ?? 0); // Replace with your session employee ID if available.

    if ($quotation_id <= 0 || $action_by <= 0) {
        throw new Exception("Invalid quotation or employee ID.");
    }

    $conn->begin_transaction();

    // 1. Check quotation status
    $check = $conn->prepare("
        SELECT workflow_status, section_status, revision_no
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

    // 2. Allow parcel packing only after DCF payment approval
    if ($quotation['workflow_status'] !== 'ready_to_parcel') {
        throw new Exception("Quotation is not ready for parcel packing.");
    }

    $from_status = $quotation['workflow_status'];
    $revision_no = (int)$quotation['revision_no'];

    // 3. Update quotation status
    $update = $conn->prepare("
        UPDATE quotation
        SET
            section_status = 'dispatch',
            workflow_status = 'ready_to_dispatch',
            current_approval_level = 'dispatch'
        WHERE quotation_id = ?
          AND workflow_status = 'ready_to_parcel'
    ");

    $update->bind_param("i", $quotation_id);
    $update->execute();

    if ($update->affected_rows <= 0) {
        throw new Exception("Unable to update quotation dispatch status.");
    }

    $update->close();

    // 4. Insert quotation approval history
    $approval_level = 'dispatch';
    $action = 'parcel_packed';
    $to_status = 'ready_to_dispatch';
    $remarks = 'Parcel packed successfully. Ready for dispatch.';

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

    // 5. Commit transaction
    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Parcel packed successfully. Ready for dispatch."
    ]);

} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Ignore rollback errors
    }

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();

?>