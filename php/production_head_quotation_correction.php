<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // =========================================
    // 1. RECEIVE DATA
    // =========================================

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $pro_head_emp_id = (int)($_POST['emp_id'] ?? 0);

    $pro_head_remark = trim(
        $_POST['pro_head_remark'] ?? ''
    );

    $items = json_decode($_POST['items'] ?? '', true);

    if ($quotation_id <= 0 || $pro_head_emp_id <= 0) {
        throw new Exception("Quotation ID or employee ID is missing.");
    }

    if (!is_array($items) || count($items) === 0) {
        throw new Exception("At least one quotation product is required.");
    }

    if ($pro_head_remark === '') {
        throw new Exception("Please enter a Production Head remark.");
    }

    // =========================================
    // 2. VALIDATE SUBMITTED PRODUCTS
    // =========================================

    $submittedExisting = [];
    $newProducts = [];

    foreach ($items as $item) {

        $product_id = (int)($item['quotation_product_id'] ?? 0);

        $part_id = (int)($item['part_id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        $price = (float)($item['price'] ?? 0);
        $discount = (float)($item['discount'] ?? 0);
        $gst = (int)($item['gst'] ?? 0);

        if ($part_id <= 0 || $qty <= 0) {
            throw new Exception("Invalid product or quantity found.");
        }

        if (
            $price < 0 ||
            $discount < 0 ||
            $discount > 100 ||
            $gst < 0
        ) {
            throw new Exception("Invalid price, discount or GST.");
        }

        $product = [
            'part_id' => $part_id,
            'price' => $price,
            'discount' => $discount,
            'hsn' => trim($item['hsn'] ?? ''),
            'gst' => $gst,
            'qty' => $qty,
            'uom' => trim($item['uom'] ?? '')
        ];

        if ($product_id > 0) {

            if (isset($submittedExisting[$product_id])) {
                throw new Exception("Duplicate quotation product found.");
            }

            $submittedExisting[$product_id] = $product;
        } else {

            // New product added by Production Head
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

    if ($quotation['workflow_status'] !== 'pending_production' && $quotation['workflow_status'] !== 'pending_production_head_review') {
        throw new Exception(
            "This quotation is not pending Production Head review."
        );
    }

    if ($quotation['current_approval_level'] !== 'production') {
        throw new Exception(
            "This quotation is not assigned to Production Head."
        );
    }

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

    $newRevisionNo = (int)$quotation['revision_no'] + 1;

    $snapshot = [
        'quotation' => $quotation,
        'products' => array_values($originalProducts)
    ];

    $quotationSnapshot = json_encode(
        $snapshot,
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

    $revisionType = 'production_correction';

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
        $pro_head_emp_id,
        $revisionType,
        $quotationSnapshot,
        $pro_head_remark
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
        $pro_head_emp_id,
        $pro_head_remark
    ) {

        $role = 'production';
        $changeStatus = 'proposed';

        $oldValue = $oldValue === null
            ? null : (string)$oldValue;

        $newValue = $newValue === null
            ? null : (string)$newValue;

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
            $pro_head_emp_id,
            $role,
            $field,
            $oldValue,
            $newValue,
            $changeStatus,
            $pro_head_remark
        );

        $stmt->execute();
        $stmt->close();
    };

    // =========================================
    // 10. PREPARE PRODUCTION HEAD PRODUCT UPDATE
    // =========================================

    $updateProduct = $conn->prepare("
        UPDATE quotation_product SET

            store_part_id = null,
            store_price = null,
            store_discount = null,
            store_hsn = null,
            store_gst = null,
            store_qty = null,
            store_uom = null,

            pro_head_part_id = ?,
            pro_head_price = ?,
            pro_head_discount = ?,
            pro_head_hsn = ?,
            pro_head_gst = ?,
            pro_head_qty = ?,
            pro_head_uom = ?,

            production_action = ?,

            pro_head_item_remark = ?

        WHERE id = ?
        AND quotation_id = ?
    ");

    $changedFieldsCount = 0;
    $addedProductsCount = 0;
    $removedProductsCount = 0;

    $fields = [
        'part_id',
        'price',
        'discount',
        'hsn',
        'gst',
        'qty',
        'uom'
    ];

    // =========================================
    // 11. PROCESS EXISTING PRODUCTS
    // =========================================

    foreach ($submittedExisting as $product_id => $newProduct) {

        $oldProduct = $originalProducts[$product_id];

        $changedFields = [];

        foreach ($fields as $field) {

            $oldValue = $oldProduct[$field] ?? '';
            $newValue = $newProduct[$field] ?? '';

            if ($field === 'price') {

                $oldCompare = number_format(
                    (float)$oldValue,
                    2,
                    '.',
                    ''
                );

                $newCompare = number_format(
                    (float)$newValue,
                    2,
                    '.',
                    ''
                );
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
        // DETERMINE PRODUCT ACTION
        // =====================================

        $productionAction = count($changedFields) > 0
            ? 'modified'
            : 'unchanged';

        // Only store proposed values for changed fields

        $pro_part_id = isset($changedFields['part_id'])
            ? $newProduct['part_id'] : null;

        $pro_price = isset($changedFields['price'])
            ? $newProduct['price'] : null;

        $pro_discount = isset($changedFields['discount'])
            ? $newProduct['discount'] : null;

        $pro_hsn = isset($changedFields['hsn'])
            ? $newProduct['hsn'] : null;

        $pro_gst = isset($changedFields['gst'])
            ? $newProduct['gst'] : null;

        $pro_qty = isset($changedFields['qty'])
            ? $newProduct['qty'] : null;

        $pro_uom = isset($changedFields['uom'])
            ? $newProduct['uom'] : null;

        $productRemark = $pro_head_remark;

        $updateProduct->bind_param(
            "iddsiisssii",
            $pro_part_id,
            $pro_price,
            $pro_discount,
            $pro_hsn,
            $pro_gst,
            $pro_qty,
            $pro_uom,
            $productionAction,
            $productRemark,
            $product_id,
            $quotation_id
        );

        $updateProduct->execute();

        // =====================================
        // INSERT FIELD-WISE CHANGES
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
    // 12. PROCESS DELETED PRODUCTS
    // =========================================

    foreach ($originalProducts as $product_id => $oldProduct) {

        // If original product is missing from submitted list,
        // Production Head has removed it.

        if (!isset($submittedExisting[$product_id])) {

            $productionAction = 'removed';

            $updateRemoved = $conn->prepare("
                UPDATE quotation_product SET

                    production_action = ?,
                    pro_head_item_remark = ?

                WHERE id = ?
                AND quotation_id = ?
            ");

            $updateRemoved->bind_param(
                "ssii",
                $productionAction,
                $pro_head_remark,
                $product_id,
                $quotation_id
            );

            $updateRemoved->execute();
            $updateRemoved->close();

            // Record proposed removal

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
            production_action

        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'added')
    ");

    foreach ($newProducts as $newProduct) {

        $part_id = $newProduct['part_id'];
        $price = $newProduct['price'];
        $discount = $newProduct['discount'];
        $hsn = $newProduct['hsn'];
        $gst = $newProduct['gst'];
        $qty = $newProduct['qty'];
        $uom = $newProduct['uom'];

        $insertNewProduct->bind_param(
            "iiddsiis",
            $quotation_id,
            $part_id,
            $price,
            $discount,
            $hsn,
            $gst,
            $qty,
            $uom
        );

        // productionAction is set below through a separate variable
        $productionAction = 'added';

        $insertNewProduct->execute();

        $newProductId = $conn->insert_id;

        // Save Production Head proposed values

        $pro_part_id = $part_id;
        $pro_price = $price;
        $pro_discount = $discount;
        $pro_hsn = $hsn;
        $pro_gst = $gst;
        $pro_qty = $qty;
        $pro_uom = $uom;

        $productRemark = $pro_head_remark;

        $updateProduct->bind_param(
            "iddsiisssii",
            $pro_part_id,
            $pro_price,
            $pro_discount,
            $pro_hsn,
            $pro_gst,
            $pro_qty,
            $pro_uom,
            $productionAction,
            $productRemark,
            $newProductId,
            $quotation_id
        );

        $updateProduct->execute();

        // Record addition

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

    $fromStatus = 'pending_production';

    $toStatus = $quotation['workflow_status'] == 'pending_production' ? 'pending_employee_production_review' : 'pending_employee_store_review';

    $updateQuotation = $conn->prepare("
        UPDATE quotation SET

            pro_head_emp_id = ?,
            pro_head_remark = ?,

            revision_no = ?,

            workflow_status = ?,
            current_approval_level = 'marketing',

            updated_at = NOW()

        WHERE quotation_id = ?
        AND (workflow_status = 'pending_production' OR workflow_status = 'pending_production_head_review')
    ");

    $updateQuotation->bind_param(
        "isisi",
        $pro_head_emp_id,
        $pro_head_remark,
        $newRevisionNo,
        $toStatus,
        $quotation_id
    );

    $updateQuotation->execute();

    if ($updateQuotation->affected_rows !== 1) {
        throw new Exception(
            "Unable to return quotation to employee."
        );
    }

    $updateQuotation->close();

    // =========================================
    // 15. INSERT APPROVAL HISTORY
    // =========================================

    $action = 'returned';
    $approvalLevel = 'production';
    $actionBy = $pro_head_emp_id;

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
        $pro_head_remark
    );

    $history->execute();
    $history->close();

    // =========================================
    // 16. COMMIT TRANSACTION
    // =========================================

    $conn->commit();

    echo json_encode([

        "status" => "success",

        "message" => "Quotation corrections saved and returned to employee successfully.",

        "quotation_id" => $quotation_id,

        "revision_no" => $newRevisionNo,

        "changed_fields" => $changedFieldsCount,

        "added_products" => $addedProductsCount,

        "removed_products" => $removedProductsCount,

        "workflow_status" => $toStatus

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
