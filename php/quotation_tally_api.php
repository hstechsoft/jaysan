
<?php

/**
 * JAYSAN ERP - Tally Quotation JSON Generator
 *
 * URL:
 * quotation_tally_api.php?quotation_id=123
 *
 * Requires:
 * db_head.php to create MySQLi connection named $conn.
 *
 * Eligible section_status:
 * dispatch
 * delivered
 *
 * Generates Tally quotation JSON.
 * Does NOT mark quotation as uploaded to Tally.
 */

require_once __DIR__ . '/db_head.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => 'MySQLi connection $conn not found in db_head.php.'
    ], JSON_PRETTY_PRINT);

    exit;
}

$conn->set_charset('utf8mb4');


/*
|--------------------------------------------------------------------------
| TALLY CONFIGURATION
|--------------------------------------------------------------------------
*/

const TALLY_VOUCHER_TYPE = 'QUOTATIONS';

const TALLY_BATCH_NAME = 'Primary Batch';

const TALLY_DEFAULT_GODOWN = 'Store';

const TALLY_SALES_LEDGER = 'Gst Sales';

const TALLY_CUSTOMER_BILL_TYPE = 'On Account';

const TALLY_IGST_LEDGER_PREFIX = 'Output Igst @';

const TALLY_CGST_LEDGER_PREFIX = 'Output Cgst @';

const TALLY_SGST_LEDGER_PREFIX = 'Output Sgst @';

const TALLY_ROUND_OFF_LEDGER = 'Round Off';


/*
|--------------------------------------------------------------------------
| RESPONSE HELPERS
|--------------------------------------------------------------------------
*/

function failRequest(string $message, int $status = 400): void
{
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => $message
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    exit;
}


/*
|--------------------------------------------------------------------------
| TEXT HELPERS
|--------------------------------------------------------------------------
*/

function cleanText($value, string $fallback = 'NULL'): string
{
    $value = trim((string)($value ?? ''));

    return $value === '' ? $fallback : $value;
}


function moneyRound(float $amount): float
{
    return round($amount, 2);
}


function formatTallyDate($date): string
{
    if (empty($date)) {
        return 'NULL';
    }

    $timestamp = strtotime((string)$date);

    if ($timestamp === false) {
        return 'NULL';
    }

    return date('j-M-y', $timestamp);
}


function quantityText(float $qty, string $unit): string
{
    $formatted = abs($qty - round($qty)) < 0.0000001
        ? number_format($qty, 0, '.', '')
        : number_format($qty, 3, '.', '');

    return $formatted . ' ' . ($unit !== '' ? $unit : 'Nos');
}


/*
|--------------------------------------------------------------------------
| COLUMN HELPERS
|--------------------------------------------------------------------------
*/

function getTableColumns(mysqli $conn, string $table): array
{
    $columns = [];

    $result = $conn->query("SHOW COLUMNS FROM `$table`");

    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['Field'];
    }

    return $columns;
}


function getFirstExistingColumn(
    array $columns,
    array $possibleColumns
): ?string {
    foreach ($possibleColumns as $column) {
        if (in_array($column, $columns, true)) {
            return $column;
        }
    }

    return null;
}


/*
|--------------------------------------------------------------------------
| GET FIRST NON-NULL VALUE
|--------------------------------------------------------------------------
*/

function getFirstNonNullValue(
    array $row,
    array $possibleColumns,
    $fallback = null
) {
    foreach ($possibleColumns as $column) {
        if (
            array_key_exists($column, $row) &&
            $row[$column] !== null
        ) {
            return $row[$column];
        }
    }

    return $fallback;
}


/*
|--------------------------------------------------------------------------
| PRODUCT MASTER
|--------------------------------------------------------------------------
*/

function getProductName(mysqli $conn, int $partId): string
{
    if ($partId <= 0) {
        return 'Unnamed Stock Item';
    }

    $columns = getTableColumns($conn, 'parts_tbl');

    $nameColumn = getFirstExistingColumn(
        $columns,
        [
            'part_name',
            'tally_part',
            'part_description'
        ]
    );

    if (!$nameColumn || !in_array('part_id', $columns, true)) {
        return 'Part ID ' . $partId;
    }

    $sql = "
        SELECT `$nameColumn`
        FROM parts_tbl
        WHERE part_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param('i', $partId);

    $stmt->execute();

    $result = $stmt->get_result();

    $row = $result->fetch_assoc();

    $stmt->close();

    return cleanText(
        $row[$nameColumn] ?? null,
        'Part ID ' . $partId
    );
}


/*
|--------------------------------------------------------------------------
| GODOWN MASTER
|--------------------------------------------------------------------------
*/

function getGodownName(mysqli $conn, int $godownId): string
{
    if ($godownId <= 0) {
        return TALLY_DEFAULT_GODOWN;
    }

    $columns = getTableColumns(
        $conn,
        'internal_godown'
    );

    $idColumn = getFirstExistingColumn(
        $columns,
        [
            'internal_godown_id'
        ]
    );

    $nameColumn = getFirstExistingColumn(
        $columns,
        [
            'internal_godown_name',
            'godown_name',
            'name'
        ]
    );

    if (!$idColumn || !$nameColumn) {
        return TALLY_DEFAULT_GODOWN;
    }

    $sql = "
        SELECT `$nameColumn`
        FROM internal_godown
        WHERE `$idColumn` = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param('i', $godownId);

    $stmt->execute();

    $result = $stmt->get_result();

    $row = $result->fetch_assoc();

    $stmt->close();

    return cleanText(
        $row[$nameColumn] ?? null,
        TALLY_DEFAULT_GODOWN
    );
}


/*
|--------------------------------------------------------------------------
| GET QUOTATION HEADER
|--------------------------------------------------------------------------
*/

$quotationId = filter_input(
    INPUT_GET,
    'quotation_id',
    FILTER_VALIDATE_INT
);

if (!$quotationId || $quotationId <= 0) {
    failRequest('Pass a valid quotation_id.');
}


/*
|--------------------------------------------------------------------------
| FETCH QUOTATION
|--------------------------------------------------------------------------
*/

$headerStmt = $conn->prepare(
    "SELECT
        q.*,

        /* Billing State and Country */
        billing_state.state AS billing_state_name,
        billing_country.country AS billing_country_name,

        /* Shipping State and Country */
        shipping_state.state AS shipping_state_name,
        shipping_country.country AS shipping_country_name

    FROM quotation q

    /* Billing Customer */
    LEFT JOIN customer billing_customer
        ON billing_customer.cus_id = q.cus_id

    LEFT JOIN states billing_state
        ON billing_state.state_id = billing_customer.cus_state_id

    LEFT JOIN countries billing_country
        ON billing_country.country_id = billing_state.country_id

    /* Shipping Customer */
    LEFT JOIN customer shipping_customer
        ON shipping_customer.cus_id = q.ship_to_cus_id

    LEFT JOIN states shipping_state
        ON shipping_state.state_id = shipping_customer.cus_state_id

    LEFT JOIN countries shipping_country
        ON shipping_country.country_id = shipping_state.country_id

    WHERE q.quotation_id = ?
    LIMIT 1"
);

$headerStmt->bind_param('i', $quotationId);
$headerStmt->execute();

$quotation = $headerStmt->get_result()->fetch_assoc();

$headerStmt->close();


if (!$quotation) {
    failRequest(
        'Quotation not found or section_status is not dispatch/delivered.',
        404
    );
}


/*
|--------------------------------------------------------------------------
| VALIDATE QUOTATION
|--------------------------------------------------------------------------
*/

if (empty($quotation['quotation_no'])) {
    failRequest('quotation_no is missing.');
}

if (empty($quotation['dated'])) {
    failRequest('Quotation dated field is missing.');
}

$dateTimestamp = strtotime(
    (string)$quotation['dated']
);

if ($dateTimestamp === false) {
    failRequest('Invalid quotation date.');
}

$voucherDate = formatTallyDate(
    $quotation['dated']
);


/*
|--------------------------------------------------------------------------
| VOUCHER NUMBER
|--------------------------------------------------------------------------
*/

$voucherNumber = cleanText(
    getFirstNonNullValue(
        $quotation,
        [
            'tally_quotation_no',
            'quotation_no'
        ]
    ),
    'NULL'
);


/*
|--------------------------------------------------------------------------
| CUSTOMER DETAILS
|--------------------------------------------------------------------------
*/

$customerName = cleanText(
    $quotation['cus_name'] ?? null
);

$customerPhone = cleanText(
    $quotation['cus_phone'] ?? null
);

$customerAddress = cleanText(
    $quotation['cus_addr'] ?? null
);

$customerGST = cleanText(
    $quotation['cus_gst'] ?? null
);

$customerPinCode = cleanText(
    $quotation['cus_pincode'] ?? null
);


/*
|--------------------------------------------------------------------------
| SHIPPING DETAILS
|--------------------------------------------------------------------------
*/

$shipToName = cleanText(
    $quotation['ship_to_name'] ?? null
);

$shipToPhone = cleanText(
    $quotation['ship_to_phone'] ?? null
);

$shipToAddress = cleanText(
    $quotation['ship_to_addr'] ?? null
);

$shipToGST = cleanText(
    $quotation['ship_to_gst'] ?? null
);

$shipToPinCode = cleanText(
    $quotation['ship_to_pincode'] ?? null
);


/*
|--------------------------------------------------------------------------
| STATE AND COUNTRY
|--------------------------------------------------------------------------
*/

$billingCountry = cleanText(
    $quotation['billing_country_name'] ?? '',
    'NULL'
);

$shippingCountry = cleanText(
    $quotation['shipping_country_name'] ?? '',
    'NULL'
);

$shippingState = cleanText(
    $quotation['shipping_state_name'] ?? '',
    'NULL'  
);

/*
 * quotation.state is an enum ('within', 'outside'),
 * not the actual state name.
 *
 * BillingState should be mapped from the correct state master
 * when its schema is confirmed.
 */

$billingState = cleanText(
    $quotation['billing_state_name'] ?? '',
    'NULL'
);


/*
|--------------------------------------------------------------------------
| TAX TYPE
|--------------------------------------------------------------------------
*/

$stateType = strtolower(
    trim((string)($quotation['state'] ?? 'within'))
);

$taxType = ($stateType === 'outside')
    ? 'IGST'
    : 'CGST_SGST';


/*
|--------------------------------------------------------------------------
| FETCH QUOTATION PRODUCTS
|--------------------------------------------------------------------------
*/

$itemStmt = $conn->prepare("
    SELECT *
    FROM quotation_product
    WHERE quotation_id = ?
    ORDER BY id ASC
");

$itemStmt->bind_param(
    'i',
    $quotationId
);

$itemStmt->execute();

$itemResult = $itemStmt->get_result();


/*
|--------------------------------------------------------------------------
| INVENTORY ENTRIES
|--------------------------------------------------------------------------
*/

$inventoryEntries = [];

$baseAmount = 0.00;

$gstTotal = 0.00;

$gstBaseByRate = [];


while ($item = $itemResult->fetch_assoc()) {

    /*
    |--------------------------------------------------------------------------
    | PART ID
    |--------------------------------------------------------------------------
    */

    $partId = (int)getFirstNonNullValue(
        $item,
        [
            'final_part_id',
            'store_part_id',
            'pro_head_part_id',
            'original_part_id',
            'part_id'
        ],
        0
    );

    if ($partId <= 0) {
        $itemStmt->close();

        failRequest(
            'Part ID is missing in quotation product ID ' .
                $item['id'] . '.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PRICE
    |--------------------------------------------------------------------------
    */

    $price = (float)getFirstNonNullValue(
        $item,
        [
            'price',
            'quotation_part_price',
            'final_price',
            'store_price',
            'pro_head_price'
        ],
        0
    );


    /*
    |--------------------------------------------------------------------------
    | DISCOUNT
    |--------------------------------------------------------------------------
    */

    $discount = (float)getFirstNonNullValue(
        $item,
        [
            'discount',
            'quotation_part_discount',
            'final_discount',
            'store_discount',
            'pro_head_discount'
        ],
        0
    );


    /*
    |--------------------------------------------------------------------------
    | GST
    |--------------------------------------------------------------------------
    */

    $gst = (float)getFirstNonNullValue(
        $item,
        [
            'gst',
            'quotation_part_gst',
            'final_gst',
            'store_gst',
            'pro_head_gst'
        ],
        0
    );


    /*
    |--------------------------------------------------------------------------
    | QUANTITY
    |--------------------------------------------------------------------------
    */

    $qty = (float)getFirstNonNullValue(
        $item,
        [
            'qty',
            'quotation_part_qty',
            'final_qty',
            'store_qty',
            'pro_head_qty'
        ],
        0
    );


    /*
    |--------------------------------------------------------------------------
    | UOM
    |--------------------------------------------------------------------------
    */

    $uom = cleanText(
        getFirstNonNullValue(
            $item,
            [
                'quotation_part_uom',
                'final_uom',
                'store_uom',
                'pro_head_uom',
                'uom'
            ],
            'Nos'
        ),
        'Nos'
    );


    /*
    |--------------------------------------------------------------------------
    | VALIDATE ITEM - SKIP ZERO QUANTITY OR ZERO PRICE
    |--------------------------------------------------------------------------
    | Discount 0 is valid (no discount). Skip a product when qty or price
    | is zero, as requested. Invalid/non-finite values are also skipped.
    */

    if (
        !is_finite($qty) ||
        !is_finite($price) ||
        !is_finite($discount) ||
        $qty <= 0 ||
        $price <= 0 ||
        $discount < 0 ||
        $discount > 100 ||
        !is_finite($gst) ||
        $gst < 0
    ) {
        continue;
    }


    /*
    |--------------------------------------------------------------------------
    | PRODUCT NAME
    |--------------------------------------------------------------------------
    */

    $stockItem = getProductName(
        $conn,
        $partId
    );


    /*
    |--------------------------------------------------------------------------
    | GODOWN
    |--------------------------------------------------------------------------
    */

    $godownId = (int)(
        $item['from_godown'] ?? 0
    );

    $godownName = getGodownName(
        $conn,
        $godownId
    );


    /*
    |--------------------------------------------------------------------------
    | AMOUNT CALCULATION
    |--------------------------------------------------------------------------
    | price = unit price
    | gross = unit price * quantity
    | discount is a percentage applied to the gross amount
    | GST is applied to the discounted taxable amount
    */

    $grossAmount = $price * $qty;

    $discountAmount = $grossAmount * ($discount / 100);

    // Keep the unrounded taxable amount, as the JavaScript does.
    $itemAmount = $grossAmount - $discountAmount;



    /*
    |--------------------------------------------------------------------------
    | QUANTITY FORMAT
    |--------------------------------------------------------------------------
    */

    if ($qty > 0) {

        $qtyString = quantityText(
            $qty,
            $uom
        );



        /*
    |--------------------------------------------------------------------------
    | INVENTORY ENTRY
    |--------------------------------------------------------------------------
    */

        $inventoryEntries[] = [

            'StockItem' => $stockItem,

            'DebitorCredit' => 'CR',

            'BilledQty' => $qtyString,

            'AcutalQty' => $qtyString,

            'Rate' => number_format(
                $price,
                2,
                '.',
                ''
            ) . '/' . $uom,

            'Discount' => $discount,

            'Amount' => $itemAmount,

            'BatchAllocations' => [
                [
                    'BatchName' => TALLY_BATCH_NAME,

                    'GodownName' => $godownName,

                    'BatchBilledQty' => $qtyString,

                    'BatchActualQty' => $qtyString,

                    'BatchRate' => number_format(
                        $price,
                        2,
                        '.',
                        ''
                    ) . '/' . $uom,

                    'BatchDiscount' => $discount,

                    'Amount' => $itemAmount
                ]
            ],

            'AccountingAllocations' => [
                [
                    'LedgerName' => TALLY_SALES_LEDGER,

                    'Amount' => $itemAmount
                ]
            ]
        ];
    }
    /*
    |--------------------------------------------------------------------------
    | TOTALS
    |--------------------------------------------------------------------------
    */

    $baseAmount += $itemAmount;

    /*
     * GROUP GST BASES BY GST RATE:
     * Sum all discounted taxable amounts for products having the same GST.
     * GST is calculated once on the grouped total after the loop.
     */
    $gstRateKey = number_format($gst, 2, '.', '');

    if (!isset($gstBaseByRate[$gstRateKey])) {
        $gstBaseByRate[$gstRateKey] = 0.00;
    }

    $gstBaseByRate[$gstRateKey] += $itemAmount;
}

$itemStmt->close();

/*
 * GROUPED GST CALCULATION:
 * Calculate GST once per GST rate using the combined taxable amount
 * (sum of product amounts after discount) in that GST group.
 */
$gstBreakup = [];
$gstTotal = 0.00;

foreach ($gstBaseByRate as $gstRateKey => $groupedTaxableAmount) {
    $groupedTaxableAmount = (float)$groupedTaxableAmount;

    $groupedGSTAmount = round(
        $groupedTaxableAmount * ((float)$gstRateKey / 100),
        2
    );

    $gstBreakup[$gstRateKey] = $groupedGSTAmount;
    $gstTotal += $groupedGSTAmount;
}

$gstTotal = moneyRound($gstTotal);


/*
|--------------------------------------------------------------------------
| VALIDATE ITEMS
|--------------------------------------------------------------------------
*/

if (empty($inventoryEntries)) {
    failRequest(
        'No quotation products found for this quotation.'
    );
}


$calculatedTotal = round($baseAmount + $gstTotal);

$quotationTotal = (float)$calculatedTotal;


/*
|--------------------------------------------------------------------------
| ROUND OFF
|--------------------------------------------------------------------------
| The calculated voucher is balanced from the calculated product amounts.
| Therefore, no artificial round-off difference is added.
*/

$roundOff = round($quotationTotal - ($baseAmount + $gstTotal), 2);


/*
|--------------------------------------------------------------------------
| LEDGER DETAILS
|--------------------------------------------------------------------------
*/

$ledgerDetails = [];


/*
|--------------------------------------------------------------------------
| CUSTOMER DEBIT
|--------------------------------------------------------------------------
*/

$ledgerDetails[] = [

    'Ledgername' => $customerName,

    'DebitorCredit' => 'DR',

    'Amount' => $quotationTotal,

    'BillWiseDetails' => [
        [
            'BillType' => TALLY_CUSTOMER_BILL_TYPE,

            'BillAmount' => $quotationTotal
        ]
    ]
];



/*
|--------------------------------------------------------------------------
| GST LEDGER ENTRIES
|--------------------------------------------------------------------------
*/

foreach ($gstBreakup as $gstRate => $taxAmount) {

    $taxAmount = moneyRound((float)$taxAmount);

    if ($taxAmount <= 0) {
        continue;
    }

    // Format the original GST rate
    $gstRateFormatted = rtrim(
        rtrim(
            number_format((float)$gstRate, 2, '.', ''),
            '0'
        ),
        '.'
    );

    /*
    |--------------------------------------------------------------------------
    | IGST - OUTSIDE STATE
    |--------------------------------------------------------------------------
    */

    if ($taxType === 'IGST') {

        $ledgerDetails[] = [

            'Ledgername' =>
                TALLY_IGST_LEDGER_PREFIX .
                $gstRateFormatted . '%',

            'DebitorCredit' => 'CR',

            'Amount' => $taxAmount
        ];

    } else {

        /*
        |--------------------------------------------------------------------------
        | CGST AND SGST - WITHIN STATE
        |--------------------------------------------------------------------------
        */

        // Divide the GST RATE equally
        $halfGSTRate = (float)$gstRate / 2;

        // Format half GST rate for ledger names
        $halfGSTRateFormatted = rtrim(
            rtrim(
                number_format($halfGSTRate, 2, '.', ''),
                '0'
            ),
            '.'
        );

        // Divide the GST AMOUNT equally
        $cgstAmount = round($taxAmount / 2, 2);

        // Match JavaScript: round half GST independently to two decimals.
        $sgstAmount = round($taxAmount / 2, 2);

        /*
        |--------------------------------------------------------------------------
        | CGST LEDGER
        |--------------------------------------------------------------------------
        */

        $ledgerDetails[] = [

            'Ledgername' =>
                TALLY_CGST_LEDGER_PREFIX .
                $halfGSTRateFormatted . '%',

            'DebitorCredit' => 'CR',

            'Amount' => $cgstAmount
        ];

        /*
        |--------------------------------------------------------------------------
        | SGST LEDGER
        |--------------------------------------------------------------------------
        */

        $ledgerDetails[] = [

            'Ledgername' =>
                TALLY_SGST_LEDGER_PREFIX .
                $halfGSTRateFormatted . '%',

            'DebitorCredit' => 'CR',

            'Amount' => $sgstAmount
        ];
    }
}



/*
|--------------------------------------------------------------------------
| ROUND OFF LEDGER
|--------------------------------------------------------------------------
*/

if (abs($roundOff) >= 0.01) {

    $ledgerDetails[] = [

        'Ledgername' => TALLY_ROUND_OFF_LEDGER,

        'DebitorCredit' => $roundOff >= 0
            ? 'CR'
            : 'DR',

        'Amount' => abs($roundOff)
    ];
}


/*
|--------------------------------------------------------------------------
| BUILD VOUCHER
|--------------------------------------------------------------------------
*/

$voucher = [

    'SalTime' => 'NULL',

    'VoucherTypeName' => TALLY_VOUCHER_TYPE,

    'VchNo' => $voucherNumber,

    'Date' => $voucherDate,

    'EffectiveDate' => $voucherDate,

    'StateBuyer' => 'NULL',

    'Cancel' => 'NULL',

    'Refund' => 'REFUNDED',

    'CustomerName' => $customerName,

    'MailingName' => $customerName,

    'CustomerWebID' => 'NULL',

    'CustomerTallyID' => 'NULL',

    'BillingAddress' => $customerAddress,

    'ConsigneeName' => $shipToName,

    'ShippingAddress' => $shipToAddress,

    'BillingPinCode' => $customerPinCode,

    'ShippingPinCode' => $shipToPinCode,

    'BillingPhoneNo' => $customerPhone,

    'ShippingPhoneNo' => $shipToPhone,

    'TotalAmount' => $quotationTotal,

    'SalesTallyID' => 'NULL',

    'WebID' => 'NULL',

    'Action' => 'NULL',

    'BillingState' => $billingState,

    'BillingCountry' => $billingCountry,

    'ShippingState' => $shippingState,

    'ShippingCountry' => $shippingCountry,

    'Inventory Entries' => $inventoryEntries,

    'Ledgerdetails' => $ledgerDetails
];


/*
|--------------------------------------------------------------------------
| GENERATE JSON
|--------------------------------------------------------------------------
*/

try {

    $json = json_encode(
        [
            'Voucher' => [
                $voucher
            ]
        ],
        JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES |
            JSON_THROW_ON_ERROR
    );
} catch (JsonException $e) {

    failRequest(
        'Failed to generate quotation JSON.',
        500
    );
}


/*
|--------------------------------------------------------------------------
| DOWNLOAD JSON
|--------------------------------------------------------------------------
*/

$filename = 'QUOTATION_' .
    str_replace(
        '/',
        '_',
        (string)$quotation['quotation_no']
    ) .
    '_' .
    $quotationId .
    '.json';

header('Content-Type: application/json; charset=utf-8');

header(
    'Content-Disposition: attachment; filename="' .
        $filename .
        '"'
);

header('Content-Length: ' . strlen($json));

echo $json;

exit;

?>
