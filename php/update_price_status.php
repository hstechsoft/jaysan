<?php

include 'db_head.php';

$current_datetime = date('Y-m-d H:i:s');

// Upcoming → Active
$stmt = $conn->prepare("
    UPDATE price
    SET status = 'Active'
    WHERE status = 'Upcoming'
      AND valid_from_date <= ?
      AND (
          valid_to_date IS NULL
          OR valid_to_date > ?
      )
");

$stmt->bind_param("ss", $current_datetime, $current_datetime);
$stmt->execute();
$stmt->close();

// Active / Upcoming → Expired
$stmt = $conn->prepare("
    UPDATE price
    SET status = 'Expired'
    WHERE valid_to_date IS NOT NULL
      AND valid_to_date <= ?
      AND status != 'Expired'
");

$stmt->bind_param("s", $current_datetime);
$stmt->execute();
$stmt->close();

?>