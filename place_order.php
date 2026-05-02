<?php
include 'database.php';
include 'merge_orders.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get order data
    $customer_name = isset($_POST['customer_name']) ? $_POST['customer_name'] : '';
    $table_number = $_POST['table_number'];
    $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
    $items = json_decode($_POST['items'], true);
    
    // Check if there's an existing order for this table
    $existing_order_id = checkAndMergeOrder($conn, $table_number, $customer_name, $notes);
    
    if ($existing_order_id) {
        // If there's an existing order, add items to it
        addItemsToOrder($conn, $existing_order_id, $items);
        $order_id = $existing_order_id;
    } else {
        // If no existing order, create a new one
        $stmt = $conn->prepare("INSERT INTO orders (customer_name, table_number, notes, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("sss", $customer_name, $table_number, $notes);
        $stmt->execute();
        $order_id = $conn->insert_id;
        $stmt->close();
        
        // Add items to the new order
        addItemsToOrder($conn, $order_id, $items);
    }
    
    // Return success response
    echo json_encode(['success' => true, 'order_id' => $order_id]);
    
    $conn->close();
}
?>