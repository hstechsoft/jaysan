<?php
 include 'db_head.php';


 $cus_name = test_input($_GET['cus_name']);
 


function test_input($data) {
$data = trim($data);
$data = stripslashes($data);
$data = htmlspecialchars($data);
$data = "'".$data."'";
return $data;
}


$sql = "SELECT cus_name,cus_id,cus_address,cus_phone,cus_type_id,sub_group_name,pincode,cus_gst FROM `customer`
left join customer_subgroup_master on customer.cus_type_id = customer_subgroup_master.sub_group_id
 WHERE cus_name LIKE $cus_name";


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


