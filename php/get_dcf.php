<?php
//  include 'db_head.php';

//  $sts = test_input($_GET['sts']);


 
 
// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }


//  $sql = "SELECT (SELECT  GROUP_CONCAT( DISTINCT sales_order_form.order_no) as order_no from dcf  as dcf1
// inner join assign_product on dcf1.dcf_id = assign_product.dcf_id 
// inner join sales_order_product on assign_product.opid = sales_order_product.opid
// inner join sales_order_form on sales_order_product.oid = sales_order_form.oid
// WHERE dcf1.dcf_id = dcf.dcf_id GROUP by dcf1.dcf_id)as order_no, dcf.dcf_id, dcf.dated, dcf.consignee, DATE_FORMAT(dcf.dated, '%d-%m-%Y') as dated, employee.emp_name FROM dcf INNER join employee on dcf.dcf_by = employee.emp_id WHERE dcf.sts = $sts  ORDER by dcf_by ";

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

$sts = test_input($_GET['sts'] ?? '');

function test_input($data) {
    return trim(stripslashes($data));
}

$sql = "
    SELECT

        /* Sales Order Numbers */
        (
            SELECT GROUP_CONCAT(DISTINCT sof.order_no)
            FROM assign_product ap
            INNER JOIN sales_order_product sop
                ON ap.opid = sop.opid
            INNER JOIN sales_order_form sof
                ON sop.oid = sof.oid
            WHERE ap.dcf_id = dcf.dcf_id
        ) AS order_no,

        /* Quotation IDs */
        (
            SELECT GROUP_CONCAT(DISTINCT q.quotation_id)
            FROM quotation q
            WHERE q.dcf_id = dcf.dcf_id
        ) AS quotation_ids,

        /* Quotation Numbers */
        (
            SELECT GROUP_CONCAT(DISTINCT q.quotation_no)
            FROM quotation q
            WHERE q.dcf_id = dcf.dcf_id
        ) AS quotation_no,

        dcf.dcf_id,
        dcf.dated,
        dcf.consignee,
        DATE_FORMAT(dcf.dated, '%d-%m-%Y') AS formatted_date,
        employee.emp_name

    FROM dcf

    INNER JOIN employee
        ON dcf.dcf_by = employee.emp_id

    WHERE dcf.sts = ?

    ORDER BY dcf.dcf_by
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $sts);
$stmt->execute();

$result = $stmt->get_result();

$rows = [];

while ($r = $result->fetch_assoc()) {
    $rows[] = $r;
}

echo json_encode($rows);

$stmt->close();
$conn->close();



 ?>


