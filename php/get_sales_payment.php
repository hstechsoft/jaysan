<?php
//  include 'db_head.php';

//  $oid_arr = ($_GET['oid_arr']);


 
 
// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }


//  $sql = "SELECT concat(
//         '₹', FORMAT(jaysan_payment.amount, 0)
//     ) as amount, DATE_FORMAT(
//         jaysan_payment.payment_date, '%d-%m-%Y %h:%i %p'
//     ) as date_f, jaysan_payment.sts, sales_order_form.order_no,jaysan_payment.ref_no,jaysan_payment.utr_no,'payment' as pay_sts 
// from jaysan_payment
//     inner JOIN sales_order_form on jaysan_payment.oid = sales_order_form.oid
// WHERE
//     jaysan_payment.sts = 'approved'
//     and sales_order_form.order_no in ($oid_arr)

//     UNION ALL


// SELECT concat(
//         '₹', FORMAT(sale_payment_advance.amount, 0)
//     ) as amount, DATE_FORMAT(
//         sale_payment_advance.dated, '%d-%m-%Y %h:%i %p'
//     ) as date_f, concat('advance taken from - ', sf1.order_no) as sts, sales_order_form.order_no,jaysan_payment.ref_no,jaysan_payment.utr_no,'advance' as pay_sts
// from sale_payment_advance 
//     inner JOIN sales_order_form on sale_payment_advance.oid = sales_order_form.oid and advance_ref_id > 0
//     inner join sale_payment_advance s1 on sale_payment_advance.advance_ref_id = s1.advance_id
//       inner join jaysan_payment on s1.payment_id = jaysan_payment.payment_id
//     inner join sales_order_form sf1 on s1.oid = sf1.oid 
  
// WHERE
   
//      sales_order_form.order_no in ($oid_arr)";

// $result = $conn->query($sql);

// if ($result->num_rows > 0) {
//     $rows = array();
//     while($r = mysqli_fetch_assoc($result)) {
//         $rows[] = $r;
//     }
//     print json_encode($rows);
// } else {
//   echo "0 result";
// }
// $conn->close();


include 'db_head.php';

header('Content-Type: application/json');

try {

    // Convert GET values into integer ID arrays
    function getIdArray($value) {

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                $value = $decoded;
            } else {
                $value = explode(',', $value);
            }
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

    // Execute query with dynamic IN placeholders
    function getPaymentRows($conn, $sql, $ids) {

        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $sql = str_replace('{IDS}', $placeholders, $sql);

        $stmt = $conn->prepare($sql);

        $types = str_repeat('i', count($ids));

        $params = array_merge([$types], $ids);
        $references = [];

        foreach ($params as $key => &$value) {
            $references[$key] = &$value;
        }

        call_user_func_array(
            [$stmt, 'bind_param'],
            $references
        );

        $stmt->execute();

        $result = $stmt->get_result();

        $rows = [];

        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        $stmt->close();

        return $rows;
    }

    // Receive selected IDs
    $oid_arr = getIdArray($_GET['oid_arr'] ?? []);
    $qid_arr = getIdArray($_GET['qid_arr'] ?? []);

    if (empty($oid_arr) && empty($qid_arr)) {
        throw new Exception("Please select at least one Sales Order or Quotation.");
    }

    $rows = [];

    /*
    |--------------------------------------------------------------------------
    | 1. SALES ORDER - DIRECT PAYMENTS
    |--------------------------------------------------------------------------
    */

    if (!empty($oid_arr)) {

        $sql = "
            SELECT
                CONCAT('₹', FORMAT(jp.amount, 0)) AS amount,

                DATE_FORMAT(
                    jp.payment_date,
                    '%d-%m-%Y %h:%i %p'
                ) AS date_f,

                jp.sts,

                sof.order_no,

                jp.ref_no,
                jp.utr_no,

                'payment' AS pay_sts

            FROM jaysan_payment jp

            INNER JOIN sales_order_form sof
                ON jp.oid = sof.oid

            WHERE jp.sts = 'approved'
              AND sof.oid IN ({IDS})
        ";

        $rows = array_merge(
            $rows,
            getPaymentRows($conn, $sql, $oid_arr)
        );


        /*
        |--------------------------------------------------------------------------
        | 2. SALES ORDER - ADVANCE PAYMENTS USED
        |--------------------------------------------------------------------------
        */

        $sql = "
            SELECT
                CONCAT('₹', FORMAT(spa.amount, 0)) AS amount,

                DATE_FORMAT(
                    spa.dated,
                    '%d-%m-%Y %h:%i %p'
                ) AS date_f,

                 CONCAT(
                    'Advance taken from - ',
                    COALESCE(q1.quotation_no, sf1.order_no)
                ) AS sts,

                sof.order_no,

                jp.ref_no,
                jp.utr_no,

                'advance' AS pay_sts

            FROM sale_payment_advance spa

            INNER JOIN sales_order_form sof
                ON spa.oid = sof.oid

            INNER JOIN sale_payment_advance s1
                ON spa.advance_ref_id = s1.advance_id

            INNER JOIN jaysan_payment jp
                ON s1.payment_id = jp.payment_id

            LEFT JOIN sales_order_form sf1
                ON s1.oid = sf1.oid

            LEFT JOIN quotation q1
                ON s1.qid = q1.quotation_id

            WHERE spa.advance_ref_id > 0
              AND jp.sts = 'approved'
              AND sof.oid IN ({IDS})
        ";

        $rows = array_merge(
            $rows,
            getPaymentRows($conn, $sql, $oid_arr)
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 3. QUOTATION - DIRECT PAYMENTS
    |--------------------------------------------------------------------------
    */

    if (!empty($qid_arr)) {

        $sql = "
            SELECT
                CONCAT('₹', FORMAT(jp.amount, 0)) AS amount,

                DATE_FORMAT(
                    jp.payment_date,
                    '%d-%m-%Y %h:%i %p'
                ) AS date_f,

                jp.sts,

                q.quotation_no AS order_no,

                jp.ref_no,
                jp.utr_no,

                'payment' AS pay_sts

            FROM jaysan_payment jp

            INNER JOIN quotation q
                ON jp.qid = q.quotation_id

            WHERE jp.sts = 'approved'
              AND q.quotation_id IN ({IDS})
        ";

        $rows = array_merge(
            $rows,
            getPaymentRows($conn, $sql, $qid_arr)
        );


        /*
        |--------------------------------------------------------------------------
        | 4. QUOTATION - ADVANCE PAYMENTS USED
        |--------------------------------------------------------------------------
        */

        $sql = "
            SELECT
                CONCAT('₹', FORMAT(spa.amount, 0)) AS amount,

                DATE_FORMAT(
                    spa.dated,
                    '%d-%m-%Y %h:%i %p'
                ) AS date_f,

                CONCAT(
                    'Advance taken from - ',
                    COALESCE(q1.quotation_no, sf1.order_no)
                ) AS sts,

                q.quotation_no AS order_no,

                jp.ref_no,
                jp.utr_no,

                'advance' AS pay_sts

            FROM sale_payment_advance spa

            INNER JOIN quotation q
                ON spa.qid = q.quotation_id

            INNER JOIN sale_payment_advance s1
                ON spa.advance_ref_id = s1.advance_id

            INNER JOIN jaysan_payment jp
                ON s1.payment_id = jp.payment_id

            LEFT JOIN quotation q1
                ON s1.qid = q1.quotation_id

            LEFT JOIN sales_order_form sf1
                ON s1.oid = sf1.oid

            WHERE spa.advance_ref_id > 0
              AND jp.sts = 'approved'
              AND q.quotation_id IN ({IDS})
        ";

        $rows = array_merge(
            $rows,
            getPaymentRows($conn, $sql, $qid_arr)
        );
    }

    echo json_encode($rows);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);

}

$conn->close();


 ?>


