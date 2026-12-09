<?php
/**
 * Job Out Material In - Tally JSON generator
 *
 * URL: job_out_material_in.php?in_dc_id=123
 * Requires db_head.php to create a MySQLi connection named $conn.
 */

require_once __DIR__ . '/db_head.php';

error_reporting(E_ALL);
ini_set('display_errors', '1');

const TALLY_STORE_GODOWN = 'Store';
const TALLY_BATCH_NAME = 'Primary Batch';
const TALLY_COUNTRY = 'India';
const TALLY_DEFAULT_STATE = 'Tamil Nadu';

function failRequest(string $message, int $status = 400): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_PRETTY_PRINT);
    exit;
}

function cleanText($value, string $fallback = 'NULL'): string
{
    $value = trim((string)($value ?? ''));
    return $value === '' ? $fallback : $value;
}

function qtyText(float $qty, string $unit): string
{
    return rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') . ' ' . ($unit ?: 'Nos');
}

function rateText(float $rate, string $unit): string
{
    return number_format($rate, 2, '.', '') . '/' . ($unit ?: 'Nos');
}

function resolvePart(mysqli $conn, ?int $partId, ?int $processId): ?array
{
    if ($partId) {
        $stmt = $conn->prepare(
            "SELECT part_id, part_name, baseunits, tally_part
             FROM parts_tbl WHERE part_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $partId);
    } elseif ($processId) {
        // part_pre_process_id is a process_id. Resolve to its final process output part.
        $stmt = $conn->prepare(
            "SELECT p.part_id, p.part_name, p.baseunits, p.tally_part
             FROM process_wel_tbl source_process
             INNER JOIN process_wel_tbl final_process
                ON final_process.process_id =
                   COALESCE(source_process.final_process_id, source_process.process_id)
             INNER JOIN parts_tbl p ON p.part_id = final_process.output_part
             WHERE source_process.process_id = ?
             LIMIT 1"
        );
        $stmt->bind_param('i', $processId);
    } else {
        return null;
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $part = $result->fetch_assoc() ?: null;
    $stmt->close();
    return $part;
}

$inDcId = filter_input(INPUT_GET, 'in_dc_id', FILTER_VALIDATE_INT);
if (!$inDcId) {
    failRequest('Pass a valid in_dc_id.');
}

// in_dc.godown identifies the vendor.
$stmt = $conn->prepare(
    "SELECT inc.*, vendor.creditor_id AS vendor_id,
            vendor.creditor_name, vendor.creditors_addr,
            vendor.creditor_phone, vendor.creditor_mobile,
            vendor.creditor_gst, vendor.state_name
     FROM in_dc inc
     INNER JOIN creditors vendor ON vendor.creditor_id = inc.godown
     WHERE inc.in_dc_id = ?
     LIMIT 1"
);
$stmt->bind_param('i', $inDcId);
$stmt->execute();
$inDc = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$inDc) {
    failRequest('Incoming delivery challan not found, or its vendor godown is invalid.', 404);
}

// part_id is the finished part received from the vendor.
// part_pre_process_id is a process_id and is only used as a fallback
// when part_id is NULL. We do not create separate semi-finished stock entries.
$stmt = $conn->prepare(
    "SELECT in_dc_part_id, part_id, part_pre_process_id, rate, qty
     FROM in_dc_parts
     WHERE in_dc_id = ?
     ORDER BY in_dc_part_id"
);
$stmt->bind_param('i', $inDcId);
$stmt->execute();
$rows = $stmt->get_result();

$inventory = [];
$totalAmount = 0.0;

while ($row = $rows->fetch_assoc()) {
    $part = resolvePart(
        $conn,
        $row['part_id'] !== null ? (int)$row['part_id'] : null,
        $row['part_pre_process_id'] !== null ? (int)$row['part_pre_process_id'] : null
    );

    if (!$part) {
        $stmt->close();
        failRequest('Could not resolve the finished part for in_dc_parts row ID ' . $row['in_dc_part_id'] . '.');
    }

    $stockItem = cleanText($part['tally_part'] ?: $part['part_name'], 'Unnamed Stock Item');
    $unit = cleanText($part['baseunits'], 'Nos');
    $qty = (float)$row['qty'];
    $rate = (float)$row['rate'];

    if ($qty <= 0) {
        $stmt->close();
        failRequest('Quantity must be greater than zero for incoming part row ' . $row['in_dc_part_id'] . '.');
    }

    $amount = round($qty * $rate, 2);
    $totalAmount += $amount;
    $quantityText = qtyText($qty, $unit);
    $itemRateText = rateText($rate, $unit);

    // CR: finished goods leave the vendor's godown.
    $inventory[] = [
        'StockItem' => $stockItem,
        'DebitorCredit' => 'CR',
        'EI_JWORate' => ' ',
        'EI_JWOValue' => ' ',
        'BilledQty' => $quantityText,
        'AcutalQty' => $quantityText,
        'Rate' => $itemRateText,
        'Discount' => 0,
        'Amount' => $amount,
        'BatchAllocations' => [[
            'BatchName' => TALLY_BATCH_NAME,
            'GodownName' => cleanText($inDc['creditor_name']),
            'VCH_JWORate' => ' ',
            'VCH_JWOValue' => ' ',
            'VCH_JWOTotCompVal' => '',
            'BatchBilledQty' => $quantityText,
            'BatchActualQty' => $quantityText,
            'BatchRate' => $itemRateText,
            'BatchDiscount' => 0,
            'Amount' => $amount
        ]]
    ];

    // DR: finished goods are received into Jaysan Store.
    $inventory[] = [
        'StockItem' => $stockItem,
        'DebitorCredit' => 'DR',
        'EI_JWORate' => ' ',
        'EI_JWOValue' => ' ',
        'BilledQty' => $quantityText,
        'AcutalQty' => $quantityText,
        'Rate' => $itemRateText,
        'Discount' => 0,
        'Amount' => -$amount,
        'BatchAllocations' => [[
            'BatchName' => TALLY_BATCH_NAME,
            'GodownName' => TALLY_STORE_GODOWN,
            'VCH_JWORate' => ' ',
            'VCH_JWOValue' => ' ',
            'VCH_JWOTotCompVal' => '',
            'BatchBilledQty' => $quantityText,
            'BatchActualQty' => $quantityText,
            'BatchRate' => $itemRateText,
            'BatchDiscount' => 0,
            'Amount' => -$amount
        ]]
    ];
}
$stmt->close();

if (!$inventory) {
    failRequest('No finished parts found in this incoming delivery challan.');
}

$vendorName = cleanText($inDc['creditor_name']);
$address = cleanText($inDc['creditors_addr']);
$phone = cleanText($inDc['creditor_mobile'] ?: $inDc['creditor_phone']);
$state = cleanText($inDc['state_name'], TALLY_DEFAULT_STATE);
$date = date('d-M-y', strtotime($inDc['dc_date']));

$voucher = [
    'SalTime' => 'NULL',
    'VoucherTypeName' => 'Job Out Material In',
    'VchNo' => cleanText($inDc['in_dc_no']),
    'Date' => $date,
    'EffectiveDate' => $date,
    'ReferenceDate' => $date,
    'StateBuyer' => 'NULL',
    'Cancel' => 'NULL',
    'Refund' => 'REFUNDED',
    'CustomerName' => $vendorName,
    'MailingName' => $vendorName,
    'CustomerWebID' => 'NULL',
    'CustomerTallyID' => 'NULL',
    'BillingAddress' => $address,
    'ConsigneeName' => $vendorName,
    'ShippingAddress' => $address,
    'BillingPinCode' => 'NULL',
    'ShippingPinCode' => 'NULL',
    'BillingPhoneNo' => $phone,
    'ShippingPhoneNo' => $phone,
    'TotalAmount' => round($totalAmount, 2),
    'SalesTallyID' => 'NULL',
    'WebID' => 'NULL',
    'Action' => 'NULL',
    'BillingState' => $state,
    'BillingCountry' => TALLY_COUNTRY,
    'ShippingState' => $state,
    'ShippingCountry' => TALLY_COUNTRY,
    'Inventory Entries' => $inventory,
    'Ledgerdetails' => [[
        'Ledgername' => $vendorName,
        'DebitorCredit' => 'DR',
        'Amount' => round($totalAmount, 2),
        'BillWiseDetails' => [[
            'BillType' => 'On Account',
            'BillAmount' => round($totalAmount, 2)
        ]]
    ]]
];

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="JobOutMaterialIn_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string)$inDc['in_dc_no']) . '.json"');
echo json_encode(['Voucher' => [$voucher]], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
