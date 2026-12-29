<?php
 include 'db_head.php';

 $godown_name = test_input($_POST['godown_name']);
$place = test_input($_POST['place']);
$address = test_input($_POST['address']);
$gst = test_input($_POST['gst']);
$godown_bank = test_input($_POST['godown_bank']);


 
 
function test_input($data) {
$data = trim($data);
$data = stripslashes($data);
$data = htmlspecialchars($data);
$data = "'".$data."'";
return $data;
}



 $sql = "INSERT INTO godown ( godown_name,place,address,gst,bank_id) VALUES ($godown_name,$place,$address,$gst,$godown_bank)";

  if ($conn->query($sql) === TRUE) {
   echo "ok";
  } else {
    echo "Error: " . $sql . "<br>" . $conn->error;
  }
$conn->close();

 ?>


 