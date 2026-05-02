<?php
include 'database.php';

// جلب الطلبات قيد التنفيذ
$sql = "SELECT o.id, o.customer_name, o.table_number, o.notes, 
        GROUP_CONCAT(CONCAT(oi.item_name, ' (', oi.quantity, ')')) AS items,
        SUM(oi.quantity) AS total_items
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.status = 'processing'
        GROUP BY o.id
        ORDER BY o.id DESC";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo '<div class="order-item processing">';
        echo '<strong>طلب قيد التنفيذ - طاولة ' . htmlspecialchars($row['table_number']) . '</strong>';
        echo '<p>اسم الزبون: <span>' . htmlspecialchars($row['customer_name']) . '</span></p>';
        
        echo '<div class="items-list">';
        $items = explode(',', $row['items']);
        foreach ($items as $item) {
            echo '<div class="item-row"><span>' . htmlspecialchars($item) . '</span></div>';
        }
        echo '</div>';
        
        if (!empty($row['notes'])) {
            echo '<div class="notes"><strong>ملاحظات:</strong> ' . htmlspecialchars($row['notes']) . '</div>';
        }
        
        echo '<div class="total-price">عدد العناصر: ' . $row['total_items'] . '</div>';
        
        // Fix the button name to use complete_order instead of process_order
        echo '<form method="POST" class="order-actions">';
        echo '<input type="hidden" name="order_id" value="' . $row['id'] . '">';
        echo '<button type="submit" name="complete_order" class="btn btn-complete">تم التنفيذ</button>';
        echo '</form>';
        
        echo '</div>';
    }
} else {
    echo '<p>لا توجد طلبات قيد التنفيذ</p>';
}

$conn->close();
?>