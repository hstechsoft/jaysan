<?php

include 'db_head.php';

header('Content-Type: application/json');

$quotation_no = trim($_GET['quotation_no'] ?? '');

try {

    // $sql = "
    //     SELECT
    //         quotation_id,
    //         quotation_no,
    //         cus_name

    //     FROM quotation

    //     WHERE quotation_no LIKE ?

    //     ORDER BY quotation_id DESC

    //     LIMIT 15
    // ";
    $sql = "
            SELECT
                q.quotation_id,
                q.quotation_no,
                q.cus_name

            FROM quotation q

            WHERE q.quotation_no LIKE ?

            AND EXISTS (
                SELECT 1
                FROM quotation child
                WHERE child.parent_quotation_id = q.quotation_id
            )

            ORDER BY q.quotation_id DESC

            LIMIT 15
        ";

    $stmt = $conn->prepare($sql);

    $search = "%" . $quotation_no . "%";

    $stmt->bind_param("s", $search);

    $stmt->execute();

    $result = $stmt->get_result();

    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode($data);

    $stmt->close();
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>