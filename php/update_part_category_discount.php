
<?php

include 'db_head.php';
require_once 'discount_validation.php';

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transaction_started = false;

try {

    /* Receive POST values */

    $category_id = (int)($_POST['part_category_id'] ?? 0);

    $discount_id = (int)($_POST['discount_id'] ?? 0);

    $emp_id = (int)($_POST['emp_id'] ?? 0);

    $valid_from_date = normalizeDiscountDateTime(
        trim($_POST['valid_from_date'] ?? '')
    );

    $valid_to_raw = trim($_POST['valid_to_date'] ?? '');

    $valid_to_date = $valid_to_raw === ''
        ? null
        : normalizeDiscountDateTime($valid_to_raw);

    $discount_array = json_decode(
        $_POST['discount_array'] ?? '',
        true
    );

    /* Required field validation */

    if (
        $category_id <= 0 ||
        $discount_id <= 0 ||
        $emp_id <= 0 ||
        $valid_from_date === ''
    ) {

        throw new Exception(
            "Category, discount ID, employee and Valid From are required."
        );
    }

    /*
     * During UPDATE, only one customer group
     * must be submitted.
     */

    if (
        !is_array($discount_array) ||
        count($discount_array) !== 1
    ) {

        throw new Exception(
            "Please select only one customer group for updating."
        );
    }

    /* Get submitted group and discount */

    $discount_item = $discount_array[0];

    $cus_grp_mstr_id = (int)(
        $discount_item['cus_grp_mstr_id'] ?? 0
    );

    $discount = filter_var(
        $discount_item['discount'] ?? null,
        FILTER_VALIDATE_FLOAT
    );

    /* Validate customer group and discount */

    if (
        $cus_grp_mstr_id <= 0 ||
        $discount === false ||
        $discount < 0 ||
        $discount > 100
    ) {

        throw new Exception(
            "Customer group discount must be between 0 and 100."
        );
    }

    /* Start transaction */

    $conn->begin_transaction();

    $transaction_started = true;

    /* Check category is active */

    $category_check = $conn->prepare("
        SELECT category_id
        FROM part_categories
        WHERE category_id = ?
          AND status = 'Active'
    ");

    $category_check->bind_param(
        "i",
        $category_id
    );

    $category_check->execute();

    if (!$category_check->get_result()->fetch_assoc()) {

        throw new Exception(
            "Selected category is not active or does not exist."
        );
    }

    $category_check->close();

    /* Fetch current discount record */

    $record_check = $conn->prepare("
        SELECT
            discount_id,
            part_category_id,
            cus_grp_mstr_id,
            valid_from_date,
            valid_to_date
        FROM part_category_discounts
        WHERE discount_id = ?
        FOR UPDATE
    ");

    $record_check->bind_param(
        "i",
        $discount_id
    );

    $record_check->execute();

    $existing_record = $record_check
        ->get_result()
        ->fetch_assoc();

    $record_check->close();

    if (!$existing_record) {

        throw new Exception(
            "Category discount record does not exist."
        );
    }

    /*
     * Ensure the submitted group matches
     * the group belonging to this discount ID.
     */

    if (
        (int)$existing_record['part_category_id'] !== $category_id ||
        (int)$existing_record['cus_grp_mstr_id'] !== $cus_grp_mstr_id
    ) {

        throw new Exception(
            "The selected category or customer group does not match this discount record."
        );
    }

    /* Check duplicate Valid From date */

    $duplicate_check = $conn->prepare("
        SELECT discount_id
        FROM part_category_discounts
        WHERE part_category_id = ?
          AND cus_grp_mstr_id = ?
          AND valid_from_date = ?
          AND discount_id != ?
        LIMIT 1
    ");

    $duplicate_check->bind_param(
        "iisi",
        $category_id,
        $cus_grp_mstr_id,
        $valid_from_date,
        $discount_id
    );

    $duplicate_check->execute();

    if ($duplicate_check->get_result()->fetch_assoc()) {

        $duplicate_check->close();

        throw new Exception(
            "This customer group already has a discount for the selected Valid From date."
        );
    }

    $duplicate_check->close();

    /*
     * IMPORTANT:
     *
     * Do not call closePreviousCategoryDiscounts()
     * during UPDATE.
     *
     * Exclude the current discount_id during
     * timeline validation.
     */

    validateCategoryDiscountTimeline(
        $conn,
        $category_id,
        $cus_grp_mstr_id,
        $valid_from_date,
        $valid_to_date,
        $discount_id
    );

    /* Calculate status */

    $status = computeDiscountStatus(
        $valid_from_date,
        $valid_to_date
    );

    /* Update using discount_id */

    $update = $conn->prepare("
        UPDATE part_category_discounts
        SET
            part_category_id = ?,
            cus_grp_mstr_id = ?,
            discount = ?,
            valid_from_date = ?,
            valid_to_date = ?,
            emp_id = ?,
            status = ?
        WHERE discount_id = ?
    ");

    $update->bind_param(
        "iidssisi",
        $category_id,
        $cus_grp_mstr_id,
        $discount,
        $valid_from_date,
        $valid_to_date,
        $emp_id,
        $status,
        $discount_id
    );

    $update->execute();

    $update->close();

    /* Commit transaction */

    $conn->commit();

    $transaction_started = false;

    echo json_encode([
        'status' => 'success',
        'message' => 'Part category discount updated successfully.'
    ]);

} catch (Throwable $e) {

    if ($transaction_started) {
        $conn->rollback();
    }

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);

}

$conn->close();

?>
