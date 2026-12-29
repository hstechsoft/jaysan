
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$lockName = null;
$lockAcquired = false;

try {

    // =========================================
    // RECEIVE DATA
    // =========================================

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $store_emp_id = (int)($_POST['emp_id'] ?? 0);
    $store_remark = trim($_POST['remark'] ?? '');

    if ($quotation_id <= 0 || $store_emp_id <= 0) {
        throw new Exception("Quotation ID or Employee ID is missing.");
    }

    $conn->begin_transaction();

    // =========================================
    // CHECK ORIGINAL QUOTATION
    // =========================================

    $check = $conn->prepare("
        SELECT *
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

    if ($quotation['workflow_status'] !== 'pending_store') {
        throw new Exception("This quotation is not pending Store approval.");
    }

    if ($quotation['current_approval_level'] !== 'store') {
        throw new Exception("This quotation is not assigned to the Store.");
    }

    $revision_no = (int)$quotation['revision_no'];

    // =========================================
    // FETCH PRODUCTS WITH PENDING QUANTITY
    // =========================================

    $productStmt = $conn->prepare("
        SELECT *
        FROM quotation_product
        WHERE quotation_id = ?
        AND COALESCE(pending_qty, 0) > 0
        ORDER BY id ASC
        FOR UPDATE
    ");

    $productStmt->bind_param("i", $quotation_id);
    $productStmt->execute();

    $pendingProducts = $productStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $productStmt->close();

    // =========================================
    // GENERATE CHILD QUOTATION NUMBER
    // =========================================

    $child_quotation_id = null;
    $child_quotation_no = null;

    if (count($pendingProducts) > 0) {

        // Financial year
        $current_month = (int)date('m');
        $current_year = (int)date('Y');

        if ($current_month >= 4) {
            $start_year = $current_year;
            $end_year = $current_year + 1;
        } else {
            $start_year = $current_year - 1;
            $end_year = $current_year;
        }

        $financial_year = $start_year . "_" . substr($end_year, -2);

        $prefix = "JS_" . $financial_year . "_";

        // Prevent simultaneous requests generating the same number
        $lockName = "quotation_number_" . $financial_year;

        $lockStmt = $conn->prepare("
            SELECT GET_LOCK(?, 10) AS lock_status
        ");

        $lockStmt->bind_param("s", $lockName);
        $lockStmt->execute();

        $lockResult = $lockStmt->get_result()->fetch_assoc();
        $lockStmt->close();

        if ((int)$lockResult['lock_status'] !== 1) {
            throw new Exception("Unable to generate quotation number. Please try again.");
        }

        $lockAcquired = true;

        // Fetch existing quotation numbers
        $numberStmt = $conn->prepare("
            SELECT quotation_no
            FROM quotation
            WHERE BINARY LEFT(quotation_no, CHAR_LENGTH(?)) = BINARY ?
        ");

        $numberStmt->bind_param("ss", $prefix, $prefix);
        $numberStmt->execute();

        $numberResult = $numberStmt->get_result();

        $used_numbers = [];

        while ($row = $numberResult->fetch_assoc()) {

            if (
                preg_match(
                    '/^JS_' . preg_quote($financial_year, '/') . '_(\d+)$/',
                    $row['quotation_no'],
                    $matches
                )
            ) {
                $used_numbers[] = (int)$matches[1];
            }
        }

        $numberStmt->close();

        // Find first missing number
        $next_number = 1;

        while (in_array($next_number, $used_numbers, true)) {
            $next_number++;
        }

        $child_quotation_no = $prefix . str_pad(
            $next_number,
            4,
            '0',
            STR_PAD_LEFT
        );

        // =====================================
        // CREATE CHILD QUOTATION HEADER
        // =====================================

        $child_remark = "Automatically generated from pending Store quantities of quotation "
            . $quotation['quotation_no'];

        $headerStmt = $conn->prepare("
            INSERT INTO quotation (
                parent_quotation_id,
                source_type,
                parent_store_emp_id,
                quotation_no,
                tally_quotation_no,
                cus_name,
                cus_phone,
                dated,
                cus_addr,
                cus_id,
                emp_id,
                valid_until,
                ship_to_name,
                ship_to_phone,
                ship_to_addr,
                ship_to_cus_id,
                status,
                section_status,
                cus_gst,
                state,
                remark,
                revision_no,
                workflow_status,
                current_approval_level
            ) VALUES (
                ?, 'pending_auto', ?,
                ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, 'created','store',
                ?, ?, ?, 0,
                'pending_store',
                'store'
            )
        ");

        $parent_tally_no = $quotation['tally_quotation_no'] ?? null;

        $headerStmt->bind_param(
            "iissssssiissssisss",
            $quotation_id,
            $store_emp_id,
            $child_quotation_no,
            $parent_tally_no,
            $quotation['cus_name'],
            $quotation['cus_phone'],
            $quotation['dated'],
            $quotation['cus_addr'],
            $quotation['cus_id'],
            $store_emp_id,
            $quotation['valid_until'],
            $quotation['ship_to_name'],
            $quotation['ship_to_phone'],
            $quotation['ship_to_addr'],
            $quotation['ship_to_cus_id'],
            $quotation['cus_gst'],
            $quotation['state'],
            $child_remark
        );

        $headerStmt->execute();

        $child_quotation_id = $conn->insert_id;

        $headerStmt->close();

        // =====================================
        // INSERT PENDING PRODUCTS INTO CHILD
        // =====================================

        $total_amount_calculated = [];
        $insertProduct = $conn->prepare("
            INSERT INTO quotation_product (
                quotation_id,
                part_id,
                qty,
                uom,
                gst,
                price,
                discount,
                hsn,
                source_quotation_product_id,
                store_item_remark
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($pendingProducts as $product) {

            // Use the latest approved/effective product details
            $part_id = $product['store_part_id']
                ?? $product['pro_head_part_id']
                ?? $product['part_id'];

            $qty = (int)$product['pending_qty'];

            $uom = $product['store_uom']
                ?? $product['pro_head_uom']
                ?? $product['uom'];

            $gst = $product['store_gst']
                ?? $product['pro_head_gst']
                ?? $product['gst'];

            $price = $product['store_price']
                ?? $product['pro_head_price']
                ?? $product['price'];

            $discount = $product['store_discount']
                ?? $product['pro_head_discount']
                ?? $product['discount'];

            $hsn = $product['store_hsn']
                ?? $product['pro_head_hsn']
                ?? $product['hsn'];

            $source_product_id = (int)$product['id'];

            $item_remark = $product['store_item_remark'] ?? '';

            $insertProduct->bind_param(
                "iiisidisis",
                $child_quotation_id,
                $part_id,
                $qty,
                $uom,
                $gst,
                $price,
                $discount,
                $hsn,
                $source_product_id,
                $item_remark
            );

            $insertProduct->execute();
        }

        $insertProduct->close();


        $total_amount = 0;
        $total_gst = 0;

        $gst_groups = [];

        // Group child quotation products by GST
        $gstStmt = $conn->prepare("
            SELECT
                gst,
                qty,
                price,
                discount
            FROM quotation_product
            WHERE quotation_id = ?
        ");

        $gstStmt->bind_param("i", $child_quotation_id);
        $gstStmt->execute();

        $gstResult = $gstStmt->get_result();

        while ($product = $gstResult->fetch_assoc()) {

            $gst_rate = (float)($product['gst'] ?? 0);
            $qty = (float)($product['qty'] ?? 0);
            $price = (float)($product['price'] ?? 0);
            $discount = (float)($product['discount'] ?? 0);

            $gst_key = (string)$gst_rate;
            // Gross amount
            $gross = $qty * $price;

            // Taxable amount after discount
            $taxable_amount = $gross - ($gross * $discount / 100);

            if (!isset($gst_groups[$gst_key])) {
                $gst_groups[$gst_key] = [
                    'taxable_amount' => 0,
                    'gst_amount' => 0
                ];
            }

            $gst_groups[$gst_key]['taxable_amount'] += $taxable_amount;

            $gst_groups[$gst_key]['gst_amount'] +=
                $taxable_amount * $gst_rate / 100;
        }

        $gstStmt->close();

        // Calculate GST group totals
        foreach ($gst_groups as $rate => $group) {

            $taxable_amount = $group['taxable_amount'];

            $gst_amount = round($group['gst_amount'], 2);

            $total_gst += $gst_amount;

            $total_amount += $taxable_amount + $gst_amount;
        }

        // Final rounding
        $total_amount = round($total_amount, 2);
        $total_gst = round($total_gst, 2);

        // Update child quotation total_amount
        $updateTotal = $conn->prepare("
            UPDATE quotation
            SET total_amount = ?
            WHERE quotation_id = ?
        ");

        $updateTotal->bind_param(
            "di",
            $total_amount,
            $child_quotation_id
        );

        $updateTotal->execute();
        $updateTotal->close();


        // =====================================
        // CHILD QUOTATION APPROVAL HISTORY
        // =====================================

        $child_action = 'auto generated from pending Store quantity';
        $child_from_status = 'draft';
        $child_to_status = 'pending_store';
        $child_approval_level = 'store';

        $child_history_remark = "Child quotation automatically generated from "
            . $quotation['quotation_no']
            . " for pending Store quantities.";

        $childHistory = $conn->prepare("
            INSERT INTO quotation_approval_history (
                quotation_id,
                revision_no,
                action,
                from_status,
                to_status,
                approval_level,
                action_by,
                remarks
            ) VALUES (?, 0, ?, ?, ?, ?, ?, ?)
        ");

        $childHistory->bind_param(
            "issssis",
            $child_quotation_id,
            $child_action,
            $child_from_status,
            $child_to_status,
            $child_approval_level,
            $store_emp_id,
            $child_history_remark
        );

        $childHistory->execute();
        $childHistory->close();
    }

    // =========================================
    // APPROVE ORIGINAL QUOTATION
    // =========================================

    $from_status = 'pending_store';
    $to_status = 'store_confirmed';

    $update = $conn->prepare("
        UPDATE quotation SET
            store_emp_id = ?,
            store_remark = ?,
            workflow_status = 'store_confirmed',
            current_approval_level = 'store',
            updated_at = NOW()
        WHERE quotation_id = ?
        AND workflow_status = 'pending_store'
        AND current_approval_level = 'store'
    ");

    $update->bind_param(
        "isi",
        $store_emp_id,
        $store_remark,
        $quotation_id
    );

    $update->execute();

    if ($update->affected_rows !== 1) {
        throw new Exception("Unable to approve original quotation.");
    }

    $update->close();

    // =========================================
    // ORIGINAL QUOTATION APPROVAL HISTORY
    // =========================================

    $action = 'store confirmed';
    $approval_level = 'store';
    $history_remark = $store_remark;

    if ($history_remark === '') {
        $history_remark = 'Quotation approved by Store and forwarded to Accounts.';
    }

    if ($child_quotation_id) {
        $history_remark .= " Child quotation generated: " . $child_quotation_no;
    }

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
        $store_emp_id,
        $history_remark
    );

    $history->execute();
    $history->close();

    // =========================================
    // COMMIT
    // =========================================

    $conn->commit();

    // Release quotation number lock
    if ($lockAcquired) {

        $release = $conn->prepare("SELECT RELEASE_LOCK(?)");
        $release->bind_param("s", $lockName);
        $release->execute();
        $release->close();

        $lockAcquired = false;
    }

    echo json_encode([
        "status" => "success",
        "message" => $child_quotation_id
            ? "Store approval completed. Original quotation forwarded to Accounts and child quotation sent to Production Head."
            : "Store approval completed. Quotation forwarded to Accounts. No pending quantities found.",

        "quotation_id" => $quotation_id,
        "workflow_status" => "store_confirmed",
        "current_approval_level" => "store",

        "child_quotation_created" => $child_quotation_id ? true : false,
        "child_quotation_id" => $child_quotation_id,
        "child_quotation_no" => $child_quotation_no,
        "child_workflow_status" => $child_quotation_id
            ? "pending_production"
            : null,
        "child_current_approval_level" => $child_quotation_id
            ? "production_head"
            : null,
        "pending_product_count" => count($pendingProducts)
    ]);
} catch (Throwable $e) {

    if (isset($conn)) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
        }
    }

    if ($lockAcquired && $lockName !== null) {

        try {
            $release = $conn->prepare("SELECT RELEASE_LOCK(?)");
            $release->bind_param("s", $lockName);
            $release->execute();
            $release->close();
        } catch (Throwable $releaseError) {
        }
    }

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
