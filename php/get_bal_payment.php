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

// $sql = <<<SQL
// SELECT ifnull((g.paid-g.deliver_amount),0) as balance  from 
// (SELECT ifnull(sum(sop.price),0) as deliver_amount,
// (SELECT ifnull(sum(jp.amount),0) as paid_amount FROM jaysan_payment jp WHERE  jp.sts = 'approved' and jp.oid in (SELECT sof.oid from sales_order_form sof WHERE sof.order_no in ( $oid_arr))) as paid from 
// sales_order_product sop INNER JOIN assign_product ap on sop.opid = ap.opid
//  WHERE sop.oid in (SELECT sof.oid from sales_order_form sof WHERE sof.order_no in ( $oid_arr)) and ap.dcf_id > 0) as g
// SQL;


// //  $sql = "SELECT ifnull((g.paid-g.deliver_amount),0) as balance  from (SELECT ifnull(sum(sop.price),0) as deliver_amount,(SELECT ifnull(sum(jp.amount),0) as paid_amount FROM jaysan_payment jp WHERE jp.oid in (SELECT sof.oid from sales_order_form sof WHERE sof.order_no in ( $oid_arr))) as paid from sales_order_product sop INNER JOIN assign_product ap on sop.opid = ap.opid WHERE sop.oid in (SELECT sof.oid from sales_order_form sof WHERE sof.order_no in ( $oid_arr)) and ap.dcf_id > 0) as g";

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

function getOrderArray($value)
{
    if (is_string($value)) {
        $decoded = json_decode($value, true);
        $value = is_array($decoded) ? $decoded : explode(',', $value);
    }

    if (!is_array($value)) {
        return [];
    }

    return array_values(array_unique(array_filter(
        array_map('trim', $value),
        function ($value) {
            return $value !== '';
        }
    )));
}

function getQuotationIdArray($value)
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

/*
|--------------------------------------------------------------------------
| Execute prepared query and return complete row
|--------------------------------------------------------------------------
*/

function executeBalanceQuery($conn, $sql, $ids, $repeat = 1, $type = 'i')
{
    if (empty($ids)) {
        return [];
    }

    $allIds = [];

    for ($i = 0; $i < $repeat; $i++) {
        $allIds = array_merge($allIds, $ids);
    }

    $types = str_repeat($type, count($allIds));

    $stmt = $conn->prepare($sql);

    $params = array_merge([$types], $allIds);
    $references = [];

    foreach ($params as $key => &$value) {
        $references[$key] = &$value;
    }

    call_user_func_array([$stmt, 'bind_param'], $references);

    $stmt->execute();

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt->close();

    return $row ?: [];
}

try {

    $oid_arr = getOrderArray($_GET['oid_arr'] ?? []);
    $qid_arr = getQuotationIdArray($_GET['qid_arr'] ?? []);

    if (empty($oid_arr) && empty($qid_arr)) {
        throw new Exception("Please select at least one Sales Order or Quotation.");
    }

    $totalBalance = 0;

    /*
    |--------------------------------------------------------------------------
    | SALES ORDER BALANCE
    |--------------------------------------------------------------------------
    */


// if (!empty($oid_arr)) {

//     $placeholders = implode(',', array_fill(0, count($oid_arr), '?'));

//     $sql = "
//         SELECT

//             /* Total approved payment */
//             (
//                 SELECT IFNULL(SUM(jp.amount), 0)
//                 FROM jaysan_payment jp
//                 WHERE jp.sts = 'approved'
//                   AND jp.oid IN ($placeholders)
//             ) AS paid,

//             /* Total DCF amount */
//             (
//                 SELECT IFNULL(SUM(sop.price), 0)
//                 FROM sales_order_product sop
//                 INNER JOIN assign_product ap
//                     ON sop.opid = ap.opid
//                 WHERE sop.oid IN ($placeholders)
//                   AND ap.dcf_id > 0
//             ) AS deliver_amount
//     ";

//     // Both queries use the actual Sales Order IDs.
//     $salesRow = executeBalanceQuery(
//         $conn,
//         $sql,
//         $oid_arr,
//         2,
//         'i'
//     );

//     $salesPaid = (float)($salesRow['paid'] ?? 0);
//     $salesDcf = (float)($salesRow['deliver_amount'] ?? 0);

//     $salesBalance = max(0, $salesPaid - $salesDcf);

//     $totalBalance += $salesBalance;

//     error_log("Sales Order IDs: " . json_encode($oid_arr));
//     error_log("Approved Payment: " . $salesPaid);
//     error_log("DCF Amount: " . $salesDcf);
//     error_log("Available Balance: " . $salesBalance);
// }


if (!empty($oid_arr)) {

    $placeholders = implode(',', array_fill(0, count($oid_arr), '?'));

    $sql = "
        SELECT

            /* Approved direct payments */
            (
                SELECT IFNULL(SUM(jp.amount), 0)
                FROM jaysan_payment jp
                WHERE jp.sts = 'approved'
                  AND jp.oid IN ($placeholders)
            )

            +

            /* Approved advance allocations */
            (
                SELECT IFNULL(SUM(spa.amount), 0)
                FROM sale_payment_advance spa
                INNER JOIN sale_payment_advance source_advance
                    ON source_advance.advance_id = spa.advance_ref_id
                INNER JOIN jaysan_payment jp
                    ON jp.payment_id = source_advance.payment_id
                WHERE spa.oid IN ($placeholders)
                  AND spa.advance_ref_id IS NOT NULL
                  AND jp.sts = 'approved'
            ) AS paid,

            /* Total DCF delivered amount */
            (
                SELECT IFNULL(SUM(sop.price), 0)
                FROM sales_order_product sop
                INNER JOIN assign_product ap
                    ON sop.opid = ap.opid
                WHERE sop.oid IN ($placeholders)
                  AND ap.dcf_id > 0
            ) AS deliver_amount
    ";

    // Sales Order IDs are used three times
    $salesRow = executeBalanceQuery(
        $conn,
        $sql,
        $oid_arr,
        3,
        'i'
    );

    $salesPaid = (float)($salesRow['paid'] ?? 0);
    $salesDcf = (float)($salesRow['deliver_amount'] ?? 0);

    // Available balance
    $salesBalance = max(0, $salesPaid - $salesDcf);

    $totalBalance += $salesBalance;

    error_log("Sales Order IDs: " . json_encode($oid_arr));
    error_log("Sales Approved Payment + Advance: " . $salesPaid);
    error_log("Sales DCF Amount: " . $salesDcf);
    error_log("Sales Available Balance: " . $salesBalance);
}



    /*
    |--------------------------------------------------------------------------
    | QUOTATION BALANCE
    |--------------------------------------------------------------------------
    */

    if (!empty($qid_arr)) {

        $placeholders = implode(',', array_fill(0, count($qid_arr), '?'));

        $sql = "
            SELECT

                /* Approved direct payments */
                (
                    SELECT IFNULL(SUM(jp.amount), 0)
                    FROM jaysan_payment jp
                    WHERE jp.sts = 'approved'
                    AND jp.qid IN ($placeholders)
                )

                +

                /* Approved advance allocations */
                (
                    SELECT IFNULL(SUM(spa.amount), 0)
                    FROM sale_payment_advance spa
                    INNER JOIN sale_payment_advance source_advance
                        ON source_advance.advance_id = spa.advance_ref_id
                    INNER JOIN jaysan_payment jp
                        ON jp.payment_id = source_advance.payment_id
                    WHERE spa.qid IN ($placeholders)
                    AND spa.advance_ref_id IS NOT NULL
                    AND jp.sts = 'approved'
                ) AS paid,

                /* Amount already dispatched through DCF */
                (
                    SELECT IFNULL(SUM(q.total_amount), 0)
                    FROM quotation q
                    WHERE q.quotation_id IN ($placeholders)
                    AND q.dcf_id > 0
                ) AS deliver_amount
        ";

        // Quotation IDs are used three times.
        $quotationRow = executeBalanceQuery(
            $conn,
            $sql,
            $qid_arr,
            3,
            'i'
        );

        $quotationPaid = (float)($quotationRow['paid'] ?? 0);
        $quotationDcf = (float)($quotationRow['deliver_amount'] ?? 0);

        // Remaining quotation balance
        $quotationBalance = max(0, $quotationPaid - $quotationDcf);

        $totalBalance += $quotationBalance;

        // Debug information
        error_log("Quotation IDs: " . json_encode($qid_arr));
        error_log("Quotation Approved Payment: " . $quotationPaid);
        error_log("Quotation DCF Amount: " . $quotationDcf);
        error_log("Quotation Remaining Balance: " . $quotationBalance);
    }

    /*
    |--------------------------------------------------------------------------
    | FINAL COMBINED BALANCE
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        [
            "balance" => $totalBalance
        ]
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

