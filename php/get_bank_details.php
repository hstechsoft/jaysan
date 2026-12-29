
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $bank_id = (int)($_POST['bank_id'] ?? 0);
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    // =====================================
    // FETCH SINGLE BANK DETAILS
    // =====================================

    if ($bank_id > 0) {

        if ($emp_id <= 0) {
            throw new Exception("Employee ID is required.");
        }

        $sql = "
            SELECT *
            FROM bank_details
            WHERE id = ?
            AND emp_id = ?
            AND status != 'Deleted'
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $bank_id, $emp_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("Bank details not found.");
        }

        $bank = $result->fetch_assoc();

        $stmt->close();

        echo json_encode([
            "status" => "success",
            "type" => "single",
            "message" => "Bank details fetched successfully.",
            "data" => $bank
        ]);

    }

    // =====================================
    // FETCH MULTIPLE BANK DETAILS
    // =====================================

    else {

        if ($emp_id > 0) {

            // Fetch by employee ID
            $sql = "
                SELECT *
                FROM bank_details
                WHERE emp_id = ?
                AND status != 'Deleted'
                ORDER BY id DESC
            ";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $emp_id);

        } else {

            // Fetch all employees' bank details
            $sql = "
                SELECT *
                FROM bank_details
                WHERE status != 'Deleted'
                ORDER BY id DESC
            ";

            $stmt = $conn->prepare($sql);
        }

        $stmt->execute();

        $result = $stmt->get_result();

        $banks = [];

        while ($row = $result->fetch_assoc()) {
            $banks[] = $row;
        }

        $stmt->close();

        echo json_encode([
            "status" => "success",
            "type" => "multiple",
            "message" => "Bank details fetched successfully.",
            "data" => $banks
        ]);
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    echo json_encode([
        "status" => "error",
        "message" => $e instanceof Exception
            ? $e->getMessage()
            : "Unable to fetch bank details."
    ]);
}
?>
