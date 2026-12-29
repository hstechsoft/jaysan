
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$newFilePath = null;

try {

    // =====================================
    // GET FORM DATA
    // =====================================

    $bank_id = (int)($_POST['bank_id'] ?? 0);
    $emp_id = (int)($_POST['emp_id'] ?? 0);

    $bankName = trim($_POST['bankName'] ?? '');
    $bankReferenceName = trim($_POST['bankReferenceName'] ?? '');
    $branchName = trim($_POST['branchName'] ?? '');
    $accountNumber = trim($_POST['accountNumber'] ?? '');
    $ifscCode = strtoupper(trim($_POST['ifscCode'] ?? ''));
    $accountHolderName = trim($_POST['accountHolderName'] ?? '');
    $branchAddress = trim($_POST['branchAddress'] ?? '');
    $upiId = trim($_POST['upiId'] ?? '');

    $status = trim($_POST['status'] ?? '');

    // =====================================
    // BASIC VALIDATION
    // =====================================

    if ($bank_id <= 0 || $emp_id <= 0) {
        throw new Exception("Invalid bank details.");
    }

    if (
        $bankName === '' ||
        $bankReferenceName === '' ||
        $branchName === '' ||
        $accountNumber === '' ||
        $ifscCode === '' ||
        $accountHolderName === ''
    ) {
        throw new Exception("Please fill all required fields.");
    }

    // if (!preg_match('/^[0-9]{6,30}$/', $accountNumber)) {
    //     throw new Exception("Invalid account number.");
    // }

    // if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifscCode)) {
    //     throw new Exception("Invalid IFSC code.");
    // }

    // if (
    //     $upiId !== '' &&
    //     !preg_match('/^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$/', $upiId)
    // ) {
    //     throw new Exception("Invalid UPI ID.");
    // }

    // =====================================
    // GET EXISTING BANK RECORD
    // =====================================

    $checkSql = "
        SELECT qr_code
        FROM bank_details
        WHERE id = ? AND status != 'Deleted'
        LIMIT 1
    ";

    $checkStmt = $conn->prepare($checkSql);

    $checkStmt->bind_param("i", $bank_id);

    $checkStmt->execute();

    $result = $checkStmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Bank details not found.");
    }

    $existingBank = $result->fetch_assoc();

    $oldQrCode = $existingBank['qr_code'];

    $checkStmt->close();

    // Retain existing QR code if no new image is uploaded
    $qrCodePath = $oldQrCode;

    // =====================================
    // QR CODE UPLOAD
    // =====================================

    if (
        isset($_FILES['qrCode']) &&
        $_FILES['qrCode']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['qrCode']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("QR code upload failed.");
        }

        $file = $_FILES['qrCode'];

        // Maximum file size: 2 MB
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception("QR code image must be less than 2 MB.");
        }

        // Validate actual MIME type
        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mimeType = $finfo->file($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            throw new Exception("Only JPG and PNG images are allowed.");
        }

        if (getimagesize($file['tmp_name']) === false) {
            throw new Exception("Invalid image file.");
        }

        // Upload directory
        $uploadDirectory = __DIR__ . '/uploads/bank_qr/';

        if (!is_dir($uploadDirectory)) {
            if (!mkdir($uploadDirectory, 0755, true)) {
                throw new Exception("Unable to create upload directory.");
            }
        }

        // Generate unique file name
        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];

        $newFilePath = $uploadDirectory . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $newFilePath)) {
            throw new Exception("Unable to upload QR code.");
        }

        $qrCodePath = 'uploads/bank_qr/' . $fileName;
    }

    // =====================================
    // UPDATE BANK DETAILS
    // =====================================

    $sql = "
        UPDATE bank_details SET
            bank_name = ?,
            bank_reference_name = ?,
            branch_name = ?,
            account_number = ?,
            ifsc_code = ?,
            account_holder_name = ?,
            branch_address = ?,
            upi_id = ?,
            qr_code = ?
        WHERE id = ?
        AND emp_id = ?
        AND status = ?
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "sssssssssiis",
        $bankName,
        $bankReferenceName,
        $branchName,
        $accountNumber,
        $ifscCode,
        $accountHolderName,
        $branchAddress,
        $upiId,
        $qrCodePath,
        $bank_id,
        $emp_id,
        $status
    );

    $stmt->execute();

    $stmt->close();

    // =====================================
    // DELETE OLD QR CODE AFTER UPDATE
    // =====================================

    if ($newFilePath !== null && !empty($oldQrCode)) {

        $oldFilePath = realpath(__DIR__ . '/uploads/bank_qr/' . $oldQrCode);

        $uploadRoot = realpath(__DIR__ . '/uploads/bank_qr');

        // Ensure old image belongs to bank_qr folder
        if (
            $oldFilePath &&
            $uploadRoot &&
            strpos(
                $oldFilePath,
                $uploadRoot . DIRECTORY_SEPARATOR
            ) === 0 &&
            is_file($oldFilePath)
        ) {
            unlink($oldFilePath);
        }
    }

    echo json_encode([
        "status" => "success",
        "message" => "Bank details updated successfully."
    ]);

} catch (Throwable $e) {

    // Remove newly uploaded image if update fails
    if ($newFilePath && file_exists($newFilePath)) {
        unlink($newFilePath);
    }

    error_log($e->getMessage());

    echo json_encode([
        "status" => "error",
        "message" => $e instanceof Exception
            ? $e->getMessage()
            : "Something went wrong while updating bank details."
    ]);
}
?>
