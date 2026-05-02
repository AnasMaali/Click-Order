<?php
include 'database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    $customer_name = $_POST['customer_name'];
    $notes = $_POST['notes'];
    
    $item_names = $_POST['item_name'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $prices = $_POST['price'] ?? [];
    
    // Get date parameters for redirect
    $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
    $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';
    
    try {
        $conn->begin_transaction();
        
        // Update order details
        $update_order_sql = "UPDATE direct SET customer_name = ?, notes = ? WHERE id = ?";
        $update_order_stmt = $conn->prepare($update_order_sql);
        $update_order_stmt->bind_param("ssi", $customer_name, $notes, $order_id);
        $update_order_stmt->execute();
        $update_order_stmt->close();
        
        // Delete existing items
        $delete_items_sql = "DELETE FROM direct_items WHERE order_id = ?";
        $delete_items_stmt = $conn->prepare($delete_items_sql);
        $delete_items_stmt->bind_param("i", $order_id);
        $delete_items_stmt->execute();
        $delete_items_stmt->close();
        
        // Insert updated items
        $total_price = 0;
        $total_items = 0;
        
        $insert_item_sql = "INSERT INTO direct_items (order_id, item_name, quantity, price, total) VALUES (?, ?, ?, ?, ?)";
        $insert_item_stmt = $conn->prepare($insert_item_sql);
        
        for ($i = 0; $i < count($item_names); $i++) {
            $item_name = $item_names[$i];
            $quantity = (int)$quantities[$i];
            $price = (float)$prices[$i];
            $total = $quantity * $price;
            
            $total_price += $total;
            $total_items += $quantity;
            
            $insert_item_stmt->bind_param("isids", $order_id, $item_name, $quantity, $price, $total);
            $insert_item_stmt->execute();
        }
        
        $insert_item_stmt->close();
        
        // Update order totals
        $update_totals_sql = "UPDATE direct SET total_price = ?, total_items = ? WHERE id = ?";
        $update_totals_stmt = $conn->prepare($update_totals_sql);
        $update_totals_stmt->bind_param("dii", $total_price, $total_items, $order_id);
        $update_totals_stmt->execute();
        $update_totals_stmt->close();
        
        $conn->commit();
        
        // Build redirect URL with date parameters
        $redirect_url = "purchase_history.php?updated=1";
        if (!empty($start_date) && !empty($end_date)) {
            $redirect_url .= "&start_date=" . urlencode($start_date) . "&end_date=" . urlencode($end_date);
        }
        
        // Redirect back to purchase history
        header("Location: " . $redirect_url);
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo "Error: " . $e->getMessage();
    }
}
?>