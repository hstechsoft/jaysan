
<?php
include 'db_head.php';
header('Content-Type: application/json');

try {
    $country_id = (int)($_POST['country_id'] ?? 0);

    if ($country_id <= 0) {
        throw new Exception("Invalid country ID.");
    }

    $conn->begin_transaction();

    $check = $conn->prepare("
        SELECT country_id
        FROM countries
        WHERE country_id = ?
        AND status != 'Deleted'
        FOR UPDATE
    ");

    $check->bind_param("i", $country_id);
    $check->execute();

    if (!$check->get_result()->fetch_assoc()) {
        throw new Exception("Country not found or already deleted.");
    }

    // Soft delete all villages belonging to the country
    $deleteVillages = $conn->prepare("
        UPDATE villages v
        INNER JOIN states s ON s.state_id = v.state_id
        SET v.status = 'Deleted'
        WHERE s.country_id = ?
        AND v.status != 'Deleted'
    ");

    $deleteVillages->bind_param("i", $country_id);
    $deleteVillages->execute();

    // Soft delete states
    $deleteStates = $conn->prepare("
        UPDATE states
        SET status = 'Deleted'
        WHERE country_id = ?
        AND status != 'Deleted'
    ");

    $deleteStates->bind_param("i", $country_id);
    $deleteStates->execute();

    // Soft delete country
    $deleteCountry = $conn->prepare("
        UPDATE countries
        SET status = 'Deleted'
        WHERE country_id = ?
    ");

    $deleteCountry->bind_param("i", $country_id);
    $deleteCountry->execute();

    $conn->commit();

    echo json_encode([
        "status" => "success",
        "message" =>
            "Country and its associated states and villages deleted successfully."
    ]);

    $check->close();
    $deleteVillages->close();
    $deleteStates->close();
    $deleteCountry->close();

} catch (Exception $e) {

    $conn->rollback();

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
