<?php
 include 'db_head.php';

 $oid = test_input($_GET['oid']);
 $qid = test_input($_GET['qid']);


 
 
function test_input($data) {
$data = trim($data);
$data = stripslashes($data);
$data = htmlspecialchars($data);
$data = "'".$data."'";
return $data;
}


 $sql = "SELECT sale_order_spares.*,order_no FROM sale_order_spares
 inner join sales_order_form sof on sof.oid = sale_order_spares.oid WHERE sale_order_spares.oid =  $oid or qid = $qid";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $rows = array();
    while($r = mysqli_fetch_assoc($result)) {
        $rows[] = $r;
    }
    print json_encode($rows);
} else {
  echo "0 result";
}
$conn->close();

 ?>


