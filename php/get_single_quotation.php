
<?php

include "db_head.php";

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $quotation_id = (int)($_POST["quotation_id"] ?? 0);

    if ($quotation_id <= 0) {
        throw new Exception("Invalid quotation ID.");
    }

    // =========================================
    // 1. FETCH QUOTATION HEADER
    // =========================================

    $stmt = $conn->prepare("
        SELECT
            q.*,
            e.emp_name AS employee_name
        FROM quotation q
        JOIN employee e
            ON q.emp_id = e.emp_id
        WHERE q.quotation_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("i", $quotation_id);
    $stmt->execute();

    $result = $stmt->get_result();

    $quotation = $result->fetch_assoc();

    $stmt->close();

    if (!$quotation) {
        throw new Exception("Quotation not found.");
    }

    // =========================================
    // 2. CHECK CORRECTION STATUS
    // =========================================

    $correctionStatuses = [
        'pending_employee_production_review',
        'pending_employee_store_review'
    ];

    $isCorrection = in_array(
        $quotation['workflow_status'],
        $correctionStatuses,
        true
    );

    $revision_no = (int)$quotation['revision_no'];

    $correctionType = null;

    if (
        $quotation['workflow_status'] ===
        'pending_employee_production_review'
    ) {

        $correctionType = 'production_head';
    } elseif (
        $quotation['workflow_status'] ===
        'pending_employee_store_review'
    ) {

        $correctionType = 'store';
    }

    // =========================================
    // 3. FETCH QUOTATION PRODUCTS
    // =========================================

    $stmt = $conn->prepare("
        SELECT

            qp.*,

            qp.id AS quotation_part_id,

            qp.price AS quotation_part_price,
            qp.part_id AS quotation_part_part_id,
            qp.discount AS quotation_part_discount,
            qp.gst AS quotation_part_gst,
            qp.qty AS quotation_part_qty,
            qp.pending_qty AS quotation_part_pending_qty,
            qp.available_qty AS quotation_part_available_qty,
            qp.hsn AS quotation_part_hsn,
            qp.uom AS quotation_part_uom,
            qp.item_status AS quotation_part_item_status,

            -- Original product details
            p.part_name AS quotation_part_name,
            p.part_no AS quotation_part_no,

            -- Production Head suggested product
            php.part_name AS pro_head_part_name,
            php.part_no AS pro_head_part_no,

            -- Store suggested product
            sp.part_name AS store_part_name,
            sp.part_no AS store_part_no

        FROM quotation_product qp

        LEFT JOIN parts_tbl p
            ON qp.part_id = p.part_id

        LEFT JOIN parts_tbl php
            ON qp.pro_head_part_id = php.part_id

        LEFT JOIN parts_tbl sp
            ON qp.store_part_id = sp.part_id

        WHERE qp.quotation_id = ?

        ORDER BY qp.id ASC
    ");

    $stmt->bind_param("i", $quotation_id);

    $stmt->execute();

    $result = $stmt->get_result();

    $parts = [];

    while ($row = $result->fetch_assoc()) {

        // =====================================
        // DETERMINE PROPOSED PRODUCT VALUES
        // =====================================

        $row['proposed_values'] = [];

        if ($correctionType === 'production_head') {

            $row['proposed_values'] = [

                'part_id' => $row['pro_head_part_id'],
                'part_name' => $row['pro_head_part_name'],
                'part_no' => $row['pro_head_part_no'],

                'price' => $row['pro_head_price'],
                'discount' => $row['pro_head_discount'],
                'hsn' => $row['pro_head_hsn'],
                'gst' => $row['pro_head_gst'],
                'qty' => $row['pro_head_qty'],
                'uom' => $row['pro_head_uom']

            ];
        } elseif ($correctionType === 'store') {

            $row['proposed_values'] = [

                'part_id' => $row['store_part_id'],
                'part_name' => $row['store_part_name'],
                'part_no' => $row['store_part_no'],

                'price' => $row['store_price'],
                'discount' => $row['store_discount'],
                'hsn' => $row['store_hsn'],
                'gst' => $row['store_gst'],
                'qty' => $row['store_qty'],
                'uom' => $row['store_uom']

            ];
        }

        $parts[] = $row;
    }

    $stmt->close();

    // =========================================
    // 4. FETCH CORRECTION HISTORY
    // =========================================

    $corrections = [

        'is_correction' => $isCorrection,

        'correction_type' => $correctionType,

        'revision_no' => $revision_no,

        'changes' => [],

        'summary' => [

            'added' => 0,

            'removed' => 0,

            'modified' => 0

        ]

    ];

    if ($isCorrection) {

        $changeStmt = $conn->prepare("
            SELECT

                id,
                quotation_id,
                quotation_product_id,
                revision_no,

                changed_by_emp_id,
                changed_by_role,

                field_name,

                old_value,
                new_value,

                change_status,

                reviewed_by_emp_id,
                reviewed_at,

                remark,
                created_at

            FROM quotation_product_changes

            WHERE quotation_id = ?
            AND revision_no = ?

            ORDER BY id ASC
        ");

        $changeStmt->bind_param(
            "ii",
            $quotation_id,
            $revision_no
        );

        $changeStmt->execute();

        $changeResult = $changeStmt->get_result();

        while ($change = $changeResult->fetch_assoc()) {

            $corrections['changes'][] = $change;

            // Count product-level actions
            if ($change['field_name'] === 'item_action') {

                if ($change['new_value'] === 'added') {
                    $corrections['summary']['added']++;
                }

                if ($change['new_value'] === 'removed') {
                    $corrections['summary']['removed']++;
                }
            } else {

                if (
                    $change['field_name'] !== 'item_action' &&
                    $change['change_status'] !== 'rejected'
                ) {
                    $corrections['summary']['modified']++;
                }
            }
        }

        $changeStmt->close();
    }

    // =========================================
    // 5. RESPONSE
    // =========================================

    echo json_encode([

        "status" => "success",

        "quotation" => $quotation,

        "parts" => $parts,

        "corrections" => $corrections

    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {

    http_response_code(400);

    echo json_encode([

        "status" => "error",

        "message" => $e->getMessage()

    ]);
}

$conn->close();

?>
