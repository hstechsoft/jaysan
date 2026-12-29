<?php
 include 'db_head.php';

//  $emp_id = test_input($_GET['emp_id']);
//  $payment_id = test_input($_GET['payment_id']);
// $pay_date = test_input($_GET['pay_date']);
// $pay_sts = test_input($_GET['pay_sts']);

 
 
// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }



// // check payment is not approved
// $sql_check = "SELECT * FROM jaysan_payment WHERE payment_id = $payment_id and sts = 'approved'";
// $result_check = $conn->query($sql_check);
// if ($result_check->num_rows > 0) {
//   http_response_code(400);
//   echo "payment approved no modify allowed";
//   $conn->close();
//   exit();
// }

// // delete all advance deposite linked to this payment



// $sql = "SET time_zone = '+05:30';"; 
// $sql .= "UPDATE jaysan_payment SET payment_date = $pay_date,  jaysan_payment.sts = $pay_sts ,jaysan_payment.approved_by = $emp_id, jaysan_payment.approved_date = current_timestamp  WHERE jaysan_payment.payment_id = $payment_id AND jaysan_payment.payment_id = $payment_id";




// if ($conn->multi_query($sql)) {
//   // Process the first result set (e.g., time zone set)
//   do {
//       // Empty the result set
//       if ($result = $conn->store_result()) {
//           // Process results here if needed
//           $result->free();
//       }
//   } while ($conn->next_result());
 
// } else {
//   echo "Error: " . $sql . "<br>" . $conn->error;
// }
// $aff_row = 0;
// $oid = 0;
// $order_no = 0;
// $sql_last_pay = "UPDATE sales_order_form  SET first_payment_date = $pay_date WHERE 
//     (
//         (sales_order_form.first_payment_date > $pay_date 
//         AND sales_order_form.first_payment_date != '0000-00-00 00:00:00') 
//         OR sales_order_form.first_payment_date = '0000-00-00 00:00:00'
//     ) 
//     AND sales_order_form.oid = (SELECT oid FROM jaysan_payment WHERE payment_id = $payment_id LIMIT 1);";


  
// if ($conn->query($sql_last_pay) === TRUE) {
//   $aff_row = $conn->affected_rows;
// echo "ok";
// } else {
//   echo "Error: " . $sql_last_pay . "<br>" . $conn->error;
// }

// end of update jaysan payment process old


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

header('Content-Type: text/plain');

try {

    // --------------------------------------------------
    // 1. GET INPUT VALUES
    // --------------------------------------------------

    $emp_id = intval($_GET['emp_id'] ?? 0);
    $payment_id = intval($_GET['payment_id'] ?? 0);

    $pay_date = trim($_GET['pay_date'] ?? '');
    $pay_sts = trim($_GET['pay_sts'] ?? '');

    if (
        $emp_id <= 0 ||
        $payment_id <= 0 ||
        $pay_date === '' ||
        $pay_sts === ''
    ) {
        throw new Exception("Required payment details are missing.");
    }


    // --------------------------------------------------
    // 2. START TRANSACTION
    // --------------------------------------------------

    $conn->begin_transaction();

    $conn->query("SET time_zone = '+05:30'");


    // --------------------------------------------------
    // 3. GET PAYMENT DETAILS AND LOCK PAYMENT ROW
    // --------------------------------------------------

    $stmt = $conn->prepare("
        SELECT
            payment_id,
            amount,
            oid,
            qid,
            sts

        FROM jaysan_payment

        WHERE payment_id = ?

        FOR UPDATE
    ");

    $stmt->bind_param("i", $payment_id);
    $stmt->execute();

    $payment_result = $stmt->get_result();

    $payment_data = $payment_result->fetch_assoc();

    $stmt->close();

    if (!$payment_data) {
        throw new Exception("Payment record not found.");
    }


    // --------------------------------------------------
    // 4. CHECK PAYMENT ALREADY APPROVED
    // --------------------------------------------------

    if ($payment_data['sts'] === 'approved') {

        throw new Exception("Payment approved no modify allowed.");

    }


    // Get Sales Order and Quotation IDs
    $oid = intval($payment_data['oid'] ?? 0);
    $qid = intval($payment_data['qid'] ?? 0);


    // --------------------------------------------------
    // 5. UPDATE PAYMENT
    // --------------------------------------------------

    $stmt = $conn->prepare("
        UPDATE jaysan_payment

        SET
            payment_date = ?,
            sts = ?,
            approved_by = ?,
            approved_date = CURRENT_TIMESTAMP

        WHERE payment_id = ?
    ");

    $stmt->bind_param(
        "ssii",
        $pay_date,
        $pay_sts,
        $emp_id,
        $payment_id
    );

    $stmt->execute();

    $stmt->close();


    // --------------------------------------------------
    // 6. UPDATE SALES ORDER FIRST PAYMENT DATE
    // --------------------------------------------------

    if ($oid > 0) {

        $stmt = $conn->prepare("
            UPDATE sales_order_form

            SET first_payment_date = ?

            WHERE
                (
                    (
                        first_payment_date > ?
                        AND first_payment_date != '0000-00-00 00:00:00'
                    )
                    OR first_payment_date = '0000-00-00 00:00:00'
                )
                AND oid = ?
        ");

        $stmt->bind_param(
            "ssi",
            $pay_date,
            $pay_date,
            $oid
        );

        $stmt->execute();

        $stmt->close();

    }


    // --------------------------------------------------
    // 7. CHECK QUOTATION PAYMENT
    // --------------------------------------------------

    if ($qid > 0 && $pay_sts === 'approved') {


        // ----------------------------------------------
        // A. GET QUOTATION TOTAL AMOUNT
        // ----------------------------------------------

        $stmt = $conn->prepare("
            SELECT total_amount

            FROM quotation

            WHERE quotation_id = ?

            FOR UPDATE
        ");

        $stmt->bind_param("i", $qid);
        $stmt->execute();

        $quotation_result = $stmt->get_result();

        $quotation = $quotation_result->fetch_assoc();

        $stmt->close();


        if ($quotation) {

            $total_amount = (float)$quotation['total_amount'];


            // ------------------------------------------
            // B. GET APPROVED DIRECT PAYMENTS
            // ------------------------------------------

            $stmt = $conn->prepare("
                SELECT COALESCE(SUM(amount), 0) AS total_paid

                FROM jaysan_payment

                WHERE qid = ?
                  AND sts = 'approved'
            ");

            $stmt->bind_param("i", $qid);
            $stmt->execute();

            $paid_result = $stmt->get_result();

            $paid_data = $paid_result->fetch_assoc();

            $stmt->close();

            $total_paid = (float)$paid_data['total_paid'];


            // ------------------------------------------
            // C. GET APPROVED ADVANCES USED
            // ------------------------------------------

            $stmt = $conn->prepare("
                SELECT
                    COALESCE(SUM(spa.amount), 0) AS advance_used

                FROM sale_payment_advance spa

                INNER JOIN sale_payment_advance source
                    ON spa.advance_ref_id = source.advance_id

                INNER JOIN jaysan_payment jp
                    ON source.payment_id = jp.payment_id

                WHERE spa.qid = ?
                  AND spa.advance_ref_id IS NOT NULL
                  AND jp.sts = 'approved'
            ");

            $stmt->bind_param("i", $qid);
            $stmt->execute();

            $advance_result = $stmt->get_result();

            $advance_data = $advance_result->fetch_assoc();

            $stmt->close();

            $advance_used = (float)$advance_data['advance_used'];


            // ------------------------------------------
            // D. CALCULATE TOTAL RECEIVED
            // ------------------------------------------

            $total_received = $total_paid + $advance_used;


            // ------------------------------------------
            // E. CHECK FULL PAYMENT
            // ------------------------------------------

            if ($total_received >= 1) {

                $stmt = $conn->prepare("
                    UPDATE quotation

                    SET
                        payment_status = 'approved'

                    WHERE quotation_id = ? AND payment_status != 'approved'
                ");

                $stmt->bind_param("i", $qid);

                $stmt->execute();

                $stmt->close();

            }

        }

    }


    // --------------------------------------------------
    // 8. COMMIT TRANSACTION
    // --------------------------------------------------

    $conn->commit();

    echo "ok";


} catch (Throwable $e) {

    if ($conn->errno === 0) {
        // Transaction may already have been committed.
    }

    try {
        $conn->rollback();
    } catch (Throwable $rollbackError) {
        // Ignore rollback errors.
    }

    http_response_code(400);

    echo $e->getMessage();

}

$conn->close();




 
// echo  'chage - '.$aff_row .PHP_EOL;


// if($aff_row > 0)
// {

//   $sql_get_oid = "SELECT jaysan_payment.oid from jaysan_payment WHERE jaysan_payment.payment_id = $payment_id";

      
//   $result = $conn->query($sql_get_oid);
  
//   if ($result->num_rows > 0) {
//     // output data of each row
//     while($row = $result->fetch_assoc()) {
//       $oid = $row["oid"];
//       echo 'change order id - '. $oid.PHP_EOL;
//     }
//   } else {
    
//   }


//   $sql_get_ono = "SELECT min(sales_order_form.order_no) as order_no FROM `sales_order_form` WHERE sales_order_form.first_payment_date > $pay_date and sales_order_form.approve_sts = 0 and ifnull(sales_order_form.order_no > (SELECT max(sales_order_form.order_no) from sales_order_form WHERE sales_order_form.approve_sts != 0),1) ";

      
//   $result = $conn->query($sql_get_ono);
  
//   if ($result->num_rows > 0) {
//     // output data of each row
//     while($row = $result->fetch_assoc()) {
//       echo "order no".$row["order_no"].PHP_EOL;
//       $order_no = $row["order_no"];
//     }
//   } else {
    
//   }
  
// //    $sql_update_ono = "update sales_order_form set sales_order_form.order_no = sales_order_form.order_no + 1 WHERE sales_order_form.first_payment_date > $pay_date  and sales_order_form.approve_sts = 0 and sales_order_form.order_no >  (SELECT max(sales_order_form.order_no) from sales_order_form WHERE sales_order_form.approve_sts != 0)";



// // if ($conn->query($sql_update_ono) === TRUE) {


// // } else {
// // echo "Error: " . $sql_update_ono . "<br>" . $conn->error;
// // }

// // $sql_update_sales_form = "update sales_order_form set sales_order_form.order_no = $order_no WHERE sales_order_form.oid = $oid ";



// // if ($conn->query($sql_update_sales_form) === TRUE) {


// // } else {
// // echo "Error: " . $sql_update_sales_form . "<br>" . $conn->error;
// // }

// }

// echo "ok";

 ?>


