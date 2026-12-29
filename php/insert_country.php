
<?php
include 'db_head.php';
header('Content-Type: application/json');

try {
    $country = trim($_POST['country'] ?? '');
    $status = $_POST['status'] ?? 'Active';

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
        AND status != 'Deleted'
        LIMIT 1
    ");

    $check->bind_param("s", $country);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        throw new Exception("This country already exists.");
    }

    $check->close();

    $stmt = $conn->prepare("
        INSERT INTO countries (country, status)
        VALUES (?, ?)
    ");

    $stmt->bind_param("ss", $country, $status);
    $stmt->execute();

    echo json_encode([
        "status" => "success",
        "message" => "Country added successfully."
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
