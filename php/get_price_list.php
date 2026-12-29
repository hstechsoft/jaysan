
<?php

include 'db_head.php';

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    /*
    |--------------------------------------------------------------------------
    | Input Parameters
    |--------------------------------------------------------------------------
    */

    $cus_id = isset($_POST['cus_id'])
        ? (int)$_POST['cus_id']
        : 0;

    $subtype_ids = isset($_POST['subtype_ids'])
        ? array_map('intval', explode(',', $_POST['subtype_ids']))
        : [];

    // Remove invalid and duplicate IDs
    $subtype_ids = array_values(array_unique(array_filter(
        $subtype_ids,
        function ($id) {
            return $id > 0;
        }
    )));

    if ($cus_id <= 0 || empty($subtype_ids)) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid customer ID or subtype IDs'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Fetch Customer Details
    |--------------------------------------------------------------------------
    */

    $customer_sql = "
        SELECT
            cus_id,
            cus_name,
            cus_type_id
        FROM customer
        WHERE cus_id = ?
        LIMIT 1
    ";

    $customer_stmt = $conn->prepare($customer_sql);

    $customer_stmt->bind_param("i", $cus_id);

    $customer_stmt->execute();

    $customer_result = $customer_stmt->get_result();

    if ($customer_result->num_rows == 0) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Customer not found'
        ]);

        exit;
    }

    $customer = $customer_result->fetch_assoc();

    $sub_group_id = (int)$customer['cus_type_id'];

    if ($sub_group_id <= 0) {

        echo json_encode([
            'status' => 'error',
            'message' => 'Customer subgroup not assigned'
        ]);

        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Fetch Subtype Price List
    |--------------------------------------------------------------------------
    */

    $placeholders = implode(
        ',',
        array_fill(0, count($subtype_ids), '?')
    );

    $sql = "
        SELECT

            /* Product Details */
            fp.product_id,
            fp.product_name,

            /* Model Details */
            pm.model_id,
            pm.model_name,

            /* Type Details */
            mt.mtid,
            mt.type_name,
            mt.mrp AS type_mrp,
            mt.min_price AS type_min_price,
            mt.max_price AS type_max_price,

            /* Subtype Details */
            sub.msid,
            sub.subtype_name,
            sub.price AS main_price,
            sub.discount AS main_discount,
            sub.is_reduce,

            /* Customer Subgroup Common Price */
            sst.sgt_price_id,
            sst.mrp AS subgroup_mrp,
            sst.min_price AS subgroup_min_price,
            sst.max_price AS subgroup_max_price,

            /* Customer Subgroup Subtype Price */
            ssp.sgst_id,
            ssp.price AS subgroup_subtype_price,
            ssp.discount AS subgroup_subtype_discount

        FROM jaysan_model_subtype sub

        INNER JOIN jaysan_model_type mt
            ON mt.mtid = sub.mtid

        LEFT JOIN jaysan_product_model pm
            ON pm.model_id = mt.pid

        LEFT JOIN jaysan_final_product fp
            ON fp.product_id = pm.product_id

        LEFT JOIN subgroup_type_price sst
            ON sst.mtid = sub.mtid
            AND sst.sub_group_id = ?

        LEFT JOIN subgroup_subtype_price ssp
            ON ssp.msid = sub.msid
            AND ssp.sub_group_id = ?

        WHERE sub.msid IN ($placeholders)

        ORDER BY
            fp.product_name,
            pm.model_name,
            mt.type_name,
            sub.msid
    ";

    $stmt = $conn->prepare($sql);

    $types = "ii" . str_repeat("i", count($subtype_ids));

    $params = array_merge(
        [$sub_group_id, $sub_group_id],
        $subtype_ids
    );

    $stmt->bind_param($types, ...$params);

    $stmt->execute();

    $result = $stmt->get_result();

    /*
    |--------------------------------------------------------------------------
    | Prepare Price List JSON
    |--------------------------------------------------------------------------
    */

    $price_list = [];

    while ($row = $result->fetch_assoc()) {

        $price_list[] = [

            // Product
            'product_id' => $row['product_id'] !== null
                ? (int)$row['product_id']
                : null,

            'product_name' => $row['product_name'],

            // Model
            'model_id' => $row['model_id'] !== null
                ? (int)$row['model_id']
                : null,

            'model_name' => $row['model_name'],

            // Type
            'mtid' => (int)$row['mtid'],

            'type_name' => $row['type_name'],

            'type_price_details' => [

                'mrp' => $row['type_mrp'],

                'min_price' => $row['type_min_price'],

                'max_price' => $row['type_max_price']
            ],

            // Subtype
            'msid' => (int)$row['msid'],

            'subtype_name' => $row['subtype_name'],

            'main_price' => $row['main_price'],

            'main_discount' => $row['main_discount'],

            'is_reduce' => (int)$row['is_reduce'],

            // Common Subgroup Price
            'subgroup_price_details' => [

                'sgt_price_id' => $row['sgt_price_id'],

                'mrp' => $row['subgroup_mrp'],

                'min_price' => $row['subgroup_min_price'],

                'max_price' => $row['subgroup_max_price']
            ],

            // Subtype Subgroup Price
            'subgroup_subtype_price_details' => [

                'sgst_id' => $row['sgst_id'],

                'price' => $row['subgroup_subtype_price'],

                'discount' => $row['subgroup_subtype_discount']
            ]
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | JSON Response
    |--------------------------------------------------------------------------
    */

    echo json_encode([

        'status' => 'success',

        'customer' => [

            'cus_id' => (int)$customer['cus_id'],

            'cus_name' => $customer['cus_name'],

            'sub_group_id' => $sub_group_id
        ],

        'subtype_ids' => $subtype_ids,

        'total' => count($price_list),

        'price_list' => $price_list

    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    $stmt->close();

    $customer_stmt->close();

    $conn->close();

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([

        'status' => 'error',

        'message' => $e->getMessage()

    ], JSON_UNESCAPED_UNICODE);
}
?>
