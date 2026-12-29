
<?php

include 'db_head.php';

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transaction_started = false;

try {

    $emp_id = (int)($_POST['emp_id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $primary = trim($_POST['primary'] ?? '');
    $status = trim($_POST['status'] ?? '');

    // Handle under_category correctly
    $under_category_input = $_POST['under_category'] ?? '';

    if (
        $under_category_input === '' ||
        $under_category_input === null ||
        $under_category_input === '0'
    ) {
        $under_category = null;
    } else {
        $under_category = (int)$under_category_input;
    }

    // Basic validations
    if ($emp_id <= 0) {
        throw new Exception("Employee ID is required.");
    }

    if ($category_id <= 0) {
        throw new Exception("Category ID is required.");
    }

    if ($category_name === '') {
        throw new Exception("Category name is required.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid category status.");
    }

    if (!in_array($primary, ['0', '1'], true)) {
        throw new Exception("Invalid Primary selection.");
    }

    // Primary Category: under_category must be NULL
    if ($primary === '1') {
        $under_category = null;
    }

    // Sub Category validation
    if ($primary === '0') {

        if ($under_category === null || $under_category <= 0) {
            throw new Exception("Under Category is required when Sub Category is selected.");
        }

        // Prevent selecting itself as the parent
        if ($under_category === $category_id) {
            throw new Exception("A category cannot be selected as its own Under Category.");
        }

        // Validate parent category exists and is a Primary Category
        $parent_check = $conn->prepare("
            SELECT category_id
            FROM part_categories
            WHERE category_id = ?
              AND primary_status = '1'
            LIMIT 1
        ");

        $parent_check->bind_param("i", $under_category);
        $parent_check->execute();
        $parent_check->store_result();

        if ($parent_check->num_rows === 0) {
            throw new Exception("Selected Under Category is invalid or is not a Primary Category.");
        }

        $parent_check->close();
    }

    $conn->begin_transaction();
    $transaction_started = true;

    // Check category exists
    $category_check = $conn->prepare("
        SELECT category_id
        FROM part_categories
        WHERE category_id = ?
        LIMIT 1
    ");

    $category_check->bind_param("i", $category_id);
    $category_check->execute();
    $category_check->store_result();

    if ($category_check->num_rows === 0) {
        throw new Exception("Category not found.");
    }

    $category_check->close();

    // Check duplicate category name excluding current category
    $check = $conn->prepare("
        SELECT category_id
        FROM part_categories
        WHERE category_id != ?
          AND LOWER(TRIM(part_category)) = LOWER(TRIM(?))
        LIMIT 1
    ");

    $check->bind_param("is", $category_id, $category_name);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        throw new Exception("Category name already exists.");
    }

    $check->close();

    // Update category
    $stmt = $conn->prepare("
        UPDATE part_categories
        SET part_category = ?,
            description = ?,
            emp_id = ?,
            status = ?,
            primary_status = ?,
            under_category = ?,
            updated_at = NOW()
        WHERE category_id = ?
    ");

    $stmt->bind_param(
        "ssissii",
        $category_name,
        $description,
        $emp_id,
        $status,
        $primary,
        $under_category,
        $category_id
    );

    $stmt->execute();
    $stmt->close();

    $conn->commit();
    $transaction_started = false;

    echo json_encode([
        'status' => 'success',
        'message' => 'Category updated successfully.'
    ]);

} catch (Throwable $e) {

    if ($transaction_started) {
        $conn->rollback();
    }

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);

}

$conn->close();
exit;
?>
