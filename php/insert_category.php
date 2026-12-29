
<?php

include 'db_head.php';

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$transaction_started = false;

try {

    $emp_id = (int)($_POST['emp_id'] ?? 0);
    $category_name = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $primary = trim($_POST['primary'] ?? '');
    $status = trim($_POST['status'] ?? 'Active');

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

    // Validations
    if ($emp_id <= 0) {
        throw new Exception("Employee ID is required.");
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

    // If Primary Category, under_category must be NULL
    if ($primary === '1') {
        $under_category = null;
    }

    // If Sub Category, under_category is required
    if ($primary === '0' && $under_category === null) {
        throw new Exception("Under Category is required when Sub Category is selected.");
    }

    // Validate selected parent category exists
    if ($primary === '0') {

        if ($under_category <= 0) {
            throw new Exception("Invalid Under Category selection.");
        }

        $parent_check = $conn->prepare("
            SELECT category_id
            FROM part_categories
            WHERE category_id = ?
            LIMIT 1
        ");

        $parent_check->bind_param("i", $under_category);
        $parent_check->execute();
        $parent_check->store_result();

        if ($parent_check->num_rows === 0) {
            throw new Exception("Selected Under Category does not exist.");
        }

        $parent_check->close();
    }

    $conn->begin_transaction();
    $transaction_started = true;

    // Check duplicate category name
    $check = $conn->prepare("
        SELECT category_id
        FROM part_categories
        WHERE LOWER(TRIM(part_category)) = LOWER(TRIM(?))
        LIMIT 1
    ");

    $check->bind_param("s", $category_name);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        throw new Exception("Category name already exists.");
    }

    $check->close();

    // Insert category
    $stmt = $conn->prepare("
        INSERT INTO part_categories
            (
                part_category,
                description,
                emp_id,
                status,
                primary_status,
                under_category
            )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssissi",
        $category_name,
        $description,
        $emp_id,
        $status,
        $primary,
        $under_category
    );

    $stmt->execute();
    $stmt->close();

    $conn->commit();
    $transaction_started = false;

    echo json_encode([
        'status' => 'success',
        'message' => 'Category inserted successfully.'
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
