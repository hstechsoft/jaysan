<?php

include 'db_head.php';

header('Content-Type: application/json');

$smtp = $conn->prepare("SELECT q.*, (select quotation_no from quotation where quotation_id = q.parent_quotation_id) as parent_quotation_no, e.emp_name AS employee_name FROM quotation q JOIN employee e ON q.emp_id = e.emp_id WHERE q.workflow_status = 'accounts_pending' AND q.current_approval_level = 'accounts' AND q.status = 'created'");
$smtp->execute();
$result = $smtp->get_result();
$quotations = $result->fetch_all(MYSQLI_ASSOC);
echo json_encode($quotations);
$smtp->close();
$conn->close();

?>