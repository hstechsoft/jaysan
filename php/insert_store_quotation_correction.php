
<?php

include "db_head.php";

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // =========================================
    // 1. RECEIVE DATA
    // =========================================

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $store_emp_id = (int)($_POST['emp_id'] ?? 0);
    $store_remark = trim($_POST['store_remark'] ?? '');

    $items = json_decode($_POST['items'] ?? '', true);

    if ($quotation_id <= 0 || $store_emp_id <= 0) {
        throw new Exception("Quotation ID or Store employee ID is missing.");
    }

    if (!is_array($items) || count($items) === 0) {
        throw new Exception("No quotation products received.");
    }

    if ($store_remark === '') {
        throw new Exception("Please enter a Store remark.");
    }

    // =========================================
    // 2. VALIDATE SUBMITTED PRODUCTS
    // =========================================

    $submittedExisting = [];
    $newProducts = [];

    foreach ($items as $item) {

        $product_id = (int)($item['quotation_product_id'] ?? 0);

        $product = [

            'part_id' => (int)($item['store_part_id'] ?? $item['part_id'] ?? 0),

            'price' => (float)($item['store_price'] ?? $item['price'] ?? 0),

            'discount' => (float)($item['store_discount'] ?? $item['discount'] ?? 0),

            'hsn' => trim($item['store_hsn'] ?? $item['hsn'] ?? ''),

            'gst' => (float)str_replace(
                '%',
                '',
                (string)($item['store_gst'] ?? $item['gst'] ?? 0)
            ),

            'qty' => (int)($item['store_qty'] ?? $item['qty'] ?? 0),

            'uom' => trim($item['store_uom'] ?? $item['uom'] ?? ''),

            'available_qty' => (int)($item['available_qty'] ?? 0),

            'pending_qty' => (int)($item['pending_qty'] ?? 0),

            'expected_pending_date' => trim(
                $item['expected_pending_date'] ?? ''
            ),

            'store_item_remark' => trim(
                $item['store_item_remark'] ?? ''
            )
        ];

        if ($product['part_id'] <= 0 || $product['qty'] <= 0) {
            throw new Exception("Invalid product or quantity found.");
        }

        if (
            $product['price'] < 0 ||
            $product['discount'] < 0 ||
            $product['discount'] > 100 ||
            $product['gst'] < 0
        ) {
            throw new Exception("Invalid price, discount or GST.");
        }

        if (
            $product['available_qty'] < 0 ||
            $product['pending_qty'] < 0
        ) {
            throw new Exception("Available and pending quantities cannot be negative.");
        }

        if (
            ($product['available_qty'] + $product['pending_qty'])
            !== $product['qty']
        ) {
            throw new Exception(
                "Available quantity and pending quantity must equal the requested quantity for part ID: "
                    . $product['part_id']
            );
        }

        if ($product['pending_qty'] > 0) {

            $date = $product['expected_pending_date'];

            $dateObject = DateTime::createFromFormat('Y-m-d', $date);

            if (
                !$dateObject ||
                $dateObject->format('Y-m-d') !== $date
            ) {
                throw new Exception(
                    "Please enter a valid expected pending date for part ID: "
                        . $product['part_id']
                );
            }
        } else {

            $product['expected_pending_date'] = null;
        }

        if ($product_id > 0) {

            if (isset($submittedExisting[$product_id])) {
                throw new Exception("Duplicate quotation product found.");
            }

            $submittedExisting[$product_id] = $product;
        } else {

            $newProducts[] = $product;
        }
    }

    // =========================================
    // 3. START TRANSACTION
    // =========================================

    $conn->begin_transaction();

    // =========================================
    // 4. FETCH QUOTATION
    // =========================================

    $check = $conn->prepare("
        SELECT *
        FROM quotation
        WHERE quotation_id = ?
        FOR UPDATE
    ");

    $check->bind_param("i", $quotation_id);
    $check->execute();

    $quotationResult = $check->get_result();

    if ($quotationResult->num_rows === 0) {
        throw new Exception("Quotation not found.");
    }

    $quotation = $quotationResult->fetch_assoc();

    $check->close();

    // =========================================
    // 5. VALIDATE WORKFLOW
    // =========================================

    if ($quotation['workflow_status'] !== 'pending_store') {
        throw new Exception("This quotation is not pending Store approval.");
    }

    if ($quotation['current_approval_level'] !== 'store') {
        throw new Exception("This quotation is not assigned to Store.");
    }

    $revision_no = (int)$quotation['revision_no'];
    $newRevisionNo = $revision_no + 1;

    // =========================================
    // 6. FETCH ORIGINAL PRODUCTS
    // =========================================

    $productCheck = $conn->prepare("
        SELECT *
        FROM quotation_product
        WHERE quotation_id = ?
        FOR UPDATE
    ");

    $productCheck->bind_param("i", $quotation_id);
    $productCheck->execute();

    $productResult = $productCheck->get_result();

    $originalProducts = [];

    while ($row = $productResult->fetch_assoc()) {
        $originalProducts[(int)$row['id']] = $row;
    }

    $productCheck->close();

    if (count($originalProducts) === 0) {
        throw new Exception("No quotation products found.");
    }

    // =========================================
    // 7. VERIFY EXISTING PRODUCT IDs
    // =========================================

    foreach ($submittedExisting as $product_id => $product) {

        if (!isset($originalProducts[$product_id])) {
            throw new Exception(
                "Invalid quotation product ID: " . $product_id
            );
        }
    }

    // =========================================
    // 8. CREATE REVISION SNAPSHOT
    // =========================================

    $snapshot = [
        'quotation' => $quotation,
        'products' => array_values($originalProducts)
    ];

    $quotationSnapshot = json_encode(
        $snapshot,
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

    $revisionType = 'store_correction';

    $revision = $conn->prepare("
        INSERT INTO quotation_revision (
            quotation_id,
            revision_no,
            revised_by_emp_id,
            revision_type,
            quotation_snapshot,
            remark
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");

    $revision->bind_param(
        "iiisss",
        $quotation_id,
        $newRevisionNo,
        $store_emp_id,
        $revisionType,
        $quotationSnapshot,
        $store_remark
    );

    $revision->execute();
    $revision->close();

    // =========================================
    // 9. PREPARE CHANGE HISTORY FUNCTION
    // =========================================

    $insertChange = function (
        $product_id,
        $field,
        $oldValue,
        $newValue
    ) use (
        $conn,
        $quotation_id,
        $newRevisionNo,
        $store_emp_id,
        $store_remark
    ) {

        $role = 'store';
        $changeStatus = 'proposed';

        $oldValue = $oldValue === null
            ? null
            : (string)$oldValue;

        $newValue = $newValue === null
            ? null
            : (string)$newValue;

        $stmt = $conn->prepare("
            INSERT INTO quotation_product_changes (
                quotation_id,
                quotation_product_id,
                revision_no,
                changed_by_emp_id,
                changed_by_role,
                field_name,
                old_value,
                new_value,
                change_status,
                remark
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iiiissssss",
            $quotation_id,
            $product_id,
            $newRevisionNo,
            $store_emp_id,
            $role,
            $field,
            $oldValue,
            $newValue,
            $changeStatus,
            $store_remark
        );

        $stmt->execute();
        $stmt->close();
    };

    // =========================================
    // 10. PREPARE STORE PRODUCT UPDATE
    // =========================================
    // Requires quotation_product.store_action. This keeps Store's action
    // separate from Production Head's production_action.

    $updateProduct = $conn->prepare("
        UPDATE quotation_product SET

            pro_head_part_id = null,
            pro_head_price = null,
            pro_head_discount = null,
            pro_head_hsn = null,
            pro_head_gst = null,
            pro_head_qty = null,
            pro_head_uom = null,

            store_part_id = ?,
            store_price = ?,
            store_discount = ?,
            store_hsn = ?,
            store_gst = ?,
            store_qty = ?,
            store_uom = ?,

            store_action = ?,
            store_item_remark = ?,

            available_qty = ?,
            pending_qty = ?,
            expected_pending_date = ?

        WHERE id = ?
        AND quotation_id = ?
    ");

    $fields = [
        'part_id',
        'price',
        'discount',
        'hsn',
        'gst',
        'qty',
        'uom'
    ];

    $changedFieldsCount = 0;
    $addedProductsCount = 0;
    $removedProductsCount = 0;

    // =========================================
    // 11. PROCESS EXISTING PRODUCTS
    // =========================================

    foreach ($submittedExisting as $product_id => $newProduct) {

        $oldProduct = $originalProducts[$product_id];

        $changedFields = [];

        foreach ($fields as $field) {

            // Compare against Production Head's proposed value first.
            // If no Production Head change exists, use the employee's original value.
            $proHeadField = 'pro_head_' . $field;

            $oldValue = (
                array_key_exists($proHeadField, $oldProduct) &&
                $oldProduct[$proHeadField] !== null
            )
                ? $oldProduct[$proHeadField]
                : ($oldProduct[$field] ?? '');

            // For Store comparison, quantity means the quantity available now.
            // Pending quantity remains tracked separately in pending_qty.
            $newValue = ($field === 'qty')
                ? $newProduct['available_qty']
                : ($newProduct[$field] ?? '');

            if ($field === 'price') {

                $oldCompare = number_format((float)$oldValue, 2, '.', '');
                $newCompare = number_format((float)$newValue, 2, '.', '');
            } elseif (in_array($field, [
                'part_id',
                'discount',
                'gst',
                'qty'
            ])) {

                $oldCompare = (string)(float)$oldValue;
                $newCompare = (string)(float)$newValue;
            } else {

                $oldCompare = trim((string)$oldValue);
                $newCompare = trim((string)$newValue);
            }

            if ($oldCompare !== $newCompare) {

                $changedFields[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue
                ];
            }
        }

        // =====================================
        // DETERMINE STORE PRODUCT ACTION
        // =====================================

        $storeAction = count($changedFields) > 0
            ? 'modified'
            : 'unchanged';

        // =====================================
        // ONLY STORE CHANGED PRODUCT VALUES
        // =====================================

        $store_part_id = isset($changedFields['part_id'])
            ? $newProduct['part_id'] : null;

        $store_price = isset($changedFields['price'])
            ? $newProduct['price'] : null;

        $store_discount = isset($changedFields['discount'])
            ? $newProduct['discount'] : null;

        $store_hsn = isset($changedFields['hsn'])
            ? $newProduct['hsn'] : null;

        $store_gst = isset($changedFields['gst'])
            ? $newProduct['gst'] : null;

        // Store's proposed qty is the available quantity, not total requested qty.
        $store_qty = isset($changedFields['qty'])
            ? $newProduct['available_qty'] : null;

        $store_uom = isset($changedFields['uom'])
            ? $newProduct['uom'] : null;

        // Store remark and stock allocation are always saved
        $store_item_remark = $newProduct['store_item_remark'];

        $available_qty = $newProduct['available_qty'];
        $pending_qty = $newProduct['pending_qty'];
        $expected_pending_date = $newProduct['expected_pending_date'];

        // =====================================
        // UPDATE STORE PROPOSAL
        // =====================================

        $updateProduct->bind_param(
            "iddsdisssiisii",
            $store_part_id,
            $store_price,
            $store_discount,
            $store_hsn,
            $store_gst,
            $store_qty,
            $store_uom,
            $storeAction,
            $store_item_remark,
            $available_qty,
            $pending_qty,
            $expected_pending_date,
            $product_id,
            $quotation_id
        );

        $updateProduct->execute();

        // =====================================
        // INSERT ONLY CHANGED FIELD HISTORY
        // =====================================

        foreach ($changedFields as $field => $values) {

            $insertChange(
                $product_id,
                $field,
                $values['old'],
                $values['new']
            );

            $changedFieldsCount++;
        }
    }

    // =========================================
    // 12. PROCESS REMOVED PRODUCTS
    // =========================================

    foreach ($originalProducts as $product_id => $oldProduct) {

        if (!isset($submittedExisting[$product_id])) {

            $storeAction = 'removed';
            $itemRemark = $store_remark;

            $updateRemoved = $conn->prepare("
                UPDATE quotation_product SET
                    store_action = ?,
                    store_item_remark = ?
                WHERE id = ?
                AND quotation_id = ?
            ");

            $updateRemoved->bind_param(
                "ssii",
                $storeAction,
                $itemRemark,
                $product_id,
                $quotation_id
            );

            $updateRemoved->execute();
            $updateRemoved->close();

            $insertChange(
                $product_id,
                'item_action',
                'active',
                'removed'
            );

            $removedProductsCount++;
            $changedFieldsCount++;
        }
    }

    // =========================================
    // 13. PROCESS NEW PRODUCTS
    // =========================================

    $insertNewProduct = $conn->prepare("
        INSERT INTO quotation_product (
            quotation_id,
            part_id,
            price,
            discount,
            hsn,
            gst,
            qty,
            uom,

            store_part_id,
            store_price,
            store_discount,
            store_hsn,
            store_gst,
            store_qty,
            store_uom,

            available_qty,
            pending_qty,
            expected_pending_date,
            store_item_remark,

            store_action
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, 'added'
        )
    ");

    foreach ($newProducts as $newProduct) {

        $part_id = $newProduct['part_id'];
        $price = $newProduct['price'];
        $discount = $newProduct['discount'];
        $hsn = $newProduct['hsn'];
        $gst = $newProduct['gst'];
        $qty = $newProduct['qty'];
        $uom = $newProduct['uom'];

        $store_part_id = $part_id;
        $store_price = $price;
        $store_discount = $discount;
        $store_hsn = $hsn;
        $store_gst = $gst;
        $store_qty = $qty;
        $store_uom = $uom;

        $available_qty = $newProduct['available_qty'];
        $pending_qty = $newProduct['pending_qty'];
        $expected_pending_date = $newProduct['expected_pending_date'];
        $store_item_remark = $newProduct['store_item_remark'];

        $insertNewProduct->bind_param(
            "iiddsiisidisiisiiss",
            $quotation_id,
            $part_id,
            $price,
            $discount,
            $hsn,
            $gst,
            $qty,
            $uom,
            $store_part_id,
            $store_price,
            $store_discount,
            $store_hsn,
            $store_gst,
            $store_qty,
            $store_uom,
            $available_qty,
            $pending_qty,
            $expected_pending_date,
            $store_item_remark
        );

        $insertNewProduct->execute();

        $newProductId = $conn->insert_id;

        // Record product addition
        $insertChange(
            $newProductId,
            'item_action',
            null,
            'added'
        );

        // Record all proposed values
        foreach ($fields as $field) {

            $insertChange(
                $newProductId,
                $field,
                null,
                $newProduct[$field]
            );
        }

        $addedProductsCount++;
        $changedFieldsCount++;
    }

    $insertNewProduct->close();
    $updateProduct->close();

    // =========================================
    // 14. UPDATE QUOTATION WORKFLOW
    // =========================================

    $fromStatus = 'pending_store';
    $toStatus = 'pending_production_head_review';

    $updateQuotation = $conn->prepare("
        UPDATE quotation SET

            store_emp_id = ?,
            store_remark = ?,

            revision_no = ?,

            workflow_status = 'pending_production_head_review',
            current_approval_level = 'production',

            updated_at = NOW()

        WHERE quotation_id = ?
        AND workflow_status = 'pending_store'
        AND current_approval_level = 'store'
    ");

    $updateQuotation->bind_param(
        "isii",
        $store_emp_id,
        $store_remark,
        $newRevisionNo,
        $quotation_id
    );

    $updateQuotation->execute();

    if ($updateQuotation->affected_rows !== 1) {
        throw new Exception("Unable to submit Store correction.");
    }

    $updateQuotation->close();

    // =========================================
    // 15. INSERT APPROVAL HISTORY
    // =========================================

    $action = 'store correction submitted';
    $approvalLevel = 'store';
    $actionBy = $store_emp_id;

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
        $newRevisionNo,
        $actionBy,
        $approvalLevel,
        $action,
        $fromStatus,
        $toStatus,
        $store_remark
    );

    $history->execute();
    $history->close();

    // =========================================
    // 16. COMMIT
    // =========================================

    $conn->commit();

    echo json_encode([

        "status" => "success",

        "message" => "Store corrections and stock allocation submitted successfully. Sent to production head for confirmation.",

        "quotation_id" => $quotation_id,

        "revision_no" => $newRevisionNo,

        "changed_fields" => $changedFieldsCount,

        "added_products" => $addedProductsCount,

        "removed_products" => $removedProductsCount,

        "workflow_status" => "pending_production_head_review",

        "current_approval_level" => "production_head"

    ]);
} catch (Throwable $e) {

    if (isset($conn)) {

        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            // Ignore rollback errors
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
