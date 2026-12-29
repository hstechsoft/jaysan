<?php
 include 'db_head.php';

//   $part_id = test_input($_POST['part_id']);
// $status = test_input($_POST['status']);
// $mrf_id = test_input($_POST['mrf_id']);

 
 
// function test_input($data) {
// $data = trim($data);
// $data = stripslashes($data);
// $data = htmlspecialchars($data);
// $data = "'".$data."'";
// return $data;
// }


//  $sql =  "UPDATE  mrf_request SET status =  $status WHERE part_id =  $part_id and mrf_id = $mrf_id and status = 'created'";

//   if ($conn->query($sql) === TRUE) {
//    echo "ok";
//   } else {
//     echo "Error: " . $sql . "<br>" . $conn->error;
//   }
// $conn->close();


header('Content-Type: application/json');

$part_id = (int)($_POST['part_id'] ?? 0);
$emp_id = (int)($_POST['emp_id'] ?? 0);

$mrf_details = json_decode($_POST['mrf_details'] ?? '[]', true);

if ($part_id <= 0 || $emp_id <= 0 || !is_array($mrf_details) || empty($mrf_details)) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid input."
    ]);
    exit;
}

try {

    $conn->begin_transaction();

    $insert_sql = "
        INSERT INTO mrf_request_map_ids
        (
            mrf_request_id,
            mrf_id,
            map_qty,
            status,
            reason,
            emp_id
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ";

    $insert_stmt = $conn->prepare($insert_sql);

    $request_ids = [];

    foreach ($mrf_details as $detail) {

        $mrf_id = (int)($detail['mrf_id'] ?? 0);
        $mrf_req_id = (int)($detail['mrf_request_id'] ?? 0);

        $qty = (float)($detail['qty'] ?? 0);

        $status = trim($detail['status'] ?? '');
        $reason = trim($detail['reason'] ?? '');

        if (
            $mrf_id <= 0 ||
            $mrf_req_id <= 0 ||
            $qty <= 0 ||
            !in_array($status, ['mrf_done', 'previous_order'], true)
        ) {
            throw new Exception("Invalid MRF mapping details.");
        }

        /*
        |--------------------------------------------------------------------------
        | Validate request and MRF quantities
        |--------------------------------------------------------------------------
        */

        $check_sql = "
            SELECT
                mr.qty AS request_qty,
                mrf.req_qty AS mrf_qty,

                IFNULL((
                    SELECT SUM(map_qty)
                    FROM mrf_request_map_ids
                    WHERE mrf_request_id = mr.mrf_request_id
                ), 0) AS request_mapped,

                IFNULL((
                    SELECT SUM(map_qty)
                    FROM mrf_request_map_ids
                    WHERE mrf_id = mrf.mrf_id
                ), 0) AS mrf_mapped

            FROM mrf_request mr

            INNER JOIN material_request_form mrf
                ON mrf.mrf_id = ?

            WHERE mr.mrf_request_id = ?
              AND mr.part_id = ?
              AND mrf.part_id = mr.part_id
              AND mr.status = 'created'

            FOR UPDATE
        ";

        $check_stmt = $conn->prepare($check_sql);

        $check_stmt->bind_param(
            "iii",
            $mrf_id,
            $mrf_req_id,
            $part_id
        );

        $check_stmt->execute();

        $result = $check_stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("Invalid MRF ID or request ID.");
        }

        $row = $result->fetch_assoc();

        $request_balance =
            (float)$row['request_qty'] -
            (float)$row['request_mapped'];

        $mrf_available =
            (float)$row['mrf_qty'] -
            (float)$row['mrf_mapped'];

        $max_allowed = min(
            $request_balance,
            $mrf_available
        );

        $check_stmt->close();

        if ($qty > $max_allowed) {

            throw new Exception(
                "Quantity exceeds available balance for MRF ID: " .
                $mrf_id .
                ". Maximum allowed: " .
                $max_allowed
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Insert mapping
        |--------------------------------------------------------------------------
        */

        $insert_stmt->bind_param(
            "iidssi",
            $mrf_req_id,
            $mrf_id,
            $qty,
            $status,
            $reason,
            $emp_id
        );

        if (!$insert_stmt->execute()) {
            throw new Exception($insert_stmt->error);
        }

        $request_ids[] = $mrf_req_id;
    }

    $insert_stmt->close();

    /*
    |--------------------------------------------------------------------------
    | Update request status
    |--------------------------------------------------------------------------
    */

    $request_ids = array_unique($request_ids);

    foreach ($request_ids as $mrf_req_id) {

        $update_sql = "
            UPDATE mrf_request mr

            SET mr.status = CASE

                WHEN (
                    SELECT IFNULL(SUM(mrm.map_qty), 0)
                    FROM mrf_request_map_ids mrm
                    WHERE mrm.mrf_request_id = mr.mrf_request_id
                ) >= mr.qty

                THEN 'completed'

                ELSE 'created'

            END

            WHERE mr.mrf_request_id = ?
              AND mr.part_id = ?
        ";

        $update_stmt = $conn->prepare($update_sql);

        $update_stmt->bind_param(
            "ii",
            $mrf_req_id,
            $part_id
        );

        if (!$update_stmt->execute()) {
            throw new Exception($update_stmt->error);
        }

        $update_stmt->close();
    }

    $conn->commit();

    echo json_encode([
        "status" => "ok",
        "message" => "MRF mapping updated successfully."
    ]);

} catch (Throwable $e) {

    $conn->rollback();

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>



