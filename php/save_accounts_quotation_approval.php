
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // =========================================
    // RECEIVE DATA
    // =========================================

    $quotation_id = (int)($_POST['quotation_id'] ?? 0);
    $emp_id = (int)($_POST['emp_id'] ?? 0);
    $total_amount = (float)($_POST['total_amount'] ?? 0);

    $items = $_POST['items'] ?? [];

    if (is_string($items)) {
        $items = json_decode($items, true);
    }

    if ($quotation_id <= 0 || $emp_id <= 0) {
        throw new Exception("Quotation ID or Employee ID is missing.");
    }

    if (!is_array($items) || count($items) === 0) {
        throw new Exception("Product details are missing.");
    }

    if ($total_amount <= 0) {
        throw new Exception("Total amount is missing or invalid.");
    }

    $conn->begin_transaction();

    // =========================================
    // CHECK AND LOCK QUOTATION
    // =========================================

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

    $quotation = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$quotation) {
        throw new Exception("Quotation not found.");
    }

    if ($quotation['workflow_status'] !== 'accounts_pending') {
        throw new Exception("This quotation is not pending Accounts approval.");
    }

    if (
        isset($quotation['current_approval_level']) &&
        $quotation['current_approval_level'] !== 'accounts'
    ) {
        throw new Exception("This quotation is not assigned to Accounts.");
    }

    // =========================================
    // FETCH EXISTING QUOTATION PRODUCTS
    // =========================================

    $productStmt = $conn->prepare("
        SELECT *
        FROM quotation_product
        WHERE quotation_id = ?
        FOR UPDATE
    ");

    $productStmt->bind_param("i", $quotation_id);
    $productStmt->execute();

    $existingProducts = $productStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $productStmt->close();

    // Index existing products by quotation_product ID
    $existingProductMap = [];

    foreach ($existingProducts as $product) {
        $existingProductMap[(int)$product['id']] = $product;
    }

    // =========================================
    // COMPARE AND UPDATE PRODUCTS
    // =========================================

    $changesFound = false;
    $changedProducts = [];

    $allowedFields = [
        'qty',
        'uom',
        'gst',
        'price',
        'discount',
        'hsn'
    ];

    // Compare values safely
    function normalizeValue($value, $field)
    {

        if ($value === null) {
            return '';
        }

        if (in_array($field, ['qty', 'gst', 'price', 'discount'])) {
            return round((float)$value, 4);
        }

        return trim((string)$value);
    }

    // Update product statement
    $updateProduct = $conn->prepare("
        UPDATE quotation_product SET
            qty = ?,
            uom = ?,
            gst = ?,
            price = ?,
            discount = ?,
            hsn = ?
        WHERE id = ?
        AND quotation_id = ?
    ");

    foreach ($items as $item) {

        $quotation_product_id = (int)($item['quotation_product_id'] ?? 0);

        if ($quotation_product_id <= 0) {
            throw new Exception("Quotation product ID is missing.");
        }

        if (!isset($existingProductMap[$quotation_product_id])) {
            throw new Exception(
                "Invalid quotation product ID: " . $quotation_product_id
            );
        }

        $oldProduct = $existingProductMap[$quotation_product_id];

        // Ensure the submitted part matches the database row
        if (
            isset($item['part_id']) &&
            (int)$item['part_id'] !== (int)$oldProduct['part_id']
        ) {
            throw new Exception("Product details do not match the quotation.");
        }

        $newValues = [];

        foreach ($allowedFields as $field) {

            if (!array_key_exists($field, $item)) {
                throw new Exception("Missing product field: " . $field);
            }

            $newValues[$field] = $item[$field];
        }

        // Check whether any field has changed
        $productChanged = false;
        $fieldChanges = [];

        foreach ($allowedFields as $field) {

            $oldValue = $oldProduct[$field] ?? null;
            $newValue = $newValues[$field];

            if (
                normalizeValue($oldValue, $field) !==
                normalizeValue($newValue, $field)
            ) {

                $productChanged = true;

                $fieldChanges[$field] = [
                    'old_value' => $oldValue,
                    'new_value' => $newValue
                ];
            }
        }

        // Update only when something has changed
        if ($productChanged) {

            $qty = (int)$newValues['qty'];
            $uom = (string)$newValues['uom'];
            $gst = (float)$newValues['gst'];
            $price = (float)$newValues['price'];
            $discount = (float)$newValues['discount'];
            $hsn = (string)$newValues['hsn'];

            $updateProduct->bind_param(
                "isiddsii",
                $qty,
                $uom,
                $gst,
                $price,
                $discount,
                $hsn,
                $quotation_product_id,
                $quotation_id
            );

            $updateProduct->execute();

            if ($updateProduct->affected_rows < 0) {
                throw new Exception("Unable to update quotation product.");
            }

            $changesFound = true;

            $changedProducts[] = [
                'quotation_product_id' => $quotation_product_id,
                'part_id' => $oldProduct['part_id'],
                'changes' => $fieldChanges
            ];
        }
    }

    $updateProduct->close();

    // =========================================
    // APPROVE QUOTATION
    // =========================================

    $updateQuotation = $conn->prepare("
        UPDATE quotation SET
            workflow_status = 'accounts_confirmed',
            current_approval_level = 'accounts',
            total_amount = ?,
            updated_at = NOW()
        WHERE quotation_id = ?
        AND workflow_status = 'accounts_pending'
    ");

    $updateQuotation->bind_param("di", $total_amount, $quotation_id);
    $updateQuotation->execute();

    if ($updateQuotation->affected_rows !== 1) {
        throw new Exception("Unable to approve quotation.");
    }

    $updateQuotation->close();

    // =========================================
    // APPROVAL HISTORY
    // =========================================

    $revision_no = (int)$quotation['revision_no'];

    $action = $changesFound
        ? 'accounts approved with changes'
        : 'accounts approved';

    $from_status = 'accounts_pending';
    $to_status = 'accounts_confirmed';
    $approval_level = 'accounts';

    $remarks = $changesFound
        ? 'Accounts reviewed and updated quotation product details. Forwarded to Payment.'
        : 'Accounts reviewed and approved quotation without product changes. Forwarded to Payment.';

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
        $remarks
    );

    $history->execute();
    $history->close();

    // =========================================
    // COMMIT
    // =========================================

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => $changesFound
            ? "Product changes saved. Quotation forwarded to Payment."
            : "Quotation approved successfully without product changes.",

        "quotation_id" => $quotation_id,
        "changes_found" => $changesFound,
        "changed_product_count" => count($changedProducts),
        "changed_products" => $changedProducts,

        "workflow_status" => "accounts_confirmed",
        "current_approval_status" => "accounts",
        "total_amount" => $total_amount
    ]);
} catch (Throwable $e) {

    if (isset($conn)) {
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
?>
