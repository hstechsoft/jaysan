
<?php
/**
 * generateJobWorkOutOrder.php
 *
 * Usage:
 * generateJobWorkOutOrder.php?work_order_id=123
 */

require_once __DIR__ . '/db_head.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('X-Content-Type-Options: nosniff');

// --------------------------------------------------
// CONFIGURATION
// --------------------------------------------------

const MATERIAL_RATE = 1.00;
const OUTPUT_RATE = 1.00;
const JOB_WORK_RATE = 0.00;

const JAYSAN_GODOWN_NAME = 'Assembly'; // Change to actual Jaysan godown
const BATCH_NAME = 'Primary Batch';
const COUNTRY_NAME = 'India';

// --------------------------------------------------
// HELPERS
// --------------------------------------------------

function failRequest(string $message, int $status = 400): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

function tallyNumber(float $number): string
{
    return number_format($number, 2, '.', '');
}

function tallyQty(float $qty, string $unit): string
{
    $qtyText = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');

    return $qtyText . ' ' . $unit;
}

function tallyItemName(array $part): string
{
    $alias = trim((string)($part['alias_name'] ?? ''));

    return $alias !== ''
        ? $alias
        : trim((string)$part['part_name']);
}

// --------------------------------------------------
// VALIDATE INPUT
// --------------------------------------------------

if (!isset($conn) || !($conn instanceof mysqli)) {
    failRequest('Database connection $conn is not available. Check db_head.php.', 500);
}

// $workOrderId = filter_input(INPUT_GET, 'work_order_id', FILTER_VALIDATE_INT);
$workOrderId = 548;
if (!$workOrderId || $workOrderId <= 0) {
    failRequest('Invalid work_order_id.');
}

// --------------------------------------------------
// 1. LOAD WORK ORDER, VENDOR AND OUTPUT PART
// --------------------------------------------------

$sql = "
    SELECT
        wo.work_order_id,
        wo.work_order_no,
        wo.work_order_type,
        wo.godown,
        wo.dep,
        wo.sec,
        wo.qty,
        wo.completed_qty,
        wo.status,

        c.creditor_id,
        c.creditor_name,
        c.creditor_phone,
        c.creditor_mobile,
        c.creditor_gst,
        c.creditors_addr,
        c.state_name,

        dep.dep_name,
        ds.sec_name,

        d.process_id AS demand_process_id,

        pw.final_process_id,

        COALESCE(fp.output_part, pw.output_part) AS output_part_id,

        output_part.part_name AS output_part_name,
        output_part.alias_name AS output_alias_name,
        output_part.baseunits AS output_unit

    FROM work_order wo

    INNER JOIN creditors c
        ON c.creditor_id = wo.godown

    LEFT JOIN department dep
        ON dep.dep_id = wo.dep
       AND dep.godown_id = wo.godown

    LEFT JOIN dep_section ds
        ON ds.dep_sec_id = wo.sec
       AND ds.dep_id = wo.dep

    INNER JOIN demand d
        ON d.demand_id = wo.demand_id

    INNER JOIN process_wel_tbl pw
        ON pw.process_id = d.process_id

    LEFT JOIN process_wel_tbl fp
        ON fp.process_id = pw.final_process_id

    LEFT JOIN parts_tbl output_part
        ON output_part.part_id = COALESCE(fp.output_part, pw.output_part)

    WHERE wo.work_order_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    failRequest('Work order query preparation failed: ' . $conn->error, 500);
}

$stmt->bind_param('i', $workOrderId);
$stmt->execute();

$result = $stmt->get_result();
$workOrder = $result->fetch_assoc();

$stmt->close();

if (!$workOrder) {
    failRequest('Work order not found or vendor mapping is incorrect.', 404);
}

// if ($workOrder['work_order_type'] !== 'EXTERNAL') {
//     failRequest('Only EXTERNAL work orders can generate this Job Work Out Order.');
// }

if (!in_array($workOrder['status'], ['OPEN', 'PARTIAL'], true)) {
    failRequest('This work order is not open for job work.');
}

if (empty($workOrder['output_part_id'])) {
    failRequest('Output part is not configured for this process.');
}

if (empty($workOrder['output_unit'])) {
    failRequest('Output part base unit is missing.');
}

$vendorName = trim($workOrder['creditor_name']);

if ($vendorName === '') {
    failRequest('Vendor name is missing.');
}

$outputQty = (float)$workOrder['qty'];

if ($outputQty <= 0) {
    failRequest('Work order quantity must be greater than zero.');
}

// --------------------------------------------------
// 2. LOAD BOM INPUT PARTS
// --------------------------------------------------

$sql = "
    SELECT
        iwp.id,
        iwp.input_part_id,
        iwp.previous_process_id,
        iwp.qty AS bom_qty,

        p.part_name,
        p.alias_name,
        p.baseunits

    FROM input_wel_parts iwp

    LEFT JOIN parts_tbl p
        ON p.part_id = iwp.input_part_id

    WHERE iwp.process_id = ?

    ORDER BY iwp.id
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    failRequest('BOM query preparation failed: ' . $conn->error, 500);
}

$processId = (int)$workOrder['demand_process_id'];

$stmt->bind_param('i', $processId);
$stmt->execute();

$result = $stmt->get_result();

$components = [];

while ($row = $result->fetch_assoc()) {

    // This first version supports physical part inputs.
    // It does not recursively resolve process-only BOM rows.

    if (empty($row['input_part_id'])) {
        failRequest(
            'BOM row ' . $row['id'] .
            ' has no input_part_id. Process-only BOM resolution is not implemented yet.'
        );
    }

    if (empty($row['part_name']) || empty($row['baseunits'])) {
        failRequest(
            'Part name or base unit is missing for part ID ' .
            $row['input_part_id']
        );
    }

    $bomQty = (float)$row['bom_qty'];

    if ($bomQty <= 0) {
        failRequest('Invalid BOM quantity for BOM row ' . $row['id']);
    }

    // Material quantity = BOM quantity x work order quantity
    $requiredQty = $bomQty * $outputQty;

    $unit = trim((string)$row['baseunits']);
    $itemName = tallyItemName($row);

    $components[] = [
        'stock_item' => $itemName,
        'qty' => $requiredQty,
        'unit' => $unit,
        'rate' => MATERIAL_RATE,
        'amount' => $requiredQty * MATERIAL_RATE
    ];
}

$stmt->close();

if (count($components) === 0) {
    failRequest('No BOM input parts found for this process.');
}

// --------------------------------------------------
// 3. BUILD OUTPUT ITEM
// --------------------------------------------------

$outputPart = [
    'part_name' => $workOrder['output_part_name'],
    'alias_name' => $workOrder['output_alias_name']
];

$outputItemName = tallyItemName($outputPart);
$outputUnit = trim((string)$workOrder['output_unit']);

$outputAmount = $outputQty * OUTPUT_RATE;

// --------------------------------------------------
// 4. BUILD VOUCHER COMPONENT LIST
// --------------------------------------------------

$voucherComponents = [];

foreach ($components as $component) {

    $qtyText = tallyQty(
        $component['qty'],
        $component['unit']
    );

    $rateText = tallyNumber($component['rate'])
        . '/'
        . $component['unit'];

    $amount = round($component['amount'], 2);

    $voucherComponents[] = [
        'StockItem' => $component['stock_item'],
        'DebitorCredit' => 'CR',
        'NatureofComponent' => 'Pending to Issue',

        'BilledQty' => $qtyText,
        'AcutalQty' => $qtyText,

        'Rate' => $rateText,
        'Discount' => 0,
        'Amount' => $amount,

        'BatchAllocations' => [
            [
                'BatchName' => BATCH_NAME,
                'GodownName' => $vendorName,

                'BatchBilledQty' => $qtyText,
                'BatchActualQty' => $qtyText,

                'BatchRate' => $rateText,
                'BatchDiscount' => 0,
                'Amount' => $amount
            ]
        ]
    ];
}

// --------------------------------------------------
// 5. BUILD INVENTORY ENTRIES
// --------------------------------------------------

$outputQtyText = tallyQty($outputQty, $outputUnit);

$outputRateText = tallyNumber(OUTPUT_RATE)
    . '/'
    . $outputUnit;

$outputAmount = round($outputAmount, 2);

$inventoryEntries = [
    [
        'StockItem' => $outputItemName,
        'DebitorCredit' => 'DR',

        'EI_JWORate' => ' ',
        'EI_JWOValue' => ' ',

        'BilledQty' => $outputQtyText,
        'AcutalQty' => $outputQtyText,

        'Rate' => $outputRateText,
        'Discount' => 0,

        'Amount' => -$outputAmount,

        'BatchAllocations' => [
            [
                'BatchName' => BATCH_NAME,
                'GodownName' => JAYSAN_GODOWN_NAME,

                'VCH_JWORate' => ' ',
                'VCH_JWOValue' => ' ',
                'VCH_JWOTotCompVal' => '',

                'BatchBilledQty' => $outputQtyText,
                'BatchActualQty' => $outputQtyText,

                'BatchRate' => $outputRateText,
                'BatchDiscount' => 0,

                'Amount' => -$outputAmount,

                'VoucherComponentList' => $voucherComponents
            ]
        ]
    ]
];

// --------------------------------------------------
// 6. VOUCHER TOTAL AND LEDGER
// --------------------------------------------------

// First version: job-work charges are zero.
// TotalAmount follows the output item value.

$totalAmount = $outputAmount;

$ledgerDetails = [
    [
        'Ledgername' => $vendorName,
        'DebitorCredit' => 'CR',
        'Amount' => $totalAmount,

        'BillWiseDetails' => [
            [
                'BillType' => 'On Account',
                'BillAmount' => $totalAmount
            ]
        ]
    ]
];

// --------------------------------------------------
// 7. BUILD FINAL JSON
// --------------------------------------------------

$voucherNo = !empty($workOrder['work_order_no'])
    ? $workOrder['work_order_no']
    : (string)$workOrder['work_order_id'];

$voucherDate = date('d-M-y');

$address = trim((string)$workOrder['creditors_addr']);
$state = trim((string)$workOrder['state_name']);

$phone = trim((string)$workOrder['creditor_mobile']);

if ($phone === '') {
    $phone = trim((string)$workOrder['creditor_phone']);
}

$voucher = [
    'SalTime' => 'NULL',

    'VoucherTypeName' => 'Job Work Out Order',

    'VchNo' => (string)$voucherNo,
    'Date' => $voucherDate,
    'EffectiveDate' => $voucherDate,

    'StateBuyer' => 'NULL',
    'Cancel' => 'NULL',
    'Refund' => 'NULL',

    'CustomerName' => $vendorName,
    'MailingName' => $vendorName,

    'CustomerWebID' => 'NULL',
    'CustomerTallyID' => 'NULL',

    'BillingAddress' => $address,
    'ConsigneeName' => $vendorName,
    'ShippingAddress' => $address,

    'BillingPinCode' => 'NULL',
    'ShippingPinCode' => 'NULL',

    'BillingPhoneNo' => $phone !== '' ? $phone : 'NULL',
    'ShippingPhoneNo' => $phone !== '' ? $phone : 'NULL',

    'TotalAmount' => $totalAmount,

    'SalesTallyID' => 'NULL',
    'WebID' => 'NULL',
    'Action' => 'NULL',

    'BillingState' => $state,
    'BillingCountry' => COUNTRY_NAME,
    'ShippingState' => $state,
    'ShippingCountry' => COUNTRY_NAME,

    'Inventory Entries' => $inventoryEntries,
    'Ledgerdetails' => $ledgerDetails
];

$finalJson = [
    'Voucher' => [$voucher]
];

// --------------------------------------------------
// 8. DOWNLOAD JSON
// --------------------------------------------------

$json = json_encode(
    $finalJson,
    JSON_PRETTY_PRINT |
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);

if ($json === false) {
    failRequest('JSON generation failed: ' . json_last_error_msg(), 500);
}

$fileName = 'JobWorkOutOrder_' . $voucherNo . '.json';

header('Content-Type: application/json; charset=utf-8');
header(
    'Content-Disposition: attachment; filename="' .
    preg_replace('/[^A-Za-z0-9_.-]/', '_', $fileName) .
    '"'
);

header('Content-Length: ' . strlen($json));

echo $json;
exit;
