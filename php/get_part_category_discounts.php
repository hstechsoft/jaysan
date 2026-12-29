<?php
include 'db_head.php';
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $category_id = filter_input(INPUT_GET, 'part_category_id', FILTER_VALIDATE_INT) ?: 0;

    $sql = "SELECT pcd.discount_id, pcd.part_category_id, pcd.cus_grp_mstr_id,
                   pcd.discount, pcd.valid_from_date, pcd.valid_to_date, pcd.status,
                   pc.part_category, cgm.group_name
            FROM part_category_discounts pcd
            INNER JOIN part_categories pc ON pc.category_id = pcd.part_category_id
            INNER JOIN customer_group_master cgm ON cgm.group_id = pcd.cus_grp_mstr_id";
    if ($category_id > 0) {
        $sql .= " WHERE pcd.part_category_id = ?";
    }
    $sql .= " ORDER BY pcd.part_category_id, cgm.group_name, pcd.valid_from_date DESC";

    $stmt = $conn->prepare($sql);
    if ($category_id > 0) $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();

    echo json_encode(['status' => 'success', 'data' => $result->fetch_all(MYSQLI_ASSOC)]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
$conn->close();
?>
