
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn->query("SET time_zone = '+05:30'");

    // ======= SALES ORDER PENDING PAYMENTS =========

    $salesOrders = [];

    $sql_sales = "
        SELECT
            employee.emp_name,
            customer.cus_phone,
            customer.cus_name,
            sales_order_form.order_category,
            sales_order_form.order_no,
            jaysan_payment.*,
            bank_details.bank_reference_name,
            DATE_FORMAT(
                jaysan_payment.payment_date,
                '%d-%m-%Y %h:%i %p'
            ) AS date_f

        FROM sales_order_form

        INNER JOIN jaysan_payment
            ON sales_order_form.oid = jaysan_payment.oid

        INNER JOIN customer
            ON sales_order_form.customer_id = customer.cus_id

        INNER JOIN employee
            ON sales_order_form.emp_id = employee.emp_id

        INNER JOIN bank_details
            ON jaysan_payment.bank_id = bank_details.id

        WHERE jaysan_payment.sts = 'not_approve'

        ORDER BY sales_order_form.oid ASC
    ";

    $result = $conn->query($sql_sales);

    while ($row = $result->fetch_assoc()) {
        $salesOrders[] = $row;
    }

    $result->free();

    // ========== QUOTATION PENDING PAYMENTS ==========

    $quotations = [];

    $sql_quotation = "
        SELECT
            employee.emp_name,
            customer.cus_phone,
            customer.cus_name,
            quotation.quotation_no,
            jaysan_payment.*,
            bank_details.bank_reference_name,
            DATE_FORMAT(
                jaysan_payment.payment_date,
                '%d-%m-%Y %h:%i %p'
            ) AS date_f

        FROM quotation

        INNER JOIN jaysan_payment
            ON quotation.quotation_id = jaysan_payment.qid

        INNER JOIN customer
            ON quotation.cus_id = customer.cus_id

        INNER JOIN employee
            ON quotation.emp_id = employee.emp_id

        INNER JOIN bank_details
            ON jaysan_payment.bank_id = bank_details.id

        WHERE jaysan_payment.sts = 'not_approve'

        ORDER BY quotation.quotation_id ASC
    ";

    $result = $conn->query($sql_quotation);

    while ($row = $result->fetch_assoc()) {
        $quotations[] = $row;
    }

    $result->free();

    // ========= RESPONSE ====================

    echo json_encode([
        "status" => "success",
        "sales_order_payments" => $salesOrders,
        "quotation_payments" => $quotations
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);

}

$conn->close();

?>
