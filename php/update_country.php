
<?php
include 'db_head.php';
header('Content-Type: application/json');

try {
    $country_id = (int)($_POST['country_id'] ?? 0);
    $country = trim($_POST['country'] ?? '');
    $status = $_POST['status'] ?? 'Active';

    if ($country_id <= 0) {
        throw new Exception("Invalid country ID.");
    }

    if ($country === '') {
        throw new Exception("Country name is required.");
    }

    if (!in_array($status, ['Active', 'Inactive'], true)) {
        throw new Exception("Invalid country status.");
    }

    $check = $conn->prepare("
        SELECT country_id
        FROM countries
        WHERE LOWER(TRIM(country)) = LOWER(TRIM(?))
        AND country_id != ?
        AND status != 'Deleted'
        LIMIT 1
    ");

    $check->bind_param("si", $country, $country_id);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        throw new Exception("This country name already exists.");
    }

    $check->close();

    $stmt = $conn->prepare("
        UPDATE countries
        SET country = ?, status = ?
        WHERE country_id = ?
        AND status != 'Deleted'
    ");

    $stmt->bind_param("ssi", $country, $status, $country_id);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Country updated successfully."
    ]);

    $stmt->close();

} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
