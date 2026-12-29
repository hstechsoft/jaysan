
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // ==========  EMPLOYEE DETAILS =============

    $emp_id = (int)($_POST['emp_id'] ?? 0);

    if ($emp_id <= 0) {
        throw new Exception("Employee session not found. Please login again.");
    }

    // ======== QUOTATION DETAILS ==============

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);

    $quotation_no = trim($_POST['quotation_no'] ?? '');
    $tally_quotation_no = trim($_POST['tally_quotation_no'] ?? '');

    $cus_name = trim($_POST['cus_name'] ?? '');
    $cus_phone = trim($_POST['cus_phone'] ?? '');
    $cus_addr = trim($_POST['cus_addr'] ?? '');
    $cus_gst = trim($_POST['cus_gst'] ?? '');
    $cus_pincode = trim($_POST['cus_pincode'] ?? '');

    $cus_id = (int)($_POST['cus_id'] ?? 0);

    $dated = $_POST['dated'] ?? '';
    $valid_until = $_POST['valid_until'] ?? '';

    $ship_to_name = trim($_POST['ship_to_name'] ?? '');
    $ship_to_phone = trim($_POST['ship_to_phone'] ?? '');
    $ship_to_addr = trim($_POST['ship_to_addr'] ?? '');
    $ship_to_cus_id = (int)($_POST['ship_to_cus_id'] ?? 0);
    $ship_to_gst = trim($_POST['ship_to_gst'] ?? '');
    $ship_to_pincode = trim($_POST['ship_to_pincode'] ?? '');

    $total_amount = (float)($_POST['total_amount'] ?? 0);

    $state = trim($_POST['state'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $country_name = trim($_POST['country_name'] ?? '');
    $ship_to_state = trim($_POST['ship_to_state'] ?? '');
    $ship_to_state_name = trim($_POST['ship_to_state_name'] ?? '');

    $remark = trim($_POST['remark'] ?? '');

    $items = json_decode($_POST['items'] ?? '', true);

    // ===  VALIDATION =========

    if (
        $quotation_no == '' ||
        $cus_name == '' ||
        $cus_id <= 0 ||
        $dated == '' ||
        $valid_until == '' ||
        $ship_to_cus_id <= 0 ||
        $state == '' ||
        $cus_addr == '' ||
        !is_array($items) ||
        count($items) == 0
    ) {
        throw new Exception(
            "Please fill all required quotation details and add at least one part."
        );
    }

    if ($country == '' || $country_name == '' || $ship_to_state == '' || $ship_to_state_name == '') {
        throw new Exception("Please fill all required country and state details.");
    }

    if ($total_amount <= 0) {
        throw new Exception("Total amount must be greater than zero.");
    }

    // Validate all products before starting transaction

    foreach ($items as $item) {

        $part_id = (int)($item['part_id'] ?? 0);
        $from_godown = trim($item['from_godown'] ?? '');
        $qty = (float)($item['qty'] ?? 0);
        $price = (float)($item['price'] ?? 0);
        $discount = (float)($item['discount'] ?? 0);
        $gst = (float)($item['gst'] ?? 0);
        $pending_qty = (int)($item['pending_qty'] ?? 0);

        if ($part_id <= 0 || ($qty <= 0) && ($pending_qty < 0) || $from_godown == '') {
            throw new Exception("Invalid part ID, quantity, or from godown found.");
        }

        if (
            $price < 0 ||
            $discount < 0 ||
            $discount > 100 ||
            $gst < 0
        ) {
            throw new Exception("Invalid price, discount or GST found.");
        }
    }

    // =============== START TRANSACTION =======================

    $conn->begin_transaction();

    $quotation_exists = false;
    $existing_workflow_status = '';
    $existing_emp_id = 0;
    $existing_quotation_id = 0;
    $revision_no = 1;

    // =============== CHECK EXISTING QUOTATION =======================

    if ($quotation_id > 0) {

        $check = $conn->prepare("
            SELECT
                quotation_id,
                emp_id,
                workflow_status,
                revision_no
            FROM quotation
            WHERE quotation_id = ?
            FOR UPDATE
        ");

        $check->bind_param("i", $quotation_id);
    } else {

        $check = $conn->prepare("
            SELECT
                quotation_id,
                emp_id,
                workflow_status,
                revision_no
            FROM quotation
            WHERE quotation_no = ?
            FOR UPDATE
        ");

        $check->bind_param("s", $quotation_no);
    }

    $check->execute();

    $result = $check->get_result();

    if ($result->num_rows > 0) {

        $existing = $result->fetch_assoc();

        $quotation_exists = true;

        $existing_quotation_id = (int)$existing['quotation_id'];

        $existing_emp_id = (int)$existing['emp_id'];

        $existing_workflow_status =
            $existing['workflow_status'] ?? 'draft';

        $revision_no = (int)($existing['revision_no'] ?? 1);
    }

    $check->close();

    // =============== EXISTING QUOTATION VALIDATION =======================    

    if ($quotation_exists) {

        if ($existing_emp_id !== $emp_id) {
            throw new Exception(
                "You are not authorized to submit this quotation."
            );
        }

        if ($existing_workflow_status !== 'draft' && $existing_workflow_status !== 'pending_employee_production_review' && $existing_workflow_status !== 'pending_employee_store_review') {
            throw new Exception(
                "This quotation has already been submitted or is not in draft statuss."
            );
        }

        $quotation_id = $existing_quotation_id;

        // Check quotation number uniqueness if it was changed

        $duplicate = $conn->prepare("
            SELECT quotation_id
            FROM quotation
            WHERE quotation_no = ?
            AND quotation_id != ?
            LIMIT 1
        ");

        $duplicate->bind_param(
            "si",
            $quotation_no,
            $quotation_id
        );

        $duplicate->execute();

        if ($duplicate->get_result()->num_rows > 0) {
            throw new Exception("Quotation number already exists.");
        }

        $duplicate->close();

        // Decide which department should receive the resubmitted quotation.
        $next_workflow_status = 'pending_production';
        $next_approval_level = 'production';

        if ($existing_workflow_status === 'pending_employee_store_review') {
            $next_workflow_status = 'pending_store';
            $next_approval_level = 'store';
        }

        // =============== UPDATE EXISTING QUOTATION =======================

        $update = $conn->prepare("
            UPDATE quotation SET

                quotation_no = ?,
                tally_quotation_no = ?,
                cus_name = ?,
                cus_phone = ?,
                dated = ?,
                cus_addr = ?,
                cus_gst = ?,
                cus_pincode = ?,
                cus_id = ?,
                valid_until = ?,
                ship_to_cus_id = ?,
                ship_to_name = ?,
                ship_to_phone = ?,
                ship_to_addr = ?,
                ship_to_gst = ?,
                ship_to_pincode = ?,
                total_amount = ?,
                state = ?,
                remark = ?,
                country = ?,
                country_name = ?,
                ship_to_state = ?,
                ship_to_state_name = ?,
                status = 'created',
                workflow_status = ?,
                current_approval_level = ?,
                updated_at = NOW()
            WHERE quotation_id = ?
            AND emp_id = ?
            AND workflow_status IN (
                    'draft',
                    'pending_employee_production_review',
                    'pending_employee_store_review'
                )
        ");

        $update->bind_param(
            "ssssssssisisssssdssisisssii",
            $quotation_no,
            $tally_quotation_no,
            $cus_name,
            $cus_phone,
            $dated,
            $cus_addr,
            $cus_gst,
            $cus_pincode,
            $cus_id,
            $valid_until,
            $ship_to_cus_id,
            $ship_to_name,
            $ship_to_phone,
            $ship_to_addr,
            $ship_to_gst,
            $ship_to_pincode,
            $total_amount,
            $state,
            $remark,
            $country,
            $country_name,
            $ship_to_state,
            $ship_to_state_name,
            $next_workflow_status,
            $next_approval_level,
            $quotation_id,
            $emp_id
        );

        $update->execute();

        if ($update->affected_rows === 0) {

            // Zero affected rows can also mean unchanged values.
            // Verify that the quotation is still a draft owned by employee.

            $verify = $conn->prepare("
                SELECT quotation_id
                FROM quotation
                WHERE quotation_id = ?
                AND emp_id = ?
                AND workflow_status = ?
            ");

            $verify->bind_param("iis", $quotation_id, $emp_id, $next_workflow_status);
            $verify->execute();

            if ($verify->get_result()->num_rows === 0) {
                throw new Exception(
                    "Unable to update quotation. Please try again."
                );
            }

            $verify->close();
        }

        $update->close();

        // Do not delete quotation_product rows here.
        // Products are matched by quotation_id + part_id below, so existing
        // rows retain their IDs and only genuinely new parts are inserted.
    } else {

        // =============== CHECK DUPLICATE QUOTATION NUMBER =======================

        $duplicate = $conn->prepare("
            SELECT quotation_id
            FROM quotation
            WHERE quotation_no = ?
            LIMIT 1
        ");

        $duplicate->bind_param("s", $quotation_no);
        $duplicate->execute();

        if ($duplicate->get_result()->num_rows > 0) {
            throw new Exception("Quotation number already exists.");
        }

        $duplicate->close();

        // =============== INSERT NEW QUOTATION ======================= 

        $insert = $conn->prepare("

            INSERT INTO quotation (

                quotation_no,
                tally_quotation_no,
                cus_name,
                cus_phone,
                dated,
                cus_addr,
                cus_gst,
                cus_pincode,
                cus_id,
                emp_id,
                valid_until,
                ship_to_cus_id,
                ship_to_name,
                ship_to_phone,
                ship_to_addr,
                ship_to_gst,
                ship_to_pincode,
                total_amount,
                status,
                section_status,
                state,
                remark,
                country,
                country_name,
                ship_to_state,
                ship_to_state_name,
                pro_head_emp_id,
                pro_head_remark,
                store_emp_id,
                store_remark,
                revision_no,
                workflow_status,
                current_approval_level

            ) VALUES (

                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,

                'created',
                'pending',
                
                ?, ?, ?, ?, ?, ?,

                '0', '',
                '0', '',

                1,
                'pending_production',
                'production'

            )
        ");

        $insert->bind_param(
            "ssssssssiisisssssdssisis",
            $quotation_no,
            $tally_quotation_no,
            $cus_name,
            $cus_phone,
            $dated,
            $cus_addr,
            $cus_gst,
            $cus_pincode,
            $cus_id,
            $emp_id,
            $valid_until,
            $ship_to_cus_id,
            $ship_to_name,
            $ship_to_phone,
            $ship_to_addr,
            $ship_to_gst,
            $ship_to_pincode,
            $total_amount,
            $state,
            $remark,
            $country,
            $country_name,
            $ship_to_state,
            $ship_to_state_name
        );

        $insert->execute();

        $quotation_id = $conn->insert_id;

        $insert->close();

        $revision_no = 1;
    }

    // =============== SAVE QUOTATION PRODUCTS =======================

    // Match each submitted part using quotation_id + part_id.
    // If it exists, update that exact row; otherwise insert a new row.
    $find_item = $conn->prepare("
        SELECT id
        FROM quotation_product
        WHERE quotation_id = ? AND part_id = ?
        ORDER BY id ASC
        LIMIT 1
        FOR UPDATE
    ");

    $update_item = $conn->prepare("
        UPDATE quotation_product
        SET
            part_id = ?,
            from_godown = ?,
            qty = ?,
            uom = ?,
            gst = ?,
            price = ?,
            discount = ?,
            hsn = ?,
            available_qty = NULL,
            pending_qty = ?,
            expected_pending_date = NULL,
            store_part_id = NULL,
            store_price = NULL,
            store_discount = NULL,
            store_hsn = NULL,
            store_gst = NULL,
            store_qty = NULL,
            store_uom = NULL,
            store_item_remark = NULL,
            pro_head_part_id = null,
            pro_head_price = null,
            pro_head_discount = null,
            pro_head_hsn = null,
            pro_head_gst = null,
            pro_head_qty = null,
            pro_head_uom = null,

            production_action = 'unchanged'

        WHERE id = ?
        AND quotation_id = ?
    ");

    $insert_item = $conn->prepare("
        INSERT INTO quotation_product (
            quotation_id,
            from_godown,
            part_id,
            qty,
            uom,
            pending_qty,
            gst,
            price,
            discount,
            hsn
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($items as $item) {
        $part_id = (int)($item['part_id'] ?? 0);
        $from_godown = trim($item['from_godown'] ?? '');
        $qty = (float)($item['qty'] ?? 0);
        $uom = trim($item['uom'] ?? '');
        $gst = (float)($item['gst'] ?? 0);
        $price = (float)($item['price'] ?? 0);
        $discount = (float)($item['discount'] ?? 0);
        $pending_qty = (int)($item['pending_qty'] ?? 0);
        $hsn = trim($item['hsn'] ?? ''); 

        // Find this part only within the current quotation.
        $find_item->bind_param("ii", $quotation_id, $part_id);
        $find_item->execute();
        $existing_item = $find_item->get_result()->fetch_assoc();

        if ($existing_item) {
            $product_row_id = (int)$existing_item['id'];

            $update_item->bind_param(
                "iiisiddsiii",
                $part_id,
                $from_godown,
                $qty,
                $uom,
                $gst,
                $price,
                $discount,
                $hsn,
                $pending_qty,
                $product_row_id,
                $quotation_id,
            );
            $update_item->execute();
        } else {
            $insert_item->bind_param(
                "iiiisiidds",
                $quotation_id,
                $from_godown,
                $part_id,
                $qty,
                $uom,
                $pending_qty,
                $gst,
                $price,
                $discount,
                $hsn
            );
            $insert_item->execute();
        }
    }

    $find_item->close();
    $update_item->close();
    $insert_item->close();

    // =============== DELETE REMOVED PRODUCTS =======================

    // When the quotation is being sent to Production Head, remove any
    // existing quotation_product rows whose part_id is no longer submitted.
    // Do not run this for Store resubmissions.
    $submission_workflow_status = $quotation_exists
        ? $next_workflow_status
        : 'pending_production';

    if ($submission_workflow_status === 'pending_production') {

        $submitted_part_ids = [];

        foreach ($items as $item) {
            $submitted_part_ids[] = (int)($item['part_id'] ?? 0);
        }

        $submitted_part_ids = array_values(array_unique(
            array_filter($submitted_part_ids, function ($id) {
                return $id > 0;
            })
        ));

        if (count($submitted_part_ids) > 0) {

            $placeholders = implode(',', array_fill(0, count($submitted_part_ids), '?'));
            $types = 'i' . str_repeat('i', count($submitted_part_ids));

            $delete_params = array_merge([$quotation_id], $submitted_part_ids);

            // First delete change-history rows belonging to products that
            // are being removed. The FK fk_change_product prevents deleting
            // a quotation_product row while these child rows still exist.
            $delete_changes_sql = "
                DELETE FROM quotation_product_changes
                WHERE quotation_product_id IN (
                    SELECT id
                    FROM quotation_product
                    WHERE quotation_id = ?
                    AND part_id NOT IN ($placeholders)
                )
            ";

            $delete_changes = $conn->prepare($delete_changes_sql);
            $delete_changes->bind_param($types, ...$delete_params);
            $delete_changes->execute();
            $delete_changes->close();

            // Now delete the removed products from this quotation.
            $delete_sql = "
                DELETE FROM quotation_product
                WHERE quotation_id = ?
                AND part_id NOT IN ($placeholders)
            ";

            $delete_removed = $conn->prepare($delete_sql);
            $delete_removed->bind_param($types, ...$delete_params);
            $delete_removed->execute();
            $delete_removed->close();
        }
    }

    // =============== INSERT APPROVAL HISTORY =======================

    $from_status = $quotation_exists ? $existing_workflow_status : 'draft';
    $to_status = $quotation_exists ? $next_workflow_status : 'pending_production';
    $approval_level = $quotation_exists ? $next_approval_level : 'production';

    $action = ($from_status === 'draft')
        ? 'submitted_for_approval'
        : 'resubmitted_after_correction';

    $history_remark = ($to_status === 'pending_store')
        ? 'Quotation resubmitted by employee after Store correction review.'
        : (($from_status === 'draft')
            ? 'Quotation submitted by employee for Production Head approval.'
            : 'Quotation resubmitted by employee after correction review.');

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
        $emp_id,
        $history_remark
    );

    $history->execute();
    $history->close();

    // =============== COMMIT =======================

    $conn->commit();

    echo json_encode([

        "status" => "success",

        "message" => $quotation_exists
            ? "Existing quotation updated and submitted for approval successfully."
            : "New quotation created and submitted for approval successfully.",

        "quotation_id" => $quotation_id,

        "quotation_no" => $quotation_no,

        "workflow_status" => $to_status,

        "current_approval_level" => $approval_level,

        "revision_no" => $revision_no

    ]);
} catch (Throwable $e) {

    if (isset($conn) && $conn->errno >= 0) {

        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            // Transaction may not have started.
        }
    }

    http_response_code(500);

    echo json_encode([

        "status" => "error",

        "message" => $e->getMessage()

    ]);
}
?>
