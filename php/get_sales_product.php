<?php
//  include 'db_head.php';

//  $oid = test_input($_GET['oid']);




// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }



// $sql = "SELECT (select customer_id from sales_order_form where sales_order_form.oid = $oid) as customer_id, product ,order_no,billing_amount,(select count(opid) from assign_product where assign_product.opid = sp.opid and assign_product.assign_type = 'delivered') as delivered,  concat('<ul class=\"list-group\">',GROUP_CONCAT(concat('<li class=\"list-group-item d-flex justify-content-between gap-2\"><div class=\" flex-fill \"><p class=\"my-auto\">',assign_type,'-(',details,')</p></div><div><input type=\"checkbox\"  value=\"',ass_id,'\"></div></li>') SEPARATOR ''),'</ul>') as rtd from ( SELECT (select order_no from sales_order_form where sales_order_form.oid = spv.oid) as order_no, spv.oid,spv.opid,spv.product,concat('<span class = \"text-bg-warning\">',ap.assign_type,'</span>') as assign_type,ap.dated as details,ap.ass_id from sales_product_view spv INNER JOIN assign_product ap on spv.opid = ap.opid  WHERE ap.assign_type != 'Waiting' AND ap.dcf_id = 0 and spv.oid in  (SELECT oid from sales_order_form WHERE sales_order_form.customer_id = (SELECT sales_order_form.customer_id from sales_order_form WHERE sales_order_form.oid =  $oid)) and ap.assign_type = \"Production\"
// UNION ALL 
// SELECT  (select order_no from sales_order_form where sales_order_form.oid = spv.oid) as order_no, spv.oid,spv.opid,spv.product,concat('<span class = \"text-bg-success\">',ap.assign_type,'</span>') as assign_type,(SELECT concat(godown.godown_name,'-',godown.place) from godown WHERE godown.gid = ap.godown) as details,ap.ass_id from sales_product_view spv INNER JOIN assign_product ap on spv.opid = ap.opid  WHERE ap.assign_type != 'Waiting' AND ap.dcf_id = 0 and spv.oid in  (SELECT oid from sales_order_form WHERE sales_order_form.customer_id = (SELECT sales_order_form.customer_id from sales_order_form WHERE sales_order_form.oid =  $oid)) and ap.assign_type = \"Finshed\") as sp left join sales_order_product sop on sp.opid =  sop.opid group by sp.opid";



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
error_reporting(E_ALL);
ini_set('display_errors', 1);
try {

    $oid = (int) ($_GET['oid'] ?? 0);
    $qid = (int) ($_GET['qid'] ?? 0);

    if ($oid <= 0 && $qid <= 0) {
        throw new Exception("Sales Order ID or Quotation ID is required.");
    }

    if ($oid > 0 && $qid > 0) {
        throw new Exception("Pass either oid or qid, not both.");
    }

    // Get customer ID
    if ($oid > 0) {

        $stmt = $conn->prepare("
            SELECT customer_id
            FROM sales_order_form
            WHERE oid = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $oid);
    } else {

        $stmt = $conn->prepare("
            SELECT cus_id
            FROM quotation
            WHERE quotation_id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $qid);
    }

    $stmt->execute();
    $stmt->bind_result($customer_id);

    if (!$stmt->fetch()) {
        throw new Exception("Customer details not found.");
    }

    $stmt->close();

    $rows = [];

    /*
    |--------------------------------------------------------------------------
    | 1. FETCH SALES ORDER PRODUCTS
    |--------------------------------------------------------------------------
    */

    $sql = "
    SELECT
        'sales_order' AS source_type,
        sp.oid AS source_id,
        sp.opid AS item_id,
        sp.product,
        sp.order_no,
        sp.billing_amount,
        
        (
            SELECT CONCAT(
                '(',
                GROUP_CONCAT(
                    sos.msid
                    ORDER BY sos.msid
                    SEPARATOR ','
                ),
                ')'
            )
            FROM sales_order_subtype sos
            WHERE sos.opid = sp.opid
        ) AS subtype_ids,

        (
            SELECT COUNT(*)
            FROM assign_product ap2
            WHERE ap2.opid = sp.opid
              AND ap2.assign_type = 'delivered'
        ) AS delivered,

        CONCAT(
            '<ul class=\"list-group\">',
            GROUP_CONCAT(
                CONCAT(
                    '<li class=\"list-group-item d-flex justify-content-between gap-2\">',
                    '<div class=\"flex-fill\">',
                    '<p class=\"my-auto\">',
                    sp.assign_type,
                    '-(', sp.details, ')',
                    '</p></div>',
                    '<div><input type=\"checkbox\" value=\"',
                    sp.ass_id,
                    '\" data-source=\"sales_order\"></div>',
                    '</li>'
                )
                SEPARATOR ''
            ),
            '</ul>'
        ) AS rtd

    FROM (

        SELECT
            sof.order_no,
            spv.oid,
            spv.opid,
            spv.product,
            sop.billing_amount,
            CONCAT(
                '<span class=\"text-bg-warning\">',
                ap.assign_type,
                '</span>'
            ) AS assign_type,
            ap.dated AS details,
            ap.ass_id

        FROM sales_product_view spv

        INNER JOIN sales_order_form sof
            ON sof.oid = spv.oid

        INNER JOIN assign_product ap
            ON spv.opid = ap.opid

        LEFT JOIN sales_order_product sop
            ON spv.opid = sop.opid

        WHERE ap.assign_type = 'Production'
          AND ap.dcf_id = 0
          AND sof.customer_id = ?

        UNION ALL

        SELECT
            sof.order_no,
            spv.oid,
            spv.opid,
            spv.product,
            sop.billing_amount,
            CONCAT(
                '<span class=\"text-bg-success\">',
                ap.assign_type,
                '</span>'
            ) AS assign_type,

            (
                SELECT CONCAT(g.godown_name, '-', g.place)
                FROM godown g
                WHERE g.gid = ap.godown
            ) AS details,

            ap.ass_id

        FROM sales_product_view spv

        INNER JOIN sales_order_form sof
            ON sof.oid = spv.oid

        INNER JOIN assign_product ap
            ON spv.opid = ap.opid

        LEFT JOIN sales_order_product sop
            ON spv.opid = sop.opid

        WHERE ap.assign_type = 'Finshed'
          AND ap.dcf_id = 0
          AND sof.customer_id = ?

    ) AS sp

    GROUP BY sp.opid
";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $customer_id, $customer_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $stmt->close();

    // =====================================
    // FETCH SALES ORDER SPARES
    // =====================================

    $spare_sql = "
    SELECT
        'sales_order_spare' AS source_type,
        sos.oid AS source_id,
        sos.spares_id AS item_id,

        CONCAT(
            '<ul class=\"list-group\">',
            '<li class=\"list-group-item d-flex justify-content-between gap-2\">',

                '<div class=\"flex-fill\">',

                    '<p class=\"my-auto\">',
                        '<span class=\"text-bg-info\">Spare</span>',
                        '<small>',
                            '<b>Q.No:</b> ', IFNULL(sos.qno, ''),
                        '</small>',
                    '</p>',
                    '<p  class=\"badge bg-secondary\">',
                        '<small>Billing Amount:</small> ', IFNULL(sos.amount, ''),
                    '</p>',

                '</div>',

            '</li>',
            '</ul>'
        ) AS product,
        sof.order_no,
        sos.amount AS billing_amount,
        0 AS delivered,

        CONCAT(
            '<ul class=\"list-group\">',
            '<li class=\"list-group-item d-flex justify-content-between gap-2\">',

                '<div class=\"flex-fill\">',

                    '<p class=\"my-auto\">',
                        '<span class=\"text-bg-info\">Spare</span>',
                        '<small>',
                            '<b>Q.No:</b> ', IFNULL(sos.qno, ''),
                        '</small>',
                    '</p>',

                '</div>',

                '<div>',
                    '<input type=\"checkbox\" ',
                    'class=\"spare_checkbox\" ',
                    'value=\"', sos.spares_id, '\" ',
                    'data-source=\"sales_order_spare\">',
                '</div>',

            '</li>',
            '</ul>'
        ) AS rtd

    FROM sale_order_spares sos

    INNER JOIN sales_order_form sof
        ON sof.oid = sos.oid

    WHERE sof.customer_id = ?
      AND (sos.dcf_no IS NULL OR sos.dcf_no = 0)

    ORDER BY sos.spares_id DESC
";

    $spare_stmt = $conn->prepare($spare_sql);
    $spare_stmt->bind_param("i", $customer_id);
    $spare_stmt->execute();

    $spare_result = $spare_stmt->get_result();

    while ($spare_row = $spare_result->fetch_assoc()) {
        $rows[] = $spare_row;
    }

    $spare_stmt->close();

    /*
    |--------------------------------------------------------------------------
    | 2. FETCH READY-TO-DISPATCH QUOTATION PRODUCTS
    |--------------------------------------------------------------------------
    */

    $quotation_sql = "
    SELECT
        'quotation' AS source_type,
        q.quotation_id AS source_id,
        CONCAT(
            '<ul class=\"list-group\">',
                '<li class=\"list-group-item d-flex justify-content-between gap-2\">',
                    '<div class=\"flex-fill\">',
                        '<p class=\"my-auto\">',
                            '<span class=\"text-muted\">Quotation no: ', q.quotation_no, '</span>',
                            '<small class=\"text-bg-primary\">Tally Q.No: ', IFNULL(q.tally_quotation_no, ''), '</small>',
                        '</p>',
                        '<p class=\"my-auto\">',
                            '<span class=\"badge bg-secondary\">Billing Amount: ', IFNULL(q.total_amount, ''), '</span>',
                        '</p>',
                    '</div>',
                '</li>',
            '</ul>'
        ) AS product,
        q.quotation_no AS order_no,
        q.total_amount AS billing_amount,
        0 AS delivered,

        CONCAT(
            '<ul class=\"list-group\">',
            '<li class=\"list-group-item d-flex justify-content-between gap-2\">',
            '<div class=\"flex-fill\">',
            '<p class=\"my-auto\">',
            '<span class=\"text-bg-primary\">Quotation</span>',
            ' - (Qty: 1)',
            '</p>',
            '</div>',
            '<div>',
            '<input type=\"checkbox\" value=\"', q.quotation_id, '\" data-source=\"quotation\" data-source_id=\"', q.quotation_id, '\">',
            '</div>',
            '</li>',
            '</ul>'
        ) AS rtd

    FROM quotation q

    WHERE q.cus_id = ?
      AND q.section_status = 'store'
      AND q.workflow_status = 'store_confirmed'

      AND (EXISTS (
                SELECT 1
                FROM jaysan_payment jp
                WHERE jp.qid = q.quotation_id
                    AND jp.sts = 'approved'
            ) OR q.payment_status = 'approved'
        )

    ORDER BY q.quotation_id DESC
";

    $stmt = $conn->prepare($quotation_sql);
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $stmt->close();

    echo json_encode($rows);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
