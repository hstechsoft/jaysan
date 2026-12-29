
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// --------------------------------------------------
// HELPER FUNCTIONS
// --------------------------------------------------

function bindDynamic($stmt, $types, &$params)
{
    if (!empty($params)) {

        $bind = [$types];

        foreach ($params as &$value) {
            $bind[] = &$value;
        }

        call_user_func_array([$stmt, 'bind_param'], $bind);
    }
}


function fetchRows($conn, $sql, $types = '', $params = [])
{
    $stmt = $conn->prepare($sql);

    if ($types !== '') {
        bindDynamic($stmt, $types, $params);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    $rows = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $rows;
}


// --------------------------------------------------
// MAIN
// --------------------------------------------------

try {

    // --------------------------------------------------
    // 1. FILTER INPUTS
    // --------------------------------------------------

    $from_date = trim($_REQUEST['from_date'] ?? '');
    $to_date = trim($_REQUEST['to_date'] ?? '');

    $quotation_no = trim($_REQUEST['quotation_no'] ?? '');
    $customer = trim($_REQUEST['customer'] ?? '');

    $emp_id = intval($_REQUEST['emp_id'] ?? 0);
    $pro_head_emp_id = intval($_REQUEST['pro_head_emp_id'] ?? 0);
    $store_emp_id = intval($_REQUEST['store_emp_id'] ?? 0);
    $accounts_emp_id = intval($_REQUEST['accounts_emp_id'] ?? 0);

    $status = trim($_REQUEST['status'] ?? '');
    $section_status = trim($_REQUEST['section_status'] ?? '');
    $workflow_status = trim($_REQUEST['workflow_status'] ?? '');
    $approval_level = trim($_REQUEST['approval_level'] ?? '');

    $parent_quotation_id = intval($_REQUEST['parent_quotation_id'] ?? 0);

    $min_amount = trim($_REQUEST['min_amount'] ?? '');
    $max_amount = trim($_REQUEST['max_amount'] ?? '');

    $payment_status = trim($_REQUEST['payment_status'] ?? '');
    $delivery_status = trim($_REQUEST['delivery_status'] ?? '');

    $limit = intval($_REQUEST['limit'] ?? 100);
    $offset = intval($_REQUEST['offset'] ?? 0);

    $limit = max(1, min($limit, 500));
    $offset = max(0, $offset);


    // --------------------------------------------------
    // 2. BUILD FILTER QUERY
    // --------------------------------------------------

    $where = [];
    $params = [];
    $types = '';

    if ($from_date !== '') {
        $where[] = "q.dated >= ?";
        $params[] = $from_date;
        $types .= 's';
    }

    if ($to_date !== '') {
        $where[] = "q.dated <= ?";
        $params[] = $to_date;
        $types .= 's';
    }

    if ($quotation_no !== '') {
        $where[] = "q.quotation_no LIKE ?";
        $params[] = "%$quotation_no%";
        $types .= 's';
    }

    if ($customer !== '') {
        $where[] = "(q.cus_name LIKE ? OR q.cus_phone LIKE ?)";
        $params[] = "%$customer%";
        $params[] = "%$customer%";
        $types .= 'ss';
    }

    if ($emp_id > 0) {
        $where[] = "q.emp_id = ?";
        $params[] = $emp_id;
        $types .= 'i';
    }

    if ($pro_head_emp_id > 0) {
        $where[] = "q.pro_head_emp_id = ?";
        $params[] = $pro_head_emp_id;
        $types .= 'i';
    }

    if ($store_emp_id > 0) {
        $where[] = "q.store_emp_id = ?";
        $params[] = $store_emp_id;
        $types .= 'i';
    }

    if ($accounts_emp_id > 0) {
        $where[] = "q.accounts_emp_id = ?";
        $params[] = $accounts_emp_id;
        $types .= 'i';
    }

    if ($status !== '') {
        $where[] = "q.status = ?";
        $params[] = $status;
        $types .= 's';
    }

    if ($section_status !== '') {
        $where[] = "q.section_status = ?";
        $params[] = $section_status;
        $types .= 's';
    }

    if ($workflow_status !== '') {
        $where[] = "q.workflow_status = ?";
        $params[] = $workflow_status;
        $types .= 's';
    }

    if ($approval_level !== '') {
        $where[] = "q.current_approval_level = ?";
        $params[] = $approval_level;
        $types .= 's';
    }

    if ($parent_quotation_id > 0) {
        $where[] = "q.parent_quotation_id = ?";
        $params[] = $parent_quotation_id;
        $types .= 'i';
    }

    if ($min_amount !== '' && is_numeric($min_amount)) {
        $where[] = "q.total_amount >= ?";
        $params[] = (float)$min_amount;
        $types .= 'd';
    }

    if ($max_amount !== '' && is_numeric($max_amount)) {
        $where[] = "q.total_amount <= ?";
        $params[] = (float)$max_amount;
        $types .= 'd';
    }

    $whereSQL = !empty($where)
        ? "WHERE " . implode(" AND ", $where)
        : "";


    // --------------------------------------------------
    // 3. FETCH QUOTATIONS
    // --------------------------------------------------

    $quotationSQL = "
        SELECT
            q.*,

            parent.quotation_no AS parent_quotation_no,

            creator.emp_name AS created_by_name,
            production.emp_name AS production_head_name,
            store_emp.emp_name AS store_employee_name,
            parent_store.emp_name AS parent_store_employee_name,
            accounts.emp_name AS accounts_employee_name

        FROM quotation q

        LEFT JOIN quotation parent
            ON parent.quotation_id = q.parent_quotation_id

        LEFT JOIN employee creator
            ON creator.emp_id = q.emp_id

        LEFT JOIN employee production
            ON production.emp_id = q.pro_head_emp_id

        LEFT JOIN employee store_emp
            ON store_emp.emp_id = q.store_emp_id

        LEFT JOIN employee parent_store
            ON parent_store.emp_id = q.parent_store_emp_id

        LEFT JOIN employee accounts
            ON accounts.emp_id = q.accounts_emp_id

        $whereSQL

        ORDER BY q.quotation_id DESC
    ";

    $quotations = fetchRows(
        $conn,
        $quotationSQL,
        $types,
        $params
    );


    // --------------------------------------------------
    // 4. INITIALIZE DASHBOARD DATA
    // --------------------------------------------------

    $dashboardData = [];

    $summary = [
        'total_quotations' => 0,
        'total_amount' => 0,
        'total_received' => 0,
        'total_balance' => 0,
        'delivered' => 0,
        'pending' => 0
    ];


    // --------------------------------------------------
    // 5. FETCH DETAILS FOR EACH QUOTATION
    // --------------------------------------------------

    foreach ($quotations as $quotation) {

        $qid = intval($quotation['quotation_id']);


        // ----------------------------------------------
        // A. PRODUCTS
        // ----------------------------------------------

        $products = fetchRows(
            $conn,
            "
            SELECT *
            FROM quotation_product
            WHERE quotation_id = ?
            ORDER BY id ASC
            ",
            "i",
            [$qid]
        );


        // ----------------------------------------------
        // B. PRODUCT CHANGE HISTORY
        // ----------------------------------------------

        $productChanges = fetchRows(
            $conn,
            "
            SELECT
                qc.*,

                changed.emp_name AS changed_by_name,
                reviewed.emp_name AS reviewed_by_name

            FROM quotation_product_changes qc

            LEFT JOIN employee changed
                ON changed.emp_id = qc.changed_by_emp_id

            LEFT JOIN employee reviewed
                ON reviewed.emp_id = qc.reviewed_by_emp_id

            WHERE qc.quotation_id = ?

            ORDER BY qc.created_at ASC, qc.id ASC
            ",
            "i",
            [$qid]
        );


        // ----------------------------------------------
        // C. QUOTATION REVISION HISTORY
        // ----------------------------------------------

        $revisions = fetchRows(
            $conn,
            "
            SELECT
                qr.*,
                e.emp_name AS revised_by_name

            FROM quotation_revision qr

            LEFT JOIN employee e
                ON e.emp_id = qr.revised_by_emp_id

            WHERE qr.quotation_id = ?

            ORDER BY qr.revision_no ASC, qr.id ASC
            ",
            "i",
            [$qid]
        );


        // Decode quotation snapshots
        foreach ($revisions as &$revision) {

            $revision['quotation_snapshot'] = json_decode(
                $revision['quotation_snapshot'],
                true
            );

        }

        unset($revision);


        // ----------------------------------------------
        // D. APPROVAL / WORKFLOW HISTORY
        // ----------------------------------------------

        $workflowHistory = fetchRows(
            $conn,
            "
            SELECT
                h.*,
                e.emp_name AS action_employee_name

            FROM quotation_approval_history h

            LEFT JOIN employee e
                ON e.emp_id = h.action_by

            WHERE h.quotation_id = ?

            ORDER BY h.created_at ASC, h.history_id ASC
            ",
            "i",
            [$qid]
        );


        // ----------------------------------------------
        // E. DELIVERY DETAILS
        // ----------------------------------------------

        $deliveryDetails = fetchRows(
            $conn,
            "
            SELECT
                d.*,
                e.emp_name AS delivery_employee_name

            FROM quotation_delivery_details d

            LEFT JOIN employee e
                ON e.emp_id = d.emp_id

            WHERE d.quotation_id = ?

            ORDER BY d.delivery_id ASC
            ",
            "i",
            [$qid]
        );


        // ----------------------------------------------
        // F. DIRECT PAYMENT HISTORY
        // ----------------------------------------------

        $directPayments = fetchRows(
            $conn,
            "
            SELECT
                jp.*,
                approved.emp_name AS approved_by_name

            FROM jaysan_payment jp

            LEFT JOIN employee approved
                ON approved.emp_id = jp.approved_by

            WHERE jp.qid = ?

            ORDER BY jp.payment_id ASC
            ",
            "i",
            [$qid]
        );


        // ----------------------------------------------
        // G. ADVANCE PAYMENT HISTORY
        // Only approved original payments are included
        // ----------------------------------------------

        $advancePayments = fetchRows(
            $conn,
            "
            SELECT
                spa.advance_id,
                spa.payment_id,
                spa.amount,
                spa.qid,
                spa.cus_id,
                spa.advance_ref_id,
                spa.emp_id,
                spa.dated,

                source_advance.advance_id AS source_advance_id,
                source_advance.payment_id AS source_payment_id,

                jp.ref_no,
                jp.utr_no,
                jp.payment_date,
                jp.sts AS source_payment_status,
                jp.approved_by,
                jp.approved_date,

                allocated.emp_name AS allocated_by_name,
                approved.emp_name AS approved_by_name

            FROM sale_payment_advance spa

            INNER JOIN sale_payment_advance source_advance
                ON source_advance.advance_id = spa.advance_ref_id

            INNER JOIN jaysan_payment jp
                ON jp.payment_id = source_advance.payment_id

            LEFT JOIN employee allocated
                ON allocated.emp_id = spa.emp_id

            LEFT JOIN employee approved
                ON approved.emp_id = jp.approved_by

            WHERE spa.qid = ?
              AND spa.advance_ref_id IS NOT NULL
              AND jp.sts = 'approved'

            ORDER BY spa.dated ASC, spa.advance_id ASC
            ",
            "i",
            [$qid]
        );


        // ----------------------------------------------
        // H. PAYMENT SUMMARY
        // ----------------------------------------------

        $directPaid = 0;

        foreach ($directPayments as $payment) {

            if ($payment['sts'] === 'approved') {
                $directPaid += (float)$payment['amount'];
            }

        }

        $advanceUsed = 0;

        foreach ($advancePayments as $advance) {
            $advanceUsed += (float)$advance['amount'];
        }

        $totalReceived = $directPaid + $advanceUsed;

        $totalAmount = (float)$quotation['total_amount'];

        $balance = max(0, $totalAmount - $totalReceived);

        if ($totalReceived <= 0) {

            $paymentStatus = 'unpaid';

        } elseif ($totalReceived < $totalAmount) {

            $paymentStatus = 'partially_paid';

        } else {

            $paymentStatus = 'fully_paid';

        }


        // ----------------------------------------------
        // I. DELIVERY STATUS
        // ----------------------------------------------

        if ($quotation['section_status'] === 'delivered') {

            $deliveryStatus = 'delivered';

        } elseif (!empty($deliveryDetails)) {

            $deliveryStatus = 'dispatched';

        } else {

            $deliveryStatus = 'not_dispatched';

        }


        // ----------------------------------------------
        // J. APPLY PAYMENT / DELIVERY FILTERS
        // ----------------------------------------------

        if (
            $payment_status !== '' &&
            $payment_status !== $paymentStatus
        ) {
            continue;
        }

        if (
            $delivery_status !== '' &&
            $delivery_status !== $deliveryStatus
        ) {
            continue;
        }


        // ----------------------------------------------
        // K. ATTACH ALL QUOTATION DETAILS
        // ----------------------------------------------

        $quotation['products'] = $products;

        $quotation['product_changes'] = $productChanges;

        $quotation['revision_history'] = $revisions;

        $quotation['workflow_history'] = $workflowHistory;

        $quotation['delivery_details'] = $deliveryDetails;

        $quotation['payment_history'] = $directPayments;

        $quotation['advance_payment_history'] = $advancePayments;


        $quotation['payment_summary'] = [
            'direct_paid' => round($directPaid, 2),
            'advance_used' => round($advanceUsed, 2),
            'total_received' => round($totalReceived, 2),
            'total_amount' => round($totalAmount, 2),
            'balance' => round($balance, 2),
            'payment_status' => $paymentStatus
        ];

        $quotation['delivery_status'] = $deliveryStatus;


        // ----------------------------------------------
        // L. ADD MATCHING QUOTATION
        // ----------------------------------------------

        $dashboardData[] = $quotation;


        // ----------------------------------------------
        // M. DASHBOARD SUMMARY
        // Summary is calculated BEFORE pagination
        // ----------------------------------------------

        $summary['total_quotations']++;

        $summary['total_amount'] += $totalAmount;

        $summary['total_received'] += $totalReceived;

        $summary['total_balance'] += $balance;

        if ($deliveryStatus === 'delivered') {

            $summary['delivered']++;

        } elseif (
            !in_array($quotation['status'], ['cancelled', 'deleted'], true)
        ) {

            $summary['pending']++;

        }

    }


    // --------------------------------------------------
    // 6. TOTAL MATCHING RECORDS
    // --------------------------------------------------

    $totalFiltered = count($dashboardData);


    // --------------------------------------------------
    // 7. APPLY PAGINATION ONLY AFTER LOOP
    // --------------------------------------------------

    $paginatedData = array_slice(
        $dashboardData,
        $offset,
        $limit
    );


    // --------------------------------------------------
    // 8. FORMAT SUMMARY
    // --------------------------------------------------

    $summary['total_amount'] = round($summary['total_amount'], 2);

    $summary['total_received'] = round($summary['total_received'], 2);

    $summary['total_balance'] = round($summary['total_balance'], 2);


    // --------------------------------------------------
    // 9. RESPONSE
    // --------------------------------------------------

    echo json_encode([

        'status' => 'success',

        'summary' => $summary,

        'total_filtered' => $totalFiltered,

        'total_returned' => count($paginatedData),

        'limit' => $limit,

        'offset' => $offset,

        'data' => $paginatedData

    ], JSON_INVALID_UTF8_SUBSTITUTE);


} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([

        'status' => 'error',

        'message' => $e->getMessage()

    ], JSON_INVALID_UTF8_SUBSTITUTE);

}
?>
