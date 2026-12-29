
<?php

include 'db_head.php';

header('Content-Type: application/json');

try {

    // Get form values
    $quotation_id = intval($_POST['quotation_id'] ?? 0);
    $emp_id = intval($_POST['emp_id'] ?? 0);

    $parcel_on = trim($_POST['parcel_on'] ?? '');
    $delivery_date = trim($_POST['delivery_date'] ?? '');
    $parcel_by = trim($_POST['parcel_by'] ?? '');

    $parcel_payment_by = trim($_POST['parcel_payment_by'] ?? '');
    $parcel_amount = floatval($_POST['parcel_amount'] ?? 0);
    $parcel_type = trim($_POST['parcel_type'] ?? '');

    $lr_vehicle_no = trim($_POST['lr_vehicle_no'] ?? '');
    $delivery_remarks = trim($_POST['delivery_remarks'] ?? '');

    // Validate required fields
    if (
        $quotation_id <= 0 ||
        $emp_id <= 0 ||
        empty($parcel_on) ||
        empty($delivery_date) ||
        empty($parcel_by) ||
        empty($lr_vehicle_no)
    ) {
        throw new Exception("Please fill all required fields.");
    }

    if (!in_array($parcel_payment_by, ['by_company', 'by_customer'], true)) {
        throw new Exception("Invalid parcel payment type.");
    }

    if (!in_array($parcel_type, ['courier', 'bus_parcel', 'by_customer'], true)) {
        throw new Exception("Invalid parcel type.");
    }

    if ($parcel_amount < 0) {
        throw new Exception("Parcel amount cannot be negative.");
    }

    // Convert datetime-local format to MySQL DATETIME
    $parcel_on = str_replace('T', ' ', $parcel_on);
    $delivery_date = str_replace('T', ' ', $delivery_date);

    if (strlen($parcel_on) === 16) {
        $parcel_on .= ':00';
    }

    if (strlen($delivery_date) === 16) {
        $delivery_date .= ':00';
    }

    // Validate date format
    $parcelDate = DateTime::createFromFormat('Y-m-d H:i:s', $parcel_on);
    $deliveryDate = DateTime::createFromFormat('Y-m-d H:i:s', $delivery_date);

    if (!$parcelDate || !$deliveryDate) {
        throw new Exception("Invalid parcel or delivery date.");
    }

    // Upload directory
    $uploadDir = __DIR__ . '/uploads/quotation_delivery/';

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception("Unable to create upload directory.");
        }
    }

    // Upload image function
    function uploadDeliveryPhoto($file, $uploadDir)
    {

        if (
            !isset($file) ||
            $file['error'] === UPLOAD_ERR_NO_FILE
        ) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Photo upload failed.");
        }

        // Maximum file size: 5 MB
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception("Each photo must be below 5 MB.");
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!isset($allowedTypes[$mimeType])) {
            throw new Exception("Only JPG, PNG and WEBP images are allowed.");
        }

        $fileName = 'delivery_' . bin2hex(random_bytes(12)) . '.' . $allowedTypes[$mimeType];

        $destination = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception("Unable to upload photo.");
        }

        return 'uploads/quotation_delivery/' . $fileName;
    }

    // Upload photos
    $lr_vehicel_photo = uploadDeliveryPhoto(
        $_FILES['lr_vehicel_photo'] ?? null,
        $uploadDir
    );

    $reference_photo = uploadDeliveryPhoto(
        $_FILES['reference_photo'] ?? null,
        $uploadDir
    );

    // Check quotation exists
    $check = $conn->prepare("
        SELECT quotation_id
        FROM quotation
        WHERE quotation_id = ?
    ");

    $check->bind_param("i", $quotation_id);
    $check->execute();

    if ($check->get_result()->num_rows === 0) {
        throw new Exception("Quotation not found.");
    }

    $check->close();

    // Start transaction
    $conn->begin_transaction();

    // Insert delivery details
    $sql = "INSERT INTO quotation_delivery_details (
                quotation_id,
                emp_id,
                parcel_on,
                delivery_date,
                parcel_by,
                parcel_payment_by,
                parcel_amount,
                parcel_type,
                lr_vehicle_no,
                lr_vehicel_photo,
                reference_photo,
                delivery_remarks
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "iissssdsssss",
        $quotation_id,
        $emp_id,
        $parcel_on,
        $delivery_date,
        $parcel_by,
        $parcel_payment_by,
        $parcel_amount,
        $parcel_type,
        $lr_vehicle_no,
        $lr_vehicel_photo,
        $reference_photo,
        $delivery_remarks
    );

    if (!$stmt->execute()) {
        throw new Exception("Unable to insert delivery details.");
    }

    $delivery_id = $stmt->insert_id;
    $stmt->close();

    // Update quotation status
    $updateQuotation = $conn->prepare("
        UPDATE quotation
        SET
            status = 'completed',
            section_status = 'delivered',
            workflow_status = 'delivered',
            current_approval_level = 'delivered',
            delivery_id = ?
        WHERE quotation_id = ?
    ");

    $updateQuotation->bind_param("ii", $delivery_id, $quotation_id);

    if (!$updateQuotation->execute()) {
        throw new Exception("Unable to update quotation status.");
    }

    $updateQuotation->close();

    // Update all quotation products status
    $updateProducts = $conn->prepare("
        UPDATE quotation_product
        SET item_status = 'completed'
        WHERE quotation_id = ?
    ");

    $updateProducts->bind_param("i", $quotation_id);

    if (!$updateProducts->execute()) {
        throw new Exception("Unable to update quotation products status.");
    }

    $updateProducts->close();

    // Commit transaction
    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Delivery details inserted and quotation completed successfully.",
        "delivery_id" => $delivery_id
    ]);
} catch (Throwable $e) {

    if (isset($conn) && $conn->connect_errno === 0) {
        $conn->rollback();
    }

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}
?>
