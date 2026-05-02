<?php
include 'database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_history'])) {
    $history_id = $_POST['history_id'];
    $customer_name = $_POST['customer_name'];
    $table_number = $_POST['table_number'];
    $notes = $_POST['notes'];
    $total_price = $_POST['total_price'];
    
    // Process items data
    $items_array = [];
    
    // Check if we have the JSON data
    if (isset($_POST['items_data']) && !empty($_POST['items_data'])) {
        // Use the JSON data
        $items_data = json_decode($_POST['items_data'], true);
        
        foreach ($items_data as $item) {
            if (!empty($item['name'])) {
                $item_text = $item['quantity'] . ' × ' . $item['name'] . ' - ' . 
                             number_format($item['quantity'] * $item['price'], 2) . ' ₪';
                $items_array[] = $item_text;
            }
        }
    } else {
        // Fallback to the old method
        if (isset($_POST['item_name']) && is_array($_POST['item_name'])) {
            $item_names = $_POST['item_name'];
            $item_quantities = $_POST['item_quantity'];
            $item_prices = $_POST['item_price'];
            
            for ($i = 0; $i < count($item_names); $i++) {
                if (!empty($item_names[$i])) {
                    $item_text = $item_quantities[$i] . ' × ' . $item_names[$i] . ' - ' . 
                                 number_format($item_quantities[$i] * $item_prices[$i], 2) . ' ₪';
                    $items_array[] = $item_text;
                }
            }
        }
    }
    
    // Join items into a comma-separated string
    $items_string = implode(',', $items_array);
    
    // Update the history record
    $stmt = $conn->prepare("UPDATE history SET customer_name = ?, table_number = ?, items = ?, notes = ?, total_price = ? WHERE id = ?");
    $stmt->bind_param("ssssdi", $customer_name, $table_number, $items_string, $notes, $total_price, $history_id);
    
    if ($stmt->execute()) {
        // Redirect back to log.php
        $redirect_url = "log.php";
        if (isset($_POST['date_filter'])) {
            $redirect_url .= "?date=" . $_POST['date_filter'];
        }
        header("Location: " . $redirect_url);
        exit;
    } else {
        echo "Error updating record: " . $conn->error;
    }
    
    $stmt->close();
    $conn->close();
}
?>