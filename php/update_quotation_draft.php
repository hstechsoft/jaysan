
<?php

include "db_head.php";

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transactionStarted = false;

try {

    // =========================================
    // RECEIVE DATA
    // =========================================

    $emp_id = (int)($_POST["emp_id"] ?? 0);

    if ($emp_id <= 0) {
        throw new Exception("Employee session not found. Please login again.");
    }

    $quotation_id = (int)($_POST["quotation_id"] ?? 0);

    $quotation_no = trim($_POST["quotation_no"] ?? "");
    $tally_quotation_no = trim($_POST["tally_quotation_no"] ?? "");

    $cus_name = trim($_POST["cus_name"] ?? "");
    $cus_phone = trim($_POST["cus_phone"] ?? "");
    $cus_addr = trim($_POST["cus_addr"] ?? "");
    $cus_id = (int)($_POST["cus_id"] ?? 0);
    $cus_gst = trim($_POST["cus_gst"] ?? "");
    $cus_pincode = trim($_POST["cus_pincode"] ?? "");

    $dated = $_POST["dated"] ?? "";
    $valid_until = $_POST["valid_until"] ?? "";

    $ship_to_name = trim($_POST["ship_to_name"] ?? "");
    $ship_to_phone = trim($_POST["ship_to_phone"] ?? "");
    $ship_to_addr = trim($_POST["ship_to_addr"] ?? "");
    $ship_to_cus_id = (int)($_POST["ship_to_cus_id"] ?? 0);
    $ship_to_gst = trim($_POST["ship_to_gst"] ?? "");
    $ship_to_pincode = trim($_POST["ship_to_pincode"] ?? "");

    $total_amount = (float)($_POST["total_amount"] ?? 0);

    $state = trim($_POST["state"] ?? "");
    $country = trim($_POST["country"] ?? "");
    $country_name = trim($_POST["country_name"] ?? "");
    $ship_to_state = trim($_POST["ship_to_state"] ?? "");
    $ship_to_state_name = trim($_POST["ship_to_state_name"] ?? "");
    $remark = trim($_POST["remark"] ?? "");

    $items = json_decode($_POST["items"] ?? "", true);

    // =========================================
    // VALIDATE QUOTATION DETAILS
    // =========================================

    if (
        $quotation_id <= 0 ||
        $quotation_no == "" ||
        $cus_id <= 0 ||
        $cus_name == "" ||
        $cus_phone == "" ||
        $cus_addr == "" ||
        $dated == "" ||
        $valid_until == "" ||
        $ship_to_name == "" ||
        $ship_to_phone == "" ||
        $ship_to_cus_id <= 0 ||
        $ship_to_addr == ""
    ) {
        throw new Exception("Please fill all required quotation details.");
    }

    if ($country == "" || $country_name == "" || $ship_to_state == "" || $ship_to_state_name == "") {
        throw new Exception("Please fill all required shipping state and country details.");
    }

    if (!is_array($items) || count($items) == 0) {
        throw new Exception("Please add at least one quotation part.");
    }

    if ($total_amount <= 0) {
        throw new Exception("Total amount must be greater than zero.");
    }

    // =========================================
    // START TRANSACTION
    // =========================================

    $conn->begin_transaction();
    $transactionStarted = true;

    // =========================================
    // VALIDATE QUOTATION OWNERSHIP
    // =========================================

    $check_stmt = $conn->prepare("
        SELECT quotation_id
        FROM quotation
        WHERE quotation_id = ?
          AND emp_id = ?
          AND status = 'created'
        LIMIT 1
        FOR UPDATE
    ");

    $check_stmt->bind_param(
        "ii",
        $quotation_id,
        $emp_id
    );

    $check_stmt->execute();

    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows == 0) {
        $check_stmt->close();

        throw new Exception(
            "Quotation not found or it is no longer editable."
        );
    }

    $check_stmt->close();

    // =========================================
    // UPDATE QUOTATION HEADER
    // =========================================

    $stmt = $conn->prepare("
        UPDATE quotation SET
            quotation_no = ?,
            tally_quotation_no = ?,
            cus_name = ?,
            cus_phone = ?,
            cus_addr = ?,
            cus_gst = ?,
            cus_pincode = ?,
            cus_id = ?,
            dated = ?,
            valid_until = ?,
            ship_to_name = ?,
            ship_to_phone = ?,
            ship_to_cus_id = ?,
            ship_to_addr = ?,
            ship_to_gst = ?,
            ship_to_pincode = ?,
            total_amount = ?,
            state = ?,
            remark = ?,
            country = ?,
            country_name = ?,
            ship_to_state = ?,
            ship_to_state_name = ?
        WHERE quotation_id = ?
          AND emp_id = ?
          AND status = 'created'
    ");

    $stmt->bind_param(
        "sssssssissssisssdssisisii",
        $quotation_no,
        $tally_quotation_no,
        $cus_name,
        $cus_phone,
        $cus_addr,
        $cus_gst,
        $cus_pincode,
        $cus_id,
        $dated,
        $valid_until,
        $ship_to_name,
        $ship_to_phone,
        $ship_to_cus_id,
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
        $quotation_id,
        $emp_id
    );

    $stmt->execute();
    $stmt->close();

    // =========================================
    // FETCH EXISTING QUOTATION PRODUCTS
    // =========================================

    // Do not delete existing products.
    // Their IDs may be referenced in quotation_product_changes.

    $existing_stmt = $conn->prepare("
        SELECT
            id,
            part_id
        FROM quotation_product
        WHERE quotation_id = ?
        ORDER BY id ASC
        FOR UPDATE
    ");

    $existing_stmt->bind_param(
        "i",
        $quotation_id
    );

    $existing_stmt->execute();

    $existing_result = $existing_stmt->get_result();

    $existing_products = [];

    while ($row = $existing_result->fetch_assoc()) {

        $part_id = (int)$row["part_id"];

        if (!isset($existing_products[$part_id])) {
            $existing_products[$part_id] = [];
        }

        $existing_products[$part_id][] = (int)$row["id"];
    }

    $existing_stmt->close();

    // =========================================
    // PREPARE PRODUCT UPDATE QUERY
    // =========================================

    $update_stmt = $conn->prepare("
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
            pending_qty = ?,
            final_qty = NULL,
            item_status = 'pending',
            production_action = 'unchanged'
        WHERE id = ?
          AND quotation_id = ?
    ");

    // =========================================
    // PREPARE NEW PRODUCT INSERT QUERY
    // =========================================

    $item_stmt = $conn->prepare("
        INSERT INTO quotation_product (
            quotation_id,
            part_id,
            from_godown,
            qty,
            uom,
            gst,
            price,
            discount,
            hsn,
            pending_qty,
            production_action
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unchanged')
    ");

    // =========================================
    // INSERT / UPDATE PRODUCTS
    // =========================================

    $used_product_ids = [];

    foreach ($items as $item) {

        $part_id = (int)($item["part_id"] ?? 0);
        $from_godown = trim($item["from_godown"] ?? "");
        $qty = (int)($item["qty"] ?? 0);

        $uom = trim($item["uom"] ?? "");
        $gst = (int)($item["gst"] ?? 0);

        $price = (float)($item["price"] ?? 0);
        $discount = (float)($item["discount"] ?? 0);

        $hsn = trim($item["hsn"] ?? "");

        $pending_qty = $qty;

        if ($part_id <= 0 || $qty <= 0 || $from_godown == "") {
            throw new Exception("Invalid part ID, quantity, or from godown.");
        }

        // -------------------------------------
        // CHECK EXISTING PRODUCT
        // -------------------------------------

        $product_row_id = null;

        if (
            isset($existing_products[$part_id]) &&
            count($existing_products[$part_id]) > 0
        ) {

            // Reuse existing product row.
            $product_row_id = array_shift(
                $existing_products[$part_id]
            );
        }

        // -------------------------------------
        // UPDATE EXISTING PRODUCT
        // -------------------------------------

        if ($product_row_id !== null) {

            $update_stmt->bind_param(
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
                $quotation_id
            );

            $update_stmt->execute();

            $used_product_ids[] = $product_row_id;

        } else {

            // ---------------------------------
            // INSERT NEW PRODUCT
            // ---------------------------------

            $item_stmt->bind_param(
                "iiiisiddsi",
                $quotation_id,
                $part_id,
                $from_godown,
                $qty,
                $uom,
                $gst,
                $price,
                $discount,
                $hsn,
                $pending_qty
            );

            $item_stmt->execute();

            $used_product_ids[] = $conn->insert_id;
        }
    }

    $update_stmt->close();
    $item_stmt->close();

    // =========================================
    // MARK REMOVED PRODUCTS
    // =========================================

    // Remaining existing product IDs were not submitted.
    // Mark them as removed instead of physically deleting.

    $removed_stmt = $conn->prepare("
        UPDATE quotation_product
        SET
            qty = 0,
            pending_qty = 0,
            final_qty = 0,
            production_action = 'removed'
        WHERE quotation_id = ?
          AND id = ?
    ");

    $removed_product_count = 0;

    foreach ($existing_products as $part_id => $remaining_ids) {

        foreach ($remaining_ids as $removed_product_id) {

            $removed_stmt->bind_param(
                "ii",
                $quotation_id,
                $removed_product_id
            );

            $removed_stmt->execute();

            $removed_product_count++;
        }
    }

    $removed_stmt->close();

    // =========================================
    // COMMIT TRANSACTION
    // =========================================

    $conn->commit();
    $transactionStarted = false;

    echo json_encode([
        "status" => "success",
        "message" => "Quotation draft updated successfully.",

        "quotation_id" => $quotation_id,
        "quotation_no" => $quotation_no,

        "updated_product_count" => count($used_product_ids),
        "removed_product_count" => $removed_product_count
    ]);

} catch (Throwable $e) {

    // =========================================
    // ROLLBACK TRANSACTION
    // =========================================

    if ($transactionStarted) {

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

$conn->close();

?>
