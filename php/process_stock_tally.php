<?php
/**
 * Process Stock Tally JSON generator
 * URL: process_stock_tally.php?transaction_id=123
 * Requires db_head.php to create a MySQLi connection named $conn.
 * Generates the custom JSON shape from the supplied Tally samples.
 * Does NOT mark tally_done=1: generating JSON is not proof of Tally upload.
 */

require_once __DIR__ . '/db_head.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

const TALLY_BATCH_NAME = 'Primary Batch';
const TALLY_DEFAULT_GODOWN = 'Store';

function failRequest(string $message, int $status = 400): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

function cleanText($value, string $fallback = 'NULL'): string
{
    $value = trim((string)($value ?? ''));
    return $value === '' ? $fallback : $value;
}

function quantityText(float $qty, string $unit): string
{
    $formatted = abs($qty - round($qty)) < 0.0000001
        ? number_format($qty, 0, '.', '')
        : number_format($qty, 3, '.', '');
    return $formatted . ' ' . ($unit !== '' ? $unit : 'Nos');
}

$transactionId = filter_input(INPUT_GET, 'transaction_id', FILTER_VALIDATE_INT);
if (!$transactionId || $transactionId <= 0) {
    failRequest('Pass a valid transaction_id.');
}

// voucher_type is explicit; do not guess it from item counts.
$headerStmt = $conn->prepare(
    "SELECT transaction_id, process_id, work_order_id, emp_id,
            transaction_date, voucher_type, tally_done
     FROM process_stock_transaction
     WHERE transaction_id = ? LIMIT 1"
);
$headerStmt->bind_param('i', $transactionId);
$headerStmt->execute();
$transaction = $headerStmt->get_result()->fetch_assoc();
$headerStmt->close();

if (!$transaction) {
    failRequest('Production transaction not found.', 404);
}
if ((int)$transaction['tally_done'] === 1) {
    failRequest('This transaction is already marked as uploaded to Tally. Do not upload it again.', 409);
}

$voucherType = trim((string)$transaction['voucher_type']);
if (!in_array($voucherType, ['Stock Journal', 'Manufacturing Journal'], true)) {
    failRequest('voucher_type must be Stock Journal or Manufacturing Journal.');
}
if (empty($transaction['transaction_date'])) {
    failRequest('transaction_date is missing for this transaction.');
}
$dateTimestamp = strtotime((string)$transaction['transaction_date']);
if ($dateTimestamp === false) {
    failRequest('Invalid transaction_date.');
}
$voucherDate = date('d-M-y', $dateTimestamp);

// godown_id is expected to reference creditors.creditor_id. NULL => Store.
$itemStmt = $conn->prepare(
    "SELECT i.item_id, i.entry_type, i.part_id, i.actual_qty, i.godown_id,
            p.part_name, p.baseunits, p.tally_part,
            c.creditor_name AS godown_name
     FROM process_stock_transaction_items i
     INNER JOIN parts_tbl p ON p.part_id = i.part_id
     LEFT JOIN creditors c ON c.creditor_id = i.godown_id
     WHERE i.transaction_id = ?
     ORDER BY i.item_id"
);
$itemStmt->bind_param('i', $transactionId);
$itemStmt->execute();
$result = $itemStmt->get_result();

$inventoryOut = [];
$inventoryIn = [];
while ($item = $result->fetch_assoc()) {
    $entryType = strtoupper(trim((string)$item['entry_type']));
    if (!in_array($entryType, ['CONSUMED', 'PRODUCED'], true)) {
        $itemStmt->close();
        failRequest('Invalid entry_type in transaction item ID ' . $item['item_id'] . '.');
    }

    $qty = (float)$item['actual_qty'];
    if (!is_finite($qty) || $qty <= 0) {
        $itemStmt->close();
        failRequest('actual_qty must be greater than zero for transaction item ID ' . $item['item_id'] . '.');
    }

    $unit = cleanText($item['baseunits'], 'Nos');
    $stockItem = cleanText(
        ($item['tally_part'] !== null && trim((string)$item['tally_part']) !== '')
            ? $item['tally_part'] : $item['part_name'],
        'Unnamed Stock Item'
    );
    $godownName = cleanText($item['godown_name'], TALLY_DEFAULT_GODOWN);
    $qtyString = quantityText($qty, $unit);

    // Field names and spelling match the uploaded samples (including AcutalQty).
    $entry = [
        'StockItem' => $stockItem,
        'DebitorCredit' => ($entryType === 'CONSUMED' ? 'CR' : 'DR'),
        'BilledQty' => $qtyString,
        'AcutalQty' => $qtyString,
        'Discount' => 0,
        'BatchAllocations' => [[
            'BatchName' => TALLY_BATCH_NAME,
            'GodownName' => $godownName,
            'BatchBilledQty' => $qtyString,
            'BatchActualQty' => $qtyString,
            'BatchDiscount' => 0
        ]]
    ];

    if ($entryType === 'CONSUMED') {
        $inventoryOut[] = $entry;
    } else {
        $inventoryIn[] = $entry;
    }
}
$itemStmt->close();

if (!$inventoryOut) {
    failRequest('No CONSUMED items found for this transaction.');
}
if (!$inventoryIn) {
    failRequest('No PRODUCED items found for this transaction.');
}

// Header structure follows the two uploaded custom JSON samples.
$voucher = [
    'SalTime' => 'NULL',
    'VoucherTypeName' => $voucherType,
    'VchNo' => (string)$transaction['transaction_id'],
    'Date' => $voucherDate,
    'EffectiveDate' => $voucherDate,
    'StateBuyer' => 'NULL',
    'Cancel' => 'NULL',
    'Refund' => 'REFUNDED',
    'CustomerName' => 'NULL',
    'CustomerWebID' => 'NULL',
    'CustomerTallyID' => 'NULL',
    'BillingAddress' => 'NULL',
    'ConsigneeName' => 'NULL',
    'ShippingAddress' => 'NULL',
    'BillingPinCode' => 'NULL',
    'ShippingPinCode' => 'NULL',
    'BillingPhoneNo' => 'NULL',
    'ShippingPhoneNo' => 'NULL',
    'TotalAmount' => 0,
    'SalesTallyID' => 'NULL',
    'WebID' => 'NULL',
    'Action' => 'NULL',
    'Inventory Entries Out' => $inventoryOut,
    'Inventory Entries In' => $inventoryIn
];

if ($voucherType === 'Manufacturing Journal') {
    // Present in the supplied Manufacturing Journal sample only.
    $voucher['ReferenceDate'] = $voucherDate;
    $voucher['Ledgerdetails'] = [[ 'DebitorCredit' => 'DR' ]];
    // Keep ReferenceDate beside Date/EffectiveDate as in the sample.
    $referenceDate = $voucher['ReferenceDate'];
    unset($voucher['ReferenceDate']);
    $voucher = array_slice($voucher, 0, 5, true)
        + ['ReferenceDate' => $referenceDate]
        + array_slice($voucher, 5, null, true);
}

$json = json_encode(
    ['Voucher' => [$voucher]],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
);

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $voucherType) . '_' . $transactionId . '.json"');
echo $json;
