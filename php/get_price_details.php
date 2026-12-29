<?php

include 'db_head.php';

header('Content-Type: application/json');

$part_id = $_POST['part_id'] ?? '';


if(empty($part_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Required fields are missing.']);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM price WHERE part_id = ? LIMIT 10");
$stmt->bind_param("i", $part_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();
$conn->close();
if($result && $result->num_rows > 0) {
    $data = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['status' => 'success', 'data' => $data]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'No price details found.']);
}
exit;


?>