<?php

include 'db_head.php';

header('Content-Type: application/json');

try {
    $emp_id = $_POST['emp_id'] ?? 0;

    if (!$emp_id) {
        throw new Exception("Employee session not found. Please login again.");
    }

    // Get quotation details
    $quotation_no = trim($_POST['quotation_no'] ?? '');
    $tally_quotation_no = trim($_POST['tally_quotation_no'] ?? '');
    $cus_name = trim($_POST['cus_name'] ?? '');
    $cus_phone = trim($_POST['cus_phone'] ?? '');
    $cus_addr = trim($_POST['cus_addr'] ?? '');
    $cus_pincode = trim($_POST['cus_pincode'] ?? '');
    $cus_gst = trim($_POST['cus_gst'] ?? '');
    $cus_id = (int) ($_POST['cus_id'] ?? 0);
    $dated = $_POST['dated'] ?? '';
    $valid_until = $_POST['valid_until'] ?? '';
    $ship_to_cus_id = (int) ($_POST['ship_to_cus_id'] ?? 0);
    $ship_to_name = trim($_POST['ship_to_name'] ?? '');
    $ship_to_phone = trim($_POST['ship_to_phone'] ?? '');
    $ship_to_addr = trim($_POST['ship_to_addr'] ?? '');
    $ship_to_gst = trim($_POST['ship_to_gst'] ?? '');
    $ship_to_pincode = trim($_POST['ship_to_pincode'] ?? '');
    $total_amount = $_POST['total_amount'] ?? 0;
    $cus_gst = trim($_POST['cus_gst'] ?? '');
    $country = (int) ($_POST['country'] ?? '');
    $country_name = trim($_POST['country_name'] ?? '');
    $ship_to_state = (int) ($_POST['ship_to_state'] ?? '');
    $ship_to_state_name = trim($_POST['ship_to_state_name'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $remark = trim($_POST['remark'] ?? '');

    $items = json_decode($_POST['items'] ?? '', true);

    // Validate required fields
    if ( $quotation_no == '' || $cus_name == '' || $cus_id <= 0 || $dated == '' || $valid_until == '' || $state == '' || $cus_addr == '' || !is_array($items) || count($items) == 0) {
        throw new Exception("Please fill all required quotation details and add at least one part.");
    }

    if ($ship_to_state <= 0 || $country <= 0) {
        throw new Exception("Please fill all required shipping state details.");
    }

    if ($ship_to_cus_id <= 0 || $ship_to_name == '' || $ship_to_phone == '' || $ship_to_addr == '') {
        throw new Exception("Please fill all required shipping details.");
    }

    if ($total_amount <= 0) {
        throw new Exception("Total amount must be greater than zero.");
    }

    $conn->begin_transaction();

    $check = $conn->prepare("SELECT COUNT(*) FROM quotation WHERE quotation_no = ?");
    $check->bind_param("s", $quotation_no);
    $check->execute();
    $check->bind_result($count);
    $check->fetch();
    $check->close();

    if ($count > 0) {
        throw new Exception("Quotation number already exists.");
    }

    // Insert quotation header
    $smtp = $conn->prepare(" INSERT INTO quotation ( quotation_no, tally_quotation_no, cus_name, cus_phone, dated, cus_addr, cus_gst, cus_pincode, cus_id, emp_id, valid_until, ship_to_cus_id, ship_to_name, ship_to_phone, ship_to_addr, ship_to_gst, ship_to_pincode, total_amount, status, section_status, state, remark, country, country_name, ship_to_state, ship_to_state_name ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'created', 'pending', ?, ?, ?, ?, ?, ?) ");

    $smtp->bind_param( "ssssssssiisisssssdssisis", $quotation_no, $tally_quotation_no, $cus_name, $cus_phone, $dated, $cus_addr, $cus_gst, $cus_pincode, $cus_id, $emp_id, $valid_until, $ship_to_cus_id, $ship_to_name, $ship_to_phone, $ship_to_addr, $ship_to_gst, $ship_to_pincode, $total_amount, $state, $remark, $country, $country_name, $ship_to_state, $ship_to_state_name );

    $smtp->execute();

    $quotation_id = $conn->insert_id;

    $smtp->close();

    // Insert quotation parts
    // Assumed table name: quotation_product
    $item_smtp = $conn->prepare(" INSERT INTO quotation_product ( quotation_id, part_id, qty, uom, gst, price, discount, hsn, from_godown ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ");

    foreach ($items as $item) {

        $part_id = (int) ($item['part_id'] ?? 0);
        $from_godown = trim($item['from_godown'] ?? '');
        $part_name = trim($item['part_name'] ?? '');
        $part_no = trim($item['part_no'] ?? '');
        $qty = (float) ($item['qty'] ?? 0);
        $uom = trim($item['uom'] ?? '');
        $gst = trim((string) ($item['gst'] ?? '0'));
        $price = (float) ($item['price'] ?? 0);
        $discount = (float) ($item['discount'] ?? 0);
        $hsn = trim($item['hsn'] ?? '');

        if ($part_id <= 0 || $qty <= 0 || $from_godown == '') {
            throw new Exception("Invalid part ID, quantity, or from godown found.");
        }

        $item_smtp->bind_param( "iiisiddsi", $quotation_id, $part_id, $qty, $uom, $gst, $price, $discount, $hsn, $from_godown );

        $item_smtp->execute();
    }

    $item_smtp->close();

    // Commit transaction
    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Quotation draft saved successfully.",
        "quotation_id" => $quotation_id,
        "quotation_no" => $quotation_no
    ]);
} catch (Throwable $e) {

    if ($conn->errno === 0 || isset($conn)) {
        $conn->rollback();
    }

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}


?>