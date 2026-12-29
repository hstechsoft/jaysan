<?php
 include 'db_head.php';



 $utr_no = test_input($_GET['utr_no']);
  $oid = test_input($_GET['oid']);
  $qid = test_input($_GET['qid']);
    $payment_id = test_input($_GET['payment_id']);

  

function test_input($data) {
$data = trim($data);
$data = stripslashes($data);
$data = htmlspecialchars($data);
$data = "'".$data."'";
return $data;
}






$sql = "SELECT if($payment_id = payment_id,'ok','no') as  sts  FROM `jaysan_payment` WHERE utr_no = $utr_no AND oid = $oid AND qid = $qid";


$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $rows = array();
    while($r = mysqli_fetch_assoc($result)) {
        echo $r["sts"];
    }
    
} else {
  echo "0 result";
}
$conn->close();



// include 'db_head.php';

// $utr_no = test_input($_GET['utr_no']);
// $oid = test_input($_GET['oid']);
// $qid = test_input($_GET['qid']);
// $payment_id = test_input($_GET['payment_id']);

// function test_input($data) {
//     $data = trim($data);
//     $data = stripslashes($data);
//     $data = htmlspecialchars($data);
//     $data = "'" . $data . "'";
//     return $data;
// }

// $sql = "SELECT IF($payment_id = payment_id,'ok','no') AS sts
//         FROM `jaysan_payment`
//         WHERE utr_no = $utr_no
//         AND oid = $oid
//         AND qid = $qid";

// $result = $conn->query($sql);

// if ($result->num_rows > 0) {

//     $rows = array();

//     while ($r = mysqli_fetch_assoc($result)) {

//         echo $r["sts"];

//         // ==========================================
//         // CHECK QUOTATION PAYMENT
//         // ==========================================

//         if ($r["sts"] == "ok" && !empty($_GET['qid'])) {

//             // Check whether payment is approved
//             $payment_check = $conn->query("
//                 SELECT sts
//                 FROM jaysan_payment
//                 WHERE payment_id = $payment_id
//             ");

//             $payment_data = $payment_check->fetch_assoc();

//             if ($payment_data && $payment_data['sts'] == 'approved') {

//                 // Get quotation total amount
//                 $quotation_result = $conn->query("
//                     SELECT total_amount
//                     FROM quotation
//                     WHERE quotation_id = $qid
//                 ");

//                 $quotation = $quotation_result->fetch_assoc();

//                 if ($quotation) {

//                     $total_amount = (float)$quotation['total_amount'];

//                     // Get approved direct payments
//                     $paid_result = $conn->query("
//                         SELECT COALESCE(SUM(amount), 0) AS total_paid
//                         FROM jaysan_payment
//                         WHERE qid = $qid
//                         AND sts = 'approved'
//                     ");

//                     $paid_data = $paid_result->fetch_assoc();

//                     $total_paid = (float)$paid_data['total_paid'];

//                     // Get approved advances used
//                     $advance_result = $conn->query("
//                         SELECT COALESCE(SUM(spa.amount), 0) AS advance_used

//                         FROM sale_payment_advance spa

//                         INNER JOIN sale_payment_advance source
//                             ON spa.advance_ref_id = source.advance_id

//                         INNER JOIN jaysan_payment jp
//                             ON source.payment_id = jp.payment_id

//                         WHERE spa.qid = $qid
//                         AND spa.advance_ref_id IS NOT NULL
//                         AND jp.sts = 'approved'
//                     ");

//                     $advance_data = $advance_result->fetch_assoc();

//                     $advance_used = (float)$advance_data['advance_used'];

//                     // Calculate total received
//                     $total_received = $total_paid + $advance_used;

//                     // Full payment received
//                     if ($total_received >= $total_amount) {

//                         $conn->query("
//                             UPDATE quotation
//                             SET section_status = 'ready',
//                                 workflow_status = 'delivery_pending',
//                                 current_approval_level = 'dispatch_process'
//                             WHERE quotation_id = $qid
//                         ");
//                     }
//                 }
//             }
//         }
//     }

// } else {

//     echo "0 result";
// }

// $conn->close();


?>



