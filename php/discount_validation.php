
<?php

/**
 * Normalize datetime-local / MySQL DATETIME to MySQL DATETIME.
 */
function normalizeDiscountDateTime(string $date): string
{
    $date = trim(str_replace('T', ' ', $date));

    if (strlen($date) === 16) {
        $date .= ':00';
    }

    return $date;
}

/**
 * Parse datetime.
 */
function parseDiscountDateTime(string $date): ?DateTime
{
    $date = normalizeDiscountDateTime($date);

    $dateTime = DateTime::createFromFormat(
        '!Y-m-d H:i:s',
        $date
    );

    $errors = DateTime::getLastErrors();

    if (
        !$dateTime ||
        ($errors !== false && (
            $errors['warning_count'] > 0 ||
            $errors['error_count'] > 0
        ))
    ) {
        return null;
    }

    return $dateTime;
}

/**
 * Calculate discount status.
 */
function computeDiscountStatus(string $from, ?string $to): string
{
    $now = time();

    $start = strtotime(normalizeDiscountDateTime($from));

    $end = ($to !== null && trim($to) !== '')
        ? strtotime(normalizeDiscountDateTime($to))
        : null;

    if ($end !== null && $end <= $now) {
        return 'Expired';
    }

    if ($start <= $now && ($end === null || $end > $now)) {
        return 'Active';
    }

    return 'Upcoming';
}

/**
 * Automatically close previous discount periods.
 *
 * IMPORTANT:
 * Use this function only during INSERT.
 * Do not call this function during UPDATE.
 */
function closePreviousCategoryDiscounts(
    mysqli $conn,
    int $categoryId,
    int $groupId,
    string $newFrom,
    ?int $excludeDiscountId = null
): void {

    $newFrom = normalizeDiscountDateTime($newFrom);

    $sql = "
        SELECT discount_id, valid_from_date
        FROM part_category_discounts
        WHERE part_category_id = ?
          AND cus_grp_mstr_id = ?
          AND valid_from_date < ?
          AND (
                valid_to_date IS NULL
                OR valid_to_date = '0000-00-00 00:00:00'
                OR valid_to_date > ?
          )
    ";

    if ($excludeDiscountId !== null) {
        $sql .= " AND discount_id != ?";
    }

    $select = $conn->prepare($sql);

    if ($excludeDiscountId !== null) {
        $select->bind_param(
            "iissi",
            $categoryId,
            $groupId,
            $newFrom,
            $newFrom,
            $excludeDiscountId
        );
    } else {
        $select->bind_param(
            "iiss",
            $categoryId,
            $groupId,
            $newFrom,
            $newFrom
        );
    }

    $select->execute();

    $records = $select->get_result()->fetch_all(MYSQLI_ASSOC);

    $select->close();

    if (empty($records)) {
        return;
    }

    $update = $conn->prepare("
        UPDATE part_category_discounts
        SET
            valid_to_date = ?,
            status = ?
        WHERE discount_id = ?
    ");

    foreach ($records as $record) {

        $previousFrom = $record['valid_from_date'];

        $previousStatus = computeDiscountStatus(
            $previousFrom,
            $newFrom
        );

        $previousDiscountId = (int)$record['discount_id'];

        $update->bind_param(
            "ssi",
            $newFrom,
            $previousStatus,
            $previousDiscountId
        );

        $update->execute();
    }

    $update->close();
}

/**
 * Validate discount timeline.
 *
 * Scope:
 * part_category_id + cus_grp_mstr_id
 *
 * Current discount ID is excluded during UPDATE.
 *
 * Validity:
 * Start is inclusive.
 * End is exclusive.
 */
function validateCategoryDiscountTimeline(
    mysqli $conn,
    int $categoryId,
    int $groupId,
    string $from,
    ?string $to,
    ?int $excludeDiscountId = null
): void {

    $fromDT = parseDiscountDateTime($from);

    $toDT = ($to === null || trim($to) === '')
        ? null
        : parseDiscountDateTime($to);

    if (!$fromDT) {
        throw new Exception("Invalid Valid From date.");
    }

    if ($to !== null && trim($to) !== '' && !$toDT) {
        throw new Exception("Invalid Valid To date.");
    }

    if ($toDT && $toDT <= $fromDT) {
        throw new Exception("Valid To must be later than Valid From.");
    }

    $sql = "
        SELECT
            discount_id,
            valid_from_date,
            valid_to_date
        FROM part_category_discounts
        WHERE part_category_id = ?
          AND cus_grp_mstr_id = ?
    ";

    if ($excludeDiscountId !== null) {
        $sql .= " AND discount_id <> ?";
    }

    $stmt = $conn->prepare($sql);

    if ($excludeDiscountId !== null) {
        $stmt->bind_param(
            "iii",
            $categoryId,
            $groupId,
            $excludeDiscountId
        );
    } else {
        $stmt->bind_param(
            "ii",
            $categoryId,
            $groupId
        );
    }

    $stmt->execute();

    $records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    $newStart = $fromDT->getTimestamp();

    $newEnd = $toDT
        ? $toDT->getTimestamp()
        : PHP_INT_MAX;

    foreach ($records as $record) {

        $oldStart = strtotime($record['valid_from_date']);

        $oldEnd = (
            $record['valid_to_date'] === null ||
            $record['valid_to_date'] === '' ||
            $record['valid_to_date'] === '0000-00-00 00:00:00'
        )
            ? PHP_INT_MAX
            : strtotime($record['valid_to_date']);

        /*
         * Overlap check:
         *
         * New Start < Existing End
         * AND
         * Existing Start < New End
         */

        if ($newStart < $oldEnd && $oldStart < $newEnd) {

            throw new Exception(
                "This discount validity period overlaps an existing period for the selected customer group."
            );
        }
    }
}

?>
