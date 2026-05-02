<?php
include 'database.php';

// جلب الطلبات المكتملة مجمعة حسب رقم الطاولة
$sql = "SELECT 
        MAX(o.id) as id, 
        MAX(o.customer_name) as customer_name, 
        o.table_number, 
        MAX(o.notes) as notes, 
        MAX(o.created_at) as created_at,
        GROUP_CONCAT(CONCAT(oi.item_name, ' (', oi.quantity, ') - ', oi.price, ' ₪')) AS items,
        SUM(oi.quantity) AS total_items,
        SUM(oi.quantity * oi.price) AS total_price
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.status = 'completed' AND DATE(o.created_at) = CURDATE()
        GROUP BY o.table_number
        ORDER BY MAX(o.created_at) DESC";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // تغيير طريقة عرض الطلبات المكتملة إلى مربعات
        echo '<div class="completed-order-box" onclick="showOrderDetails(' . 
            $row['id'] . ', \'' . 
            htmlspecialchars($row['customer_name']) . '\', \'' . 
            htmlspecialchars($row['table_number']) . '\', \'' . 
            htmlspecialchars(str_replace("'", "\\'", $row['items'])) . '\', \'' . 
            htmlspecialchars(str_replace("'", "\\'", $row['notes'] ?? '')) . '\', ' . 
            $row['total_price'] . ', \'' . 
            date('H:i', strtotime($row['created_at'])) . '\')">';
        echo '<div class="table-number">' . htmlspecialchars($row['table_number']) . '</div>';
        echo '<div class="order-id">#' . $row['id'] . '</div>';
        echo '</div>';
    }
} else {
    echo '<div class="empty-state">';
    echo '<i class="fas fa-check-circle"></i>';
    echo '<p>لا توجد طلبات مكتملة</p>';
    echo '</div>';
}

// إغلاق الاتصال
$conn->close();
?>