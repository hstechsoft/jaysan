
<?php

include 'db_head.php';

header('Content-Type: application/json');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$uploadedFilePath = null;

try {

    // =====================================
    // GET FORM DATA
    // =====================================

    $bankName = trim($_POST['bankName'] ?? '');
    $bankReferenceName = trim($_POST['bankReferenceName'] ?? '');
    $branchName = trim($_POST['branchName'] ?? '');
    $accountNumber = trim($_POST['accountNumber'] ?? '');
    $ifscCode = strtoupper(trim($_POST['ifscCode'] ?? ''));
    $accountHolderName = trim($_POST['accountHolderName'] ?? '');
    $branchAddress = trim($_POST['branchAddress'] ?? '');
    $upiId = trim($_POST['upiId'] ?? '');
    $status = trim($_POST['status'] ?? 'Active');

    $emp_id = trim($_POST['emp_id'] ?? '');

    // ========== REQUIRED FIELD VALIDATION ============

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

    // ===========  ACCOUNT NUMBER VALIDATION =================

    // if (!preg_match('/^[0-9]{6,30}$/', $accountNumber)) {
    //     throw new Exception("Invalid account number.");
    // }

    // ===========  IFSC VALIDATION =================

    // if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifscCode)) {
    //     throw new Exception("Invalid IFSC code.");
    // }

    // ===========  UPI VALIDATION =================

    // if (
    //     $upiId !== '' &&
    //     !preg_match('/^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$/', $upiId)
    // ) {
    //     throw new Exception("Invalid UPI ID.");
    // }

    // ===========  QR CODE UPLOAD =================

    $qrCodePath = null;

    if (isset($_FILES['qrCode']) && $_FILES['qrCode']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['qrCode']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("QR code upload failed.");
        }

        $file = $_FILES['qrCode'];

        // Maximum 2 MB
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception("QR code image must be less than 2 MB.");
        }

        // Validate actual image MIME type
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            throw new Exception("Only JPG and PNG images are allowed.");
        }

        // Check uploaded file is a valid image
        if (getimagesize($file['tmp_name']) === false) {
            throw new Exception("Invalid image file.");
        }

        // Create upload directory
        $uploadDirectory = __DIR__ . '/uploads/bank_qr/';

        if (!is_dir($uploadDirectory)) {
            if (!mkdir($uploadDirectory, 0755, true)) {
                throw new Exception("Unable to create upload directory.");
            }
        }

        // Generate unique filename
        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];

        $destination = $uploadDirectory . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception("Unable to save QR code image.");
        }

        $uploadedFilePath = $destination;

        // Store relative path in database
        $qrCodePath = 'uploads/bank_qr/' . $fileName;
    }

    // ===========  INSERT BANK DETAILS =================

    $sql = "
        INSERT INTO bank_details (
            emp_id,
            bank_name,
            bank_reference_name,
            branch_name,
            account_number,
            ifsc_code,
            account_holder_name,
            branch_address,
            upi_id,
            qr_code,
            status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "issssssssss",
        $emp_id,
        $bankName,
        $bankReferenceName,
        $branchName,
        $accountNumber,
        $ifscCode,
        $accountHolderName,
        $branchAddress,
        $upiId,
        $qrCodePath,
        $status
    );

    $stmt->execute();

    $stmt->close();

    echo json_encode([
        "status" => "success",
        "message" => "Bank details saved successfully."
    ]);

} catch (Exception $e) {

    // Remove uploaded file if database insertion failed
    if ($uploadedFilePath && file_exists($uploadedFilePath)) {
        unlink($uploadedFilePath);
    }

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);

} catch (Throwable $e) {

    if ($uploadedFilePath && file_exists($uploadedFilePath)) {
        unlink($uploadedFilePath);
    }

    error_log($e->getMessage());

    echo json_encode([
        "status" => "error",
        "message" => "Something went wrong while saving bank details."
    ]);
}
?>
