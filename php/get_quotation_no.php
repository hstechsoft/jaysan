<?php

include 'db_head.php';

header('Content-Type: application/json');

try {

    // Get financial year
    $current_month = (int) date('m');
    $current_year = (int) date('Y');

    if ($current_month >= 4) {
        $start_year = $current_year;
        $end_year = $current_year + 1;
    } else {
        $start_year = $current_year - 1;
        $end_year = $current_year;
    }

    $financial_year = $start_year . "_" . substr($end_year, -2);

    // Generate prefix
    $prefix = "JS_" . $financial_year . "_";

    // Fetch existing quotation numbers
    $smtp = $conn->prepare(" SELECT quotation_no FROM quotation WHERE BINARY LEFT(quotation_no, CHAR_LENGTH(?)) = BINARY ? ");

    $smtp->bind_param("ss", $prefix, $prefix);
    $smtp->execute();

    $result = $smtp->get_result();

    $used_numbers = [];

    while ($row = $result->fetch_assoc()) {

        if (preg_match('/^JS_' . $financial_year . '_(\d+)$/', $row['quotation_no'], $matches)) {
            $used_numbers[] = (int) $matches[1];
        }
    }

    $smtp->close();

    // Find first missing number
    $next_number = 1;

    while (in_array($next_number, $used_numbers, true)) {
        $next_number++;
    }

    // Generate quotation number
    $quotation_no = $prefix . str_pad($next_number, 4, '0', STR_PAD_LEFT);

    echo json_encode([
        "status" => "success",
        "quotation_no" => $quotation_no
    ]);
} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}


?>