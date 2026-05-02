<?php
include 'database.php';

if (isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    $response = ['order' => null, 'items' => []];
    
    // Get order data
    $order_sql = "SELECT id, customer_name, notes, total_price 
                 FROM direct 
                 WHERE id = ?";
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param("i", $order_id);
    $order_stmt->execute();
    $order_result = $order_stmt->get_result();
    
    if ($order_result->num_rows > 0) {
        $response['order'] = $order_result->fetch_assoc();
        
        // Get order items
        $items_sql = "SELECT id, item_name, quantity, price, total 
                     FROM direct_items 
                     WHERE order_id = ?";
        $items_stmt = $conn->prepare($items_sql);
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        
        while ($item = $items_result->fetch_assoc()) {
            $response['items'][] = $item;
        }
        
        $items_stmt->close();
    }
    
    $order_stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No order ID provided']);
}
?>