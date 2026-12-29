<?php
 include 'db_head.php';

//  $proces_id = isset($_POST['process_id']) ? test_input($_POST['process_id']) : '2796';
 $created_by = isset($_POST['created_by']) ? test_input($_POST['created_by']) : '141';
 $due_date = isset($_POST['due_date']) ? test_input($_POST['due_date']) : date('Y-m-d');
//  
 $plan_name = isset($_POST['plan_name']) ? test_input($_POST['plan_name']) : 'Production Plan ' . date('Y-m-d H:i:s');
 $production_qty = isset($_POST['production_qty']) ? test_input($_POST['production_qty']) : '100';
//  $assign_id_json = isset($_POST['assign_id']) ? ($_POST['assign_id']) : '[]';
//  $assign_id_array = json_decode($assign_id_json, true);
//  $result_json = array();


$assign_id_json = isset($_POST['assign_id']) ? $_POST['assign_id'] : '[]';

$assign_id_array = json_decode($assign_id_json, true);

if (!is_array($assign_id_array) || empty($assign_id_array)) {
    echo json_encode([
        'success' => false,
        'error' => 'No assigned products selected.'
    ]);
    exit;
}

// Fetch process IDs based on assign_id -> opid -> msid -> bom_id -> part_id
$process_ids = [];

foreach ($assign_id_array as $assign_id) {

    $assign_id = (int)$assign_id;

    $sql_get_process = "
        SELECT DISTINCT pwt.process_id
        FROM assign_product ap

        INNER JOIN sales_order_subtype sos
            ON sos.opid = ap.opid

        INNER JOIN jaysan_model_subtype jms
            ON jms.msid = sos.msid

        INNER JOIN bom_output bo
            ON bo.bom_id = jms.bom_id

        INNER JOIN process_wel_tbl pwt
            ON pwt.output_part = bo.part_id

        WHERE ap.ass_id = $assign_id
          AND jms.bom_id IS NOT NULL
          AND bo.part_id IS NOT NULL
          AND pwt.process_id IS NOT NULL
    ";

    $result_process = $conn->query($sql_get_process);

    if (!$result_process) {
        throw new Exception(
            "Error fetching process IDs: " . $conn->error
        );
    }

    while ($row = $result_process->fetch_assoc()) {

        $process_id = (int)$row['process_id'];

        if ($process_id > 0) {
            $process_ids[$process_id] = true;
        }
    }
}

// Convert to normal array
$process_ids = array_keys($process_ids);

if (empty($process_ids)) {
    echo json_encode([
        'success' => false,
        'error' => 'No matching production processes found for the selected BOMs.'
    ]);
    exit;
}



function test_input($data) {
$data = trim($data);
$data = stripslashes($data);
$data = htmlspecialchars($data);

return $data;
}
 require_once 'buildTree.php';
 require_once 'collectProcessIds.php';
 require_once 'buildPartStock.php';
 require_once 'collectPartIds.php';
 require_once 'buildProcessStock.php';
 require_once 'planTree.php';
$required_qty = $production_qty; // Set the required quantity for the root process
// insert into plan table and get plan_id
$plan_id = 0; // Replace with the actual plan ID
// check if there is negative stock stop the process and exit
$sql_check_negative_stock = "SELECT * FROM jaysan_stock WHERE qty < 0";
$result_check_negative_stock = $conn->query($sql_check_negative_stock);
if ($result_check_negative_stock->num_rows > 0) {
  $result_json['error'] = "Negative stock found, stopping the process.";
  echo json_encode($result_json);
  exit;
}
try {
    $conn->begin_transaction();
$sql_insert_plan = "INSERT INTO production_planner (plan_name, created_by,due_date) VALUES ('$plan_name', $created_by, '$due_date')";
$conn->query($sql_insert_plan);
if ($conn->affected_rows > 0) {
    $plan_id = $conn->insert_id;
    $result_json['message'] = "Inserted plan with ID: $plan_id";

} else {
    throw new Exception("Error inserting plan: " . $conn->error);
}

// insert into production_planner_parts table for each assign_id in $assign_id_array
foreach ($assign_id_array as $assign_id) {
    $sql_insert_planner_parts = "INSERT INTO production_planner_parts (planner_id, assign_id) VALUES ($plan_id, $assign_id)";

    $conn->query($sql_insert_planner_parts);
    if ($conn->affected_rows > 0) {
        $result_json['message'] = "Inserted assign_id: $assign_id into production_planner_parts";
    } else {
        throw new Exception("Error inserting assign_id: $assign_id into production_planner_parts: " . $conn->error);
    }
}



$trees = [];

foreach ($process_ids as $process_id) {

    $tree = buildTree(
        $conn,
        $process_id,
        $required_qty
    );

    $trees[] = $tree;
}



$partIds = [];
$collectedProcessIds = [];

foreach ($trees as $tree) {

    collectPartIds($tree, $partIds);

    collectProcessIds($tree, $collectedProcessIds);
}

// Convert keys to normal array
$partIds = array_keys($partIds);


// if partid null do not add in comma separated string
$part_ids = [];
$process_ids = [];


foreach ($partIds as $key => $partId) {
    
   if (!is_null($partId) && $partId !== '' && $partId !== '0' && $partId !== 'NULL' && $partId > 0) {
        $part_ids[] = $partId;
    }
 
}
$part_ids_str = implode(',', $part_ids);


$collectedProcessIds = array_keys($collectedProcessIds);




foreach ($collectedProcessIds as $key => $processId) {
    
   if (!is_null($processId) && $processId !== '' && $processId !== '0' && $processId !== 'NULL' && $processId > 0) {
        $process_ids[] = $processId;
    }
 
}
$process_ids_str = implode(',', $process_ids);
$partStock = [];
if(count($part_ids) > 0) {
$partStock = buildPartStock($conn, $part_ids_str);
}
$processStock = [];
if(count($process_ids) > 0) {
    $processStock = buildProcessStock($conn, $process_ids_str);
}

$demandReserve = [];
$demands = [];
$summary = [];

foreach ($trees as &$tree) {

    planTree(
        $tree,
        $partStock,
        $processStock,
        $demandReserve,
        $demands,
        $summary
    );
}

unset($tree);

// get array as for each

// print_r($demandReserve);
$result_json['demandReserve'] = $demandReserve;
foreach ($demandReserve as $key => $value) {
    
$output_part = $value['output_part'];
    $process_id = $value['process_id'];
    $part_id = $value['output_part'];
    $qty = $value['qty'];
    // get stock  from stock table and reserve that stock until $qty = 0
$sql_get_stock = "SELECT stock_id,available_qty FROM stock_reserve_view WHERE process_id = $process_id AND available_qty > 0 ORDER BY stock_id ASC";
    if($output_part > 0)
        {
            
            $sql_get_stock = "SELECT stock_id,available_qty FROM stock_reserve_view WHERE part_id = $output_part AND available_qty > 0 ORDER BY stock_id ASC";
        }

    
    $result = $conn->query($sql_get_stock);
    while ($row = $result->fetch_assoc()) {
        
        $stock_id = $row['stock_id'];
        $available_qty = $row['available_qty'];

        if ($qty <= 0) {
            break;
        }

        if ($available_qty >= $qty) {
            // Reserve the required quantity from this stock insert on duplicate key update reserved_qty = reserved_qty + $qty
            $sql_reserve_stock = "INSERT INTO stock_reserve (stock_id, reserve_qty,reserve_type) VALUES ($stock_id, $qty, 'demand')
            ON DUPLICATE KEY UPDATE reserve_qty = reserve_qty + $qty";
            $conn->query($sql_reserve_stock);
            $result_json['message'] = "Reserved $qty from Stock ID: $stock_id";
            $qty = 0; // All required quantity has been reserved
        } else {
            // Reserve all available quantity from this stock and continue to the next stock
            $sql_reserve_stock = "INSERT INTO stock_reserve (stock_id, reserve_qty,reserve_type) VALUES ($stock_id, $available_qty, 'demand')
            ON DUPLICATE KEY UPDATE reserve_qty = reserve_qty + $available_qty";
            $conn->query($sql_reserve_stock);
            $result_json['message'] = "Reserved $available_qty from Stock ID: $stock_id";
            $qty -= $available_qty; // Decrease the remaining required quantity
        }
    }

    if ($qty > 0) {
        $result_json['warning'] = "Not enough stock available to reserve the required quantity for Process ID: $process_id. Remaining quantity to reserve: $qty";
    }
}

$result_json['demand'] =$demands;

foreach ($demands as $key => $value) {
     $process_id = sql_nullable($value['process_id']);
    $qty = $value['qty'];
    $part_id = sql_nullable($value['output_part']);


$process_name = "";

    // get process_name,outputpart from jaysan_process_view
$sql_get_process = "SELECT process_name, final_part FROM jaysan_process_view WHERE process_id = " . $value['process_id'];
$result_process = $conn->query($sql_get_process);
$process_name = '';
$output_part_from_view = '';
if ($row_process = $result_process->fetch_assoc()) {
   $result_json['demand'][$key]['process_name'] = $row_process['process_name'];
   $result_json['demand'][$key]['output_part'] = $row_process['final_part'];
$process_name = $row_process['process_name'];
    // echo "process: " . $row_process['process_name'] . ' - part: ' . $row_process['final_part'] . "\n";
}
if($process_name == "purchase" || $process_name == "PURCHASE") {
// insert this demand into mrf request table
$sql_insert_mrf_request = "INSERT INTO mrf_request( part_id, qty, plan_id, process_id) VALUES ($part_id, $qty, $plan_id, $process_id)";

    $conn->query($sql_insert_mrf_request);
    if ($conn->affected_rows > 0) {
        $result_json['message'] = "Inserted MRF request for Process ID: $process_id, Quantity: $qty";
    }
    else
        {
            throw new Exception("Error inserting MRF request for Process ID: $process_id, Quantity: $qty: " . $conn->error);
        }
}
else
    {
    // insert into demands table if not exist else update qty = qty + $qty
    $sql_insert_demand = "INSERT INTO demand (part_id, process_id, demand_qty,plan_id,created_by) VALUES ($part_id, $process_id, $qty, $plan_id, $created_by) on duplicate key update demand_qty = demand_qty + $qty";
  
    $conn->query($sql_insert_demand);
  
    if ($conn->affected_rows > 0) {
        $result_json['message'] = "Inserted demand for Process ID: $process_id, Quantity: $qty";
    }
    else
        {
            throw new Exception("Error inserting demand for Process ID: $process_id, Quantity: $qty: " . $conn->error);
        }
    }


}


    
 $conn->commit();

  $result_json['success'] = true;
 

}
catch (Exception $e) {
    $conn->rollback();
    $result_json['success'] = false;
    $result_json['error'] = $e->getMessage();
   
}
 echo json_encode($result_json);

$conn->close();

 ?>




