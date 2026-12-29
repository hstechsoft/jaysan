
<?php

include 'db_head.php';
require_once 'discount_validation.php';

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transaction_started = false;

try {

    /* Receive POST values */

    $category_id = (int)($_POST['part_category_id'] ?? 0);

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
        $emp_id <= 0 ||
        $valid_from_date === ''
    ) {

        throw new Exception(
            "Category, employee and Valid From are required."
        );
    }

    if (!is_array($discount_array) || empty($discount_array)) {

        throw new Exception(
            "Discount array cannot be empty."
        );
    }

    /* Validate duplicate customer groups */

    $seen_groups = [];

    foreach ($discount_array as $discount_item) {

        $cus_grp_mstr_id = (int)(
            $discount_item['cus_grp_mstr_id'] ?? 0
        );

        $discount = filter_var(
            $discount_item['discount'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (
            $cus_grp_mstr_id <= 0 ||
            $discount === false ||
            $discount < 0 ||
            $discount > 100
        ) {

            throw new Exception(
                "Each customer group must have a discount between 0 and 100."
            );
        }

        if (isset($seen_groups[$cus_grp_mstr_id])) {

            throw new Exception(
                "Duplicate customer group in discount list."
            );
        }

        $seen_groups[$cus_grp_mstr_id] = true;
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

    /* Prepare insert query */

    $insert = $conn->prepare("
        INSERT INTO part_category_discounts
        (
            part_category_id,
            emp_id,
            valid_from_date,
            valid_to_date,
            cus_grp_mstr_id,
            discount,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($discount_array as $discount_item) {

        $cus_grp_mstr_id = (int)(
            $discount_item['cus_grp_mstr_id'] ?? 0
        );

        $discount = (float)(
            $discount_item['discount'] ?? 0
        );

        /*
         * Automatically close previous periods.
         * This function is used only for INSERT.
         */

        closePreviousCategoryDiscounts(
            $conn,
            $category_id,
            $cus_grp_mstr_id,
            $valid_from_date
        );

        /* Validate timeline */

        validateCategoryDiscountTimeline(
            $conn,
            $category_id,
            $cus_grp_mstr_id,
            $valid_from_date,
            $valid_to_date
        );

        /* Calculate status */

        $status = computeDiscountStatus(
            $valid_from_date,
            $valid_to_date
        );

        /* Insert new discount */

        $insert->bind_param(
            "iissids",
            $category_id,
            $emp_id,
            $valid_from_date,
            $valid_to_date,
            $cus_grp_mstr_id,
            $discount,
            $status
        );

        $insert->execute();
    }

    $insert->close();

    /* Commit transaction */

    $conn->commit();

    $transaction_started = false;

    echo json_encode([
        'status' => 'success',
        'message' => 'Part Category discounts inserted successfully.'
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
