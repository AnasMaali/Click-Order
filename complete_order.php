<?php
include 'database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = $_POST['order_id'];
    
    // Get the order details
    $stmt = $conn->prepare("
        SELECT o.id, o.customer_name, o.table_number, o.notes, o.created_at,
        GROUP_CONCAT(CONCAT(oi.item_name, ' (', oi.quantity, ') - ', oi.price, ' ₪')) AS items,
        SUM(oi.quantity) AS total_items,
        SUM(oi.quantity * oi.price) AS total_price
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.id = ?
        GROUP BY o.id
    ");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order_data = $result->fetch_assoc();
    $stmt->close();
    
    if ($order_data) {
        $table_number = $order_data['table_number'];
        
        // Check if there's already a completed order for this table today
        $stmt = $conn->prepare("
            SELECT o.id, o.customer_name, o.notes 
            FROM orders o
            WHERE o.table_number = ? AND o.status = 'completed' AND DATE(o.created_at) = CURDATE() AND o.id != ?
            ORDER BY o.id ASC LIMIT 1
        ");
        $stmt->bind_param("si", $table_number, $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $existing_order = $result->fetch_assoc();
        $stmt->close();
        
        if ($existing_order) {
            // If there's an existing completed order for this table, move items to it
            $existing_id = $existing_order['id'];
            
            // Combine customer names if they're different
            if ($existing_order['customer_name'] != $order_data['customer_name'] && !empty($order_data['customer_name'])) {
                $combined_name = $existing_order['customer_name'];
                if (!empty($combined_name)) {
                    $combined_name .= ' + ' . $order_data['customer_name'];
                } else {
                    $combined_name = $order_data['customer_name'];
                }
                
                $stmt = $conn->prepare("UPDATE orders SET customer_name = ? WHERE id = ?");
                $stmt->bind_param("si", $combined_name, $existing_id);
                $stmt->execute();
                $stmt->close();
            }
            
            // Combine notes if they're different
            if (!empty($order_data['notes']) && $existing_order['notes'] != $order_data['notes']) {
                $combined_notes = $existing_order['notes'];
                if (!empty($combined_notes)) {
                    $combined_notes .= ' | ' . $order_data['notes'];
                } else {
                    $combined_notes = $order_data['notes'];
                }
                
                $stmt = $conn->prepare("UPDATE orders SET notes = ? WHERE id = ?");
                $stmt->bind_param("si", $combined_notes, $existing_id);
                $stmt->execute();
                $stmt->close();
            }
            
            // Get the items from the current order
            $stmt = $conn->prepare("SELECT item_name, quantity, price FROM order_items WHERE order_id = ?");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $items_result = $stmt->get_result();
            $items = [];
            while ($row = $items_result->fetch_assoc()) {
                $items[] = $row;
            }
            $stmt->close();
            
            // Add the items to the existing order
            foreach ($items as $item) {
                // Check if this item already exists in the existing order
                $stmt = $conn->prepare("
                    SELECT id, quantity FROM order_items 
                    WHERE order_id = ? AND item_name = ? AND price = ?
                ");
                $stmt->bind_param("isd", $existing_id, $item['item_name'], $item['price']);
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
                    $stmt->bind_param("isid", $existing_id, $item['item_name'], $item['quantity'], $item['price']);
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
            $stmt->bind_param("ii", $existing_id, $existing_id);
            $stmt->execute();
            $stmt->close();
            
            // Delete the current order items
            $stmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $stmt->close();
            
            // Delete the current order
            $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $stmt->close();
        } else {
            // If no existing completed order for this table, just mark this one as completed
            $stmt = $conn->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
            $stmt->bind_param("i", $order_id);
            $stmt->execute();
            $stmt->close();
        }
        
        // Redirect back to admin.php
        header("Location: admin.php");
        exit;
    } else {
        echo "Error: Order not found.";
    }
    
    $conn->close();
}
?>