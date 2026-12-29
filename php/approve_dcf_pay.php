<?php
//  include 'db_head.php';

//  $dcf_pay_verify = test_input($_POST['dcf_pay_verify']);
// $dcf_id = test_input($_POST['dcf_id']);
// $dcf_report = ($_POST['dcf_report']);




// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }


//  $sql =  "UPDATE  dcf SET  sts = 'invoice', pay_verify_by =  $dcf_pay_verify,dcf_report = '$dcf_report'  WHERE dcf_id =  $dcf_id";

//   if ($conn->query($sql) === TRUE) {
//    echo "ok";
//   } else {
//     echo "Error: " . $sql . "<br>" . $conn->error;
//   }
// $conn->close();


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include 'db_head.php';

header('Content-Type: text/plain');

try {

    $dcf_pay_verify = (int)($_POST['dcf_pay_verify'] ?? 0);
    $dcf_id = (int)($_POST['dcf_id'] ?? 0);
    $dcf_report = $_POST['dcf_report'] ?? '';

    if ($dcf_pay_verify <= 0 || $dcf_id <= 0) {
        throw new Exception("Invalid DCF or employee ID.");
    }

    $conn->begin_transaction();

    // 1. Update DCF payment approval
    $updateDCF = $conn->prepare("
        UPDATE dcf
        SET
            sts = 'invoice',
            pay_verify_by = ?,
            dcf_report = ?
        WHERE dcf_id = ?
    ");

    $updateDCF->bind_param(
        "isi",
        $dcf_pay_verify,
        $dcf_report,
        $dcf_id
    );

    $updateDCF->execute();

    if ($updateDCF->affected_rows === 0) {

        // Check whether the DCF exists
        $checkDCF = $conn->prepare("
            SELECT dcf_id
            FROM dcf
            WHERE dcf_id = ?
        ");

        $checkDCF->bind_param("i", $dcf_id);
        $checkDCF->execute();

        if (!$checkDCF->get_result()->fetch_assoc()) {
            throw new Exception("DCF not found.");
        }

        $checkDCF->close();
    }

    $updateDCF->close();


    // 2. Get quotations linked to this DCF
    $getQuotations = $conn->prepare("
        SELECT
            quotation_id,
            revision_no,
            workflow_status
        FROM quotation
        WHERE dcf_id = ?
    ");

    $getQuotations->bind_param("i", $dcf_id);
    $getQuotations->execute();

    $quotations = $getQuotations->get_result();


    // Prepare quotation update
    $updateQuotation = $conn->prepare("
        UPDATE quotation
        SET
            section_status = 'dispatch',
            current_approval_level = 'dispatch',
            workflow_status = 'ready_to_parcel'
        WHERE quotation_id = ?
    ");


    // Prepare approval history insertion
    $insertHistory = $conn->prepare("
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

    $approval_level = 'dispatch';
    $action = 'dcf_payment_approved';
    $to_status = 'ready_to_parcel';
    $remarks = "DCF payment approved. DCF ID: " . $dcf_id;


    // 3. Update each quotation and insert history
    while ($quotation = $quotations->fetch_assoc()) {

        $quotation_id = (int)$quotation['quotation_id'];
        $revision_no = (int)$quotation['revision_no'];
        $from_status = $quotation['workflow_status'];


        // Update quotation status
        $updateQuotation->bind_param("i", $quotation_id);
        $updateQuotation->execute();


        // Insert quotation approval history
        $insertHistory->bind_param(
            "iiisssss",
            $quotation_id,
            $revision_no,
            $dcf_pay_verify,
            $approval_level,
            $action,
            $from_status,
            $to_status,
            $remarks
        );

        $insertHistory->execute();
    }


    $getQuotations->close();
    $updateQuotation->close();
    $insertHistory->close();


    // 4. Commit transaction
    $conn->commit();

    echo "ok";
} catch (Throwable $e) {

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Ignore rollback errors
    }

    http_response_code(500);

    echo "Error: " . $e->getMessage();
}

$conn->close();
?>
