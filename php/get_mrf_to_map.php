<?php
include 'db_head.php';

header('Content-Type: application/json');

$part_id = (int)($_GET['part_id'] ?? 0);

if ($part_id <= 0) {
    echo json_encode([]);
    exit;
}

$sql = "
    SELECT
        mr.mrf_request_id,
        mr.part_id,
        mr.qty AS req_qty,
        mr.status AS request_status,

        mrf.mrf_id,
        mrf.dated,
        mrf.req_qty AS mrf_qty,
        mrf_view.mrf_receive_qty,
        mrf_view.mrf_po_qty,
        mrf_view.mrf_batch_qty,

        IFNULL(req_map.total_mapped, 0) AS request_mapped_qty,

        (
            mr.qty - IFNULL(req_map.total_mapped, 0)
        ) AS request_balance,

        IFNULL(mrf_map.total_mapped, 0) AS mrf_mapped_qty,

        (
            mrf.req_qty - IFNULL(mrf_map.total_mapped, 0)
        ) AS mrf_available_qty,

        IFNULL(map_details.mapped_details, 'No previous mapping')
            AS mapped_details

    FROM mrf_request mr

    INNER JOIN material_request_form mrf
        ON mrf.part_id = mr.part_id

    LEFT JOIN mrf_details_view mrf_view
        ON mrf_view.mrf_id = mrf.mrf_id

    LEFT JOIN (
        SELECT
            mrf_request_id,
            SUM(map_qty) AS total_mapped
        FROM mrf_request_map_ids
        GROUP BY mrf_request_id
    ) req_map
        ON req_map.mrf_request_id = mr.mrf_request_id

    LEFT JOIN (
        SELECT
            mrf_id,
            SUM(map_qty) AS total_mapped
        FROM mrf_request_map_ids
        GROUP BY mrf_id
    ) mrf_map
        ON mrf_map.mrf_id = mrf.mrf_id

    LEFT JOIN (
        SELECT
            mrm.mrf_id,
            GROUP_CONCAT(
                CONCAT(
                    'Request ID: ', mrm.mrf_request_id,
                    ' | Qty: ', mrm.map_qty,
                    ' | Status: ', mrm.status,
                    ' | Reason: ', IFNULL(mrm.reason, '-')
                )
                ORDER BY mrm.map_id
                SEPARATOR '<br>'
            ) AS mapped_details
        FROM mrf_request_map_ids mrm
        GROUP BY mrm.mrf_id
    ) map_details
        ON map_details.mrf_id = mrf.mrf_id

    WHERE mr.part_id = ?
      AND mr.status = 'created'

      AND (
          mr.qty - IFNULL(req_map.total_mapped, 0)
      ) > 0

      AND (
          mrf.req_qty - IFNULL(mrf_map.total_mapped, 0)
      ) > 0

    ORDER BY mr.mrf_request_id, mrf.mrf_id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $part_id);
$stmt->execute();

$result = $stmt->get_result();

$rows = [];

while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode($rows);

$stmt->close();
$conn->close();
?>