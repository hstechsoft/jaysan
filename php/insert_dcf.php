<?php
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
//  include 'db_head.php';

//  $consignee = test_input($_POST['consignee']);
// $con_gst = test_input($_POST['con_gst']);
// $con_con = test_input($_POST['con_con']);
// $trans_mode = test_input($_POST['trans_mode']);
// $trans_ref = test_input($_POST['trans_ref']);
// $dcf_by = test_input($_POST['dcf_by']);
// $ass_arr = ($_POST['ass_arr']);
// $spares_arr = ($_POST['spares_arr']);
// $dcf_report = ($_POST['dcf_report']);
// $narration =  test_input($_POST['narration']);
// $delivery_from = test_input($_POST['delivery_from']);




 
// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }

// $dcf_id = 0;

// $sql = "SET time_zone = '+05:30';"; // First query to set the time zone
// $sql .= "INSERT INTO dcf ( consignee,con_gst,con_con,trans_mode,trans_ref,dcf_by,sts,dcf_report,dcf_narration,delivery_from) VALUES ($consignee,$con_gst,$con_con,$trans_mode,$trans_ref,$dcf_by,'create','$dcf_report',$narration,$delivery_from)";

// if ($conn->multi_query($sql)) {
//     // Process the first result set (e.g., time zone set)
//     do {
//         // Empty the result set
//         if ($result = $conn->store_result()) {
//             // Process results here if needed
//             $result->free();
//         }
//     } while ($conn->next_result());

//     // Now insert the payment data
//     $dcf_id = $conn->insert_id;  // Get the ID of the inserted sales order


//      $sql = "UPDATE assign_product SET  assign_product.dcf_id =    $dcf_id  WHERE assign_product.ass_id in ($ass_arr)";

//     // $sql = "UPDATE assign_product SET  assign_product.dcf_id =   0  WHERE assign_product.ass_id in ($ass_arr)";
  
//   if ($conn->query($sql) === TRUE) {
  
//   } else {
//     echo "Error: " . $sql . "<br>" . $conn->error;
//   }

//   // update spares if any
//  $sql = "UPDATE sale_order_spares SET  sale_order_spares.dcf_no =    $dcf_id  WHERE sale_order_spares.spares_id in ($spares_arr)";

//     // $sql = "UPDATE assign_product SET  assign_product.dcf_id =   0  WHERE assign_product.ass_id in ($ass_arr)";
  
//   if ($conn->query($sql) === TRUE) {
   
//   } else {
//     echo "Error: " . $sql . "<br>" . $conn->error;
//   }
//   } else {
//     echo "Error: " . $sql . "<br>" . $conn->error;
// }

// echo $dcf_id;
// $conn->close();


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include 'db_head.php';

header('Content-Type: text/plain');

function getIdArray($value)
{
    if (is_string($value)) {
        $decoded = json_decode($value, true);
        $value = is_array($decoded) ? $decoded : explode(',', $value);
    }

    if (!is_array($value)) {
        return [];
    }

    return array_values(array_unique(array_filter(
        array_map('intval', $value),
        function ($id) {
            return $id > 0;
        }
    )));
}

try {

    $bill_to_id = (int)($_POST['bill_to_id'] ?? 0);
    $consignee_id = (int)($_POST['consignee_id'] ?? 0);
    $consignee = $_POST['consignee'] ?? '';
    $con_gst = $_POST['con_gst'] ?? '';
    $con_con = $_POST['con_con'] ?? '';
    $trans_mode = $_POST['trans_mode'] ?? '';
    $trans_ref = $_POST['trans_ref'] ?? '';
    $dcf_by = (int)($_POST['dcf_by'] ?? 0);

    $ass_arr = getIdArray($_POST['ass_arr'] ?? []);
    $qid_arr = getIdArray($_POST['qid_arr'] ?? []);
    $spares_arr = getIdArray($_POST['spares_arr'] ?? []);

    $dcf_report = $_POST['dcf_report'] ?? '';
    $narration = $_POST['narration'] ?? '';
    $delivery_from = (int)($_POST['delivery_from'] ?? 0);
    $bill_from = (int)($_POST['bill_from'] ?? 0);


    if ($dcf_by <= 0) {
        throw new Exception("Invalid DCF created by employee.");
    }

    if (empty($ass_arr) && empty($qid_arr) && empty($spares_arr)) {
        throw new Exception("No products selected.");
    }

    $conn->begin_transaction();

    $conn->query("SET time_zone = '+05:30'");

    // Insert DCF
    $stmt = $conn->prepare("
        INSERT INTO dcf (
            bill_to_id,
            consignee_id,
            consignee,
            con_gst,
            con_con,
            trans_mode,
            trans_ref,
            dcf_by,
            sts,
            dcf_report,
            dcf_narration,
            bill_from,
            delivery_from
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'create', ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iisssssissii",
        $bill_to_id,
        $consignee_id,
        $consignee,
        $con_gst,
        $con_con,
        $trans_mode,
        $trans_ref,
        $dcf_by,
        $dcf_report,
        $narration,
        $bill_from,
        $delivery_from
    );

    $stmt->execute();

    $dcf_id = $conn->insert_id;

    $stmt->close();

    // Update Sales Order products
    if (!empty($ass_arr)) {

        $placeholders = implode(',', array_fill(0, count($ass_arr), '?'));

        $sql = "
            UPDATE assign_product
            SET dcf_id = ?
            WHERE ass_id IN ($placeholders)
        ";

        $stmt = $conn->prepare($sql);

        $params = array_merge([$dcf_id], $ass_arr);
        $types = 'i' . str_repeat('i', count($ass_arr));
        $references = [];

        foreach ($params as $key => &$value) {
            $references[$key] = &$value;
        }

        array_unshift($references, $types);

        call_user_func_array([$stmt, 'bind_param'], $references);

        $stmt->execute();
        $stmt->close();
    }

    // Update Quotation DCF ID
    if (!empty($qid_arr)) {

        $placeholders = implode(',', array_fill(0, count($qid_arr), '?'));

        $sql = "
            UPDATE quotation
            SET dcf_id = ?, status = 'created', workflow_status = 'dcf_payment_approval_pending', current_approval_level = 'dcf'
            WHERE quotation_id IN ($placeholders)
        ";

        $stmt = $conn->prepare($sql);

        $params = array_merge([$dcf_id], $qid_arr);
        $types = 'i' . str_repeat('i', count($qid_arr));
        $references = [];

        foreach ($params as $key => &$value) {
            $references[$key] = &$value;
        }

        array_unshift($references, $types);

        call_user_func_array([$stmt, 'bind_param'], $references);

        $stmt->execute();
        $stmt->close();
    }

    // Update spares
    if (!empty($spares_arr)) {

        $placeholders = implode(',', array_fill(0, count($spares_arr), '?'));

        $sql = "
            UPDATE sale_order_spares
            SET dcf_no = ?
            WHERE spares_id IN ($placeholders)
        ";

        $stmt = $conn->prepare($sql);

        $params = array_merge([$dcf_id], $spares_arr);
        $types = 'i' . str_repeat('i', count($spares_arr));
        $references = [];

        foreach ($params as $key => &$value) {
            $references[$key] = &$value;
        }

        array_unshift($references, $types);

        call_user_func_array([$stmt, 'bind_param'], $references);

        $stmt->execute();
        $stmt->close();
    }

    $conn->commit();

    echo $dcf_id;

} catch (Throwable $e) {

    if ($conn->errno === 0 || isset($conn)) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            // Ignore rollback errors
        }
    }

    http_response_code(500);

    echo "Error: " . $e->getMessage();
}

$conn->close();


 ?>


