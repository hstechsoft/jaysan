<?php
//  include 'db_head.php';

 

 
 
// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }


//  $sql = "SELECT mrf_request.part_id,
// parts_tbl.part_name,
//  sum(mrf_request.qty) as total_qty FROM mrf_request
//  inner join parts_tbl on mrf_request.part_id = parts_tbl.part_id where status = 'created' group by mrf_request.part_id";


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

$sql = "
    SELECT
        mr.part_id,
        pt.part_name,

        COUNT(mr.mrf_request_id) AS total_requests,

        SUM(mr.qty) AS total_qty

    FROM mrf_request mr

    INNER JOIN parts_tbl pt
        ON pt.part_id = mr.part_id

    WHERE mr.status = 'created'

    GROUP BY
        mr.part_id,
        pt.part_name

    ORDER BY pt.part_name ASC
";

$result = $conn->query($sql);

$rows = [];

if ($result) {

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    echo json_encode($rows);

} else {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $conn->error
    ]);
}

$conn->close();

 ?>


