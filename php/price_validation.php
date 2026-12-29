
<?php

date_default_timezone_set('Asia/Kolkata');

function normalizeDateTime($value)
{
    if ($value === null || trim($value) === '') {
        return null;
    }

    $date = DateTime::createFromFormat(
        'Y-m-d\TH:i',
        trim($value)
    );

    if (!$date || $date->format('Y-m-d\TH:i') !== trim($value)) {
        throw new Exception("Invalid date and time format.");
    }

    return $date->format('Y-m-d H:i:s');
}

function validatePriceTimeline(
    mysqli $conn,
    int $part_id,
    string $valid_from,
    ?string $valid_to,
    ?int $price_id = null
) {
    $now = date('Y-m-d H:i:s');

    // Valid From must not be in the past
    // if ($valid_from <= $now) {
    //     throw new Exception(
    //         "Valid From must be greater than or equal to current date and time."
    //     );
    // }

    // Valid To must be greater than Valid From
    if ($valid_to !== null && $valid_to <= $valid_from) {
        throw new Exception(
            "Valid To must be greater than Valid From."
        );
    }

    /*
       Lock the existing price records for this part.
       This helps avoid concurrent price timeline modifications.
    */

    if ($price_id !== null) {
        $stmt = $conn->prepare("
            SELECT price_id, valid_from_date, valid_to_date
            FROM price
            WHERE part_id = ?
              AND price_id != ?
            ORDER BY valid_from_date
            FOR UPDATE
        ");

        $stmt->bind_param("ii", $part_id, $price_id);
    } else {
        $stmt = $conn->prepare("
            SELECT price_id, valid_from_date, valid_to_date
            FROM price
            WHERE part_id = ?
            ORDER BY valid_from_date
            FOR UPDATE
        ");

        $stmt->bind_param("i", $part_id);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    $existing_records = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    $previous_record = null;
    $next_record = null;

    foreach ($existing_records as $record) {

        $existing_from = $record['valid_from_date'];
        $existing_to = $record['valid_to_date'];

        // Exact duplicate Valid From
        if ($existing_from === $valid_from) {
            throw new Exception(
                "A price record already exists with this Valid From date."
            );
        }

        /*
          Find the previous record.

          Previous record must start before the new Valid From.
        */

        if ($existing_from < $valid_from) {

            if (
                $existing_to === null ||
                $existing_to >= $valid_from
            ) {

                if (
                    $previous_record === null ||
                    $existing_from > $previous_record['valid_from_date']
                ) {
                    $previous_record = $record;
                }
            }
        }

        // Find the next upcoming record
        if ($existing_from > $valid_from) {

            if (
                $next_record === null ||
                $existing_from < $next_record['valid_from_date']
            ) {
                $next_record = $record;
            }
        }

        /*
          Check overlapping intervals.

          New Valid To is NULL means the new price continues
          indefinitely, so it cannot overlap a later record.
        */

        $new_end = $valid_to ?? '9999-12-31 23:59:59';

        $existing_end = $existing_to ?? '9999-12-31 23:59:59';

        if (
            $valid_from <= $existing_end &&
            $existing_from <= $new_end
        ) {
            /*
              Special case:
              An existing open-ended previous record can be closed
              automatically before the new price starts.
            */

            if (
                $existing_from < $valid_from &&
                $existing_to === null
            ) {
                continue;
            }

            throw new Exception(
                "The selected price validity period overlaps an existing price record."
            );
        }
    }

    /*
      If previous record has NULL Valid To,
      automatically close it one second before the new Valid From.
    */


    if (
        $previous_record !== null &&
        $previous_record['valid_to_date'] === null
    ) {

        $previous_valid_to = date(
            'Y-m-d H:i:s',
            strtotime($valid_from . ' -1 second')
        );

        if ($previous_valid_to < $previous_record['valid_from_date']) {
            throw new Exception(
                "The new Valid From date must be after the previous price's Valid From date."
            );
        }

        $previous_price_id = (int)$previous_record['price_id'];

        // Determine the previous price status
        $previous_status = (
            $previous_valid_to <= date('Y-m-d H:i:s')
        ) ? 'Expired' : 'Active';

        // Close the previous price validity
        $stmt = $conn->prepare("
        UPDATE price
            SET valid_to_date = ?,
                status = ?
            WHERE price_id = ?
        ");

        $stmt->bind_param(
            "ssi",
            $previous_valid_to,
            $previous_status,
            $previous_price_id
        );

        $stmt->execute();

        $stmt->close();
    }


    return true;
}

?>
