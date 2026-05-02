<?php
include 'database.php';

/**
 * Function to check if there's an existing open order for a table and merge if needed
 * 
 * @param object $conn Database connection
 * @param string $table_number Table number
 * @param string $customer_name Customer name
 * @param string $notes Order notes
 * @return int|bool Returns the existing order ID if found, false otherwise
 */
function checkAndMergeOrder($conn, $table_number, $customer_name = '', $notes = '') {
    // Check if there's an existing open order for this table
    $stmt = $conn->prepare("
        SELECT id, customer_name, notes 
        FROM orders 
        WHERE table_number = ? AND (status IS NULL OR status != 'completed')
        ORDER BY id ASC LIMIT 1
    ");
    $stmt->bind_param("s", $table_number);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing_order = $result->fetch_assoc();
    $stmt->close();
    
    if ($existing_order) {
        // If there's an existing order, update customer name if needed
        if (!empty($customer_name) && $existing_order['customer_name'] != $customer_name) {
            $combined_name = $existing_order['customer_name'];
            if (!empty($combined_name)) {
                $combined_name .= ' + ' . $customer_name;
            } else {
                $combined_name = $customer_name;
            }
            
            $stmt = $conn->prepare("UPDATE orders SET customer_name = ? WHERE id = ?");
            $stmt->bind_param("si", $combined_name, $existing_order['id']);
            $stmt->execute();
            $stmt->close();
        }
        
        // Update notes if needed
        if (!empty($notes) && $existing_order['notes'] != $notes) {
            $combined_notes = $existing_order['notes'];
            if (!empty($combined_notes)) {
                $combined_notes .= ' | ' . $notes;
            } else {
                $combined_notes = $notes;
            }
            
            $stmt = $conn->prepare("UPDATE orders SET notes = ? WHERE id = ?");
            $stmt->bind_param("si", $combined_notes, $existing_order['id']);
            $stmt->execute();
            $stmt->close();
        }
        
        return $existing_order['id'];
    }
    
    return false;
}

/**
 * Function to add items to an existing order
 * 
 * @param object $conn Database connection
 * @param int $order_id Order ID
 * @param array $items Array of items (each with item_name, quantity, price)
 */
function addItemsToOrder($conn, $order_id, $items) {
    foreach ($items as $item) {
        // Check if this item already exists in the order
        $stmt = $conn->prepare("
            SELECT id, quantity FROM order_items 
            WHERE order_id = ? AND item_name = ? AND price = ?
        ");
        $stmt->bind_param("isd", $order_id, $item['item_name'], $item['price']);
        $stmt->execute();
        $existing_item_result = $stmt->get_result();
        $existing_item = $existing_item_result->fetch_assoc();
        $stmt->close();
        
        if ($existing_item) {
            // If item exists, update the quantity
            $new_quantity = $existing_item['quantity'] + $item['quantity'];
            $stmt = $conn->prepare("UPDATE order_items SET quantity = ? WHERE id = ?");
            $stmt->bind_param("ii", $new_quantity, $existing_item['id']);
            $stmt->execute();
            $stmt->close();
        } else {
            // If item doesn't exist, add it
            $stmt = $conn->prepare("
                INSERT INTO order_items (order_id, item_name, quantity, price)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("isid", $order_id, $item['item_name'], $item['quantity'], $item['price']);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    // Update the total price in the orders table
    $stmt = $conn->prepare("
        UPDATE orders o
        SET o.total_price = (
            SELECT SUM(oi.quantity * oi.price)
            FROM order_items oi
            WHERE oi.order_id = ?
        )
        WHERE o.id = ?
    ");
    $stmt->bind_param("ii", $order_id, $order_id);
    $stmt->execute();
    $stmt->close();
}
?>