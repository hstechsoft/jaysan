<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

 include 'db_head.php';

 $order_category = test_input($_GET['order_category']);
$product_id = test_input($_GET['product_id']);
$customer_id = test_input($_GET['customer_id']);
$customer_name = test_input($_GET['customer_name']);
$customer_phone = test_input($_GET['customer_phone']);
$pincode = test_input($_GET['pincode']);
$order_type = test_input($_GET['order_type']);
$oe_supply = test_input($_GET['oe_supply']);
$commitment_date = test_input($_GET['commitment_date']);
$nex_payment_date = test_input($_GET['nex_payment_date']);
$delivery_addr = test_input($_GET['delivery_addr']);
$required_qty = test_input($_GET['required_qty']);
$color_choice = test_input($_GET['color_choice']);
$color_choice_des = test_input($_GET['color_choice_des']);
$chasis_choice = test_input($_GET['chasis_choice']);
$chasis_choice_des = test_input($_GET['chasis_choice_des']);
$any_other_spec = test_input($_GET['any_other_spec']);
$loading_type = test_input($_GET['loading_type']);
$emp_id = test_input($_GET['emp_id']);
$total_payment = test_input($_GET['total_payment']);

$order_no = 0;
$production_untill = test_input($_GET['production_untill']);


$productDetails = ($_GET['productDetails']);
$paymentDetails = isset($_GET['paymentDetails']) ? $_GET['paymentDetails'] : 0;
$paymentadvanceDetails = isset($_GET['paymentadvanceDetails']) ? $_GET['paymentadvanceDetails'] : 0;
$sparesDetails = isset($_GET['sparesDetails']) ? $_GET['sparesDetails'] : 0;

 
function test_input($data) {
$data = trim($data);
$data = stripslashes($data);
$data = htmlspecialchars($data);
$data = "'".$data."'";
return $data;
}

$total_received = 0;
$total_product_price = 0;
$total_spares_amount = 0;


if($paymentDetails != 0)
    foreach ($paymentDetails as $payment)
    {
      
      $amount = $payment['amount'];
      $total_received += $amount;
     
    }

    if($paymentadvanceDetails != 0)
      foreach ($paymentadvanceDetails as $payment)
    {
if($payment['advance_id']>0)
{
 
      $amount = $payment['amount'];
      $total_received += $amount;
    
}
    }

 foreach ($productDetails as $product)
    {
      $price = $product['price']; 
      $qty = $product['qty']; 
      $total_product_price += ($price * $qty);
    }
    if($sparesDetails != 0)
    foreach ($sparesDetails as $spare)
    {
      $amount = $spare['amount'];
      $total_spares_amount += $amount;
    }

    $total_debit = $total_product_price + $total_spares_amount;
   
    if($total_received > $total_debit)
    {


       if($paymentadvanceDetails != 0)
         foreach ($paymentadvanceDetails as $payment)
    {
if($payment['advance_id']>0)
{
      http_response_code(422);

        echo "Advance already available do not pay from advance.";
  $conn->close();         

      exit();
}
    }
        


    }

    

try
{
  $conn->begin_transaction();
// insert customer if customer_id is 0
if($customer_id == "'0'"){
  $sql_insert_customer = "INSERT  INTO customer (cus_name,cus_phone ,cus_address,pincode) VALUES($customer_name,$customer_phone,$delivery_addr,$pincode) ON DUPLICATE KEY UPDATE cus_id = LAST_INSERT_ID(cus_id)";
  if ($conn->query($sql_insert_customer) === TRUE) {
    $customer_id = $conn->insert_id;
  } else {
   throw new Exception("Error: " . $sql_insert_customer . "<br>" . $conn->error);
  }
}

// update address and pincode
$sql_update_customer = "UPDATE customer SET cus_address = $delivery_addr, pincode = $pincode WHERE cus_id = $customer_id";
if ($conn->query($sql_update_customer) === TRUE) {
} else {
  throw new Exception("Error: " . $sql_update_customer . "<br>" . $conn->error);
} 
// if order_category is 'Sales' or 'Requirement' then get the last order_no and increment it by 1
// else set order_no to 1
if($order_category == "'Sales'")
{

  $get_sales_order_no = "SELECT order_no FROM sales_order_form WHERE order_category = 'Sales' ORDER BY order_no DESC LIMIT 1";
  $result = $conn->query($get_sales_order_no);
  if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
      $order_no = $row["order_no"];
    }
  } else {
    $order_no = 0;
  }
  $order_no = $order_no + 1;
}
else if($order_category == "'Requirement'")
{
  $get_req_order_no = "SELECT order_no FROM sales_order_form WHERE order_category = 'Requirement' ORDER BY order_no DESC LIMIT 1";
  $result = $conn->query($get_req_order_no);
  if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
      $order_no = $row["order_no"];
    }
  } else {
    $order_no = 0;
  }
  $order_no = $order_no + 1;

}

$sql = "SET time_zone = '+05:30';"; // First query to set the time zone
$sql .= "INSERT INTO sales_order_form (order_category, product_id, customer_id, order_type, oe_supply, commitment_date, required_qty, color_choice, color_choice_des, chasis_choice, chasis_choice_des, any_other_spec, loading_type, emp_id, pincode, delivery_addr, order_no, total_payment, production_untill,nex_payment_date) 
         VALUES ($order_category, $product_id, $customer_id, $order_type, $oe_supply, $commitment_date, $required_qty, $color_choice, $color_choice_des, $chasis_choice, $chasis_choice_des, $any_other_spec, $loading_type, $emp_id, $pincode, $delivery_addr, $order_no, $total_payment, $production_untill,$nex_payment_date)";

if ($conn->multi_query($sql)) {
    // Process the first result set (e.g., time zone set)
    do {
        // Empty the result set
        if ($result = $conn->store_result()) {
            // Process results here if needed
            $result->free();
        }
    } while ($conn->next_result());

    // Now insert the payment data
    $oid = $conn->insert_id;  // Get the ID of the inserted sales order
//  insert payment details 
$payment_id = null;
$remaining_product_price = $total_product_price+$total_spares_amount;
if($paymentDetails != 0)
    foreach ($paymentDetails as $payment)
    {
      $ref_no = $payment['ref_no'];
      $amount = $payment['amount'];
      $payment_date = $payment['payment_date'];
        $utr_no = $payment['utr_no'];
        $bank_id = $payment['bank_id'];
        // $advance_deposite = $payment['advance_deposite'];
    // get admin role employee firebase_uid and send fcm notification to admin about new order

    $sql_get_admin_firebase_uid = "SELECT firebase_uid FROM employee WHERE emp_role = 'admin'";
    $result = $conn->query($sql_get_admin_firebase_uid);
    $admin_firebase_uids = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $admin_firebase_uids[] = $row["firebase_uid"];
        }
    }

    // get employee firebase_uid and send fcm notification to employee about new order
    $sql_get_employee_firebase_uid = "SELECT firebase_uid FROM employee WHERE emp_id = $emp_id";
    $result = $conn->query($sql_get_employee_firebase_uid);
    $employee_firebase_uid = null;
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $employee_firebase_uid = $row["firebase_uid"];
        }
    }

 require_once  __DIR__ . '/send_fcm.php';
    $title = "Payment Approval: $order_no";
    $body = "A payment of amount $amount has been made for order number $order_no. Please review and approve the payment.";
    $url = "https://jaysan.cloud/sales_payment_approval.html";
  
      $sql_insert_payment = "INSERT INTO jaysan_payment ( amount, payment_date, oid, ref_no, sts,utr_no, bank_id) VALUES ( '$amount','$payment_date','$oid', '$ref_no', 'not_approve','$utr_no', '$bank_id');";

      if ($conn->query($sql_insert_payment) === TRUE) {
          $payment_id = $conn->insert_id;
  send_fcm($admin_firebase_uids, $title, $body, $url);
   
  //      if($advance_deposite > 0)
  //      {
  //  $sql_insert_advance_deposite = "INSERT INTO sale_payment_advance (payment_id,amount,oid,cus_id,advance_ref_id) VALUES ($payment_id,$advance_deposite,$oid,$customer_id,null)";

  //     if ($conn->query($sql_insert_advance_deposite) === TRUE) {
          
  //     } else {
  //         echo "Error: " . $sql_insert_advance_deposite . "<br>" . $conn->error;
  //     }
  //      }

  $remain_advance = $amount - $remaining_product_price;
  if($remain_advance > 0)
  {
    // insert into sale_payment_advance
    $sql_insert_advance = "INSERT INTO sale_payment_advance (payment_id,amount,oid,cus_id,advance_ref_id,emp_id,dated) VALUES ($payment_id,$remain_advance,$oid,$customer_id,null,$emp_id,NOW())";

      if ($conn->query($sql_insert_advance) === TRUE) {
          
      } else {
        throw new Exception("Error: " . $sql_insert_advance . "<br>" . $conn->error);
      }

  }
$remaining_product_price = $amount >= $remaining_product_price ? 0 : $remaining_product_price - $amount;



      } else {
          throw new Exception("Error: " . $sql_insert_payment . "<br>" . $conn->error);
      }
    }

    if($paymentadvanceDetails != 0)
    foreach ($paymentadvanceDetails as $payment)
    {
     
   
$amount = test_input($payment['amount']);
if($payment['advance_id'] > 0 )
  {
$advance_ref_id = sql_nullable($payment['advance_id']);

$payment_id_advance = "NULL";
if($advance_ref_id == "NULL")
$payment_id_advance = $payment_id;



  
      $sql_insert_advance = "INSERT INTO sale_payment_advance (payment_id,amount,oid,cus_id,advance_ref_id,emp_id,dated) VALUES ($payment_id_advance,$amount,$oid,$customer_id,$advance_ref_id,$emp_id,NOW())";

      if ($conn->query($sql_insert_advance) === TRUE) {
          
      } else {
          throw new Exception("Error: " . $sql_insert_advance . "<br>" . $conn->error);
      }
  }

    }


    if($sparesDetails != 0)
foreach ($sparesDetails as $spare)
    {
      $qno = $spare['qno'];
      $remark = $spare['remark'];
      $amount = $spare['amount'];

  
  
      $sql_insert_spares = "INSERT INTO sale_order_spares ( oid,qno,remark,amount,dcf_no) VALUES ( '$oid','$qno','$remark','$amount',NULL);";

      if ($conn->query($sql_insert_spares) === TRUE) {
          
      } else {
          throw new Exception("Error: " . $sql_insert_spares . "<br>" . $conn->error);
      }
    }



    foreach ($productDetails as $product)
    {
      $type = $product['type'];
      $model = $product['model'];
      $subtype = $product['subtype'];
      $qty = $product['qty']; 
      $price = $product['price']; 
       $billing_amount = $product['billing_amount']; 
      // comma separated list of subtype_details ids
      $subtype_details = $product['subtype_details'];
  // convert comma separated list to array
      $subtype_details = explode(',', $subtype_details);

      $sql_insert_subtype = "INSERT INTO sales_order_product (oid, type_id, model_id, sub_type, required_qty,price,billing_amount) VALUES ( '$oid', '$type', '$model', '$subtype', '$qty','$price','$billing_amount');";

      if ($conn->query($sql_insert_subtype) === TRUE) {
          // get the last inserted opid and insert into sales_order_subtype table
          $last_opid = $conn->insert_id;
     foreach ($subtype_details as $subtype_id) {
        $sql_insert_subtype_details = "INSERT INTO sales_order_subtype (opid, msid) VALUES ('$last_opid', '$subtype_id');";
        if ($conn->query($sql_insert_subtype_details) === TRUE) {
            // Successfully inserted subtype details
        } else {
            throw new Exception("Error: " . $sql_insert_subtype_details . "<br>" . $conn->error);
        }
     }
      } else {
          throw new Exception("Error: " . $sql_insert_subtype . "<br>" . $conn->error);
      }
    }
  //   foreach ($sub_type_id as $stid)
  //   {
  //     $sql_insert_subtype = "INSERT INTO  sales_order_subtype (msid, oid) VALUES('$stid', '$oid')";

  //   if ($conn->query($sql_insert_subtype) === TRUE) {
        
  //   } else {
  //       echo "Error: " . $sql_insert_subtype . "<br>" . $conn->error;
  //   }
  // }

  // send notificaton for new sales order
  // get uid for admin,marketing manager,production manager
  $sql_get_admin_firebase_uid = "SELECT firebase_uid FROM employee WHERE emp_role = 'admin' OR emp_role = 'marketing_head' OR emp_role = 'production head'";
    $result = $conn->query($sql_get_admin_firebase_uid);
    $admin_firebase_uids = [];
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $admin_firebase_uids[] = $row["firebase_uid"];
        }
    }


    // get order no employee customer details
$sql_order_details = "SELECT order_no, cus_name,date_time_only(dated) as dated,emp_name FROM sales_order_info_view WHERE oid = $oid";
$result_order_details = $conn->query($sql_order_details);
if ($result_order_details->num_rows > 0) {
    $row_order_details = $result_order_details->fetch_assoc();
   $order_no = $row_order_details['order_no'];
   $cus_name = $row_order_details['cus_name'];
   $dated = $row_order_details['dated'];
   $emp_name = $row_order_details['emp_name'];
} else {
    echo "Error: Order details not found for oid $oid";
    exit();
}

 require_once  __DIR__ . '/send_fcm.php';
    $title = "New Sales Order Created";
    // Notification body for FCM add emp,customer,order no dated
    $body = "A new sales order with order number $order_no has been created by $emp_name for customer $cus_name on $dated.";
    $url = "https://jaysan.cloud/sales_order_report.html";
send_fcm($admin_firebase_uids, $title, $body, $url);
  

$conn->commit();
  echo "ok";
} else {
    throw new Exception("Error: " . $sql . "<br>" . $conn->error);
}

}
catch(Exception $e)
{
  $conn->rollback();
  echo "Error: " . $e->getMessage();
}

$conn->close();

 ?>


