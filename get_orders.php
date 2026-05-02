<?php
include 'database.php';

// جلب الطلبات الجديدة
$sql = "SELECT o.id, o.customer_name, o.table_number, o.notes, o.created_at,
        GROUP_CONCAT(CONCAT(oi.item_name, ' (', oi.quantity, ') - ', oi.price, ' ₪')) AS items,
        SUM(oi.quantity) AS total_items,
        SUM(oi.quantity * oi.price) AS total_price
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.status IS NULL OR o.status != 'completed'
        GROUP BY o.id
        ORDER BY o.id ASC";

$result = $conn->query($sql);


if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo '<div class="order-item">';
        echo '<strong>طلب رقم #' . $row['id'] . '</strong><br>';
        echo '<strong>طاولة رقم ' . htmlspecialchars($row['table_number']) . '</strong>';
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
        echo '<div class="total-price">المجموع الكلي: ' . number_format($row['total_price'], 2) . ' ₪</div>';
        
        // إضافة وقت الطلب للطلبات الحالية
        if (isset($row['created_at']) && !empty($row['created_at'])) {
            echo '<div class="order-time">وقت الطلب: ' . date('H:i', strtotime($row['created_at'])) . '</div>';
        } else {
            echo '<div class="order-time">وقت الطلب: غير متوفر</div>';
        }

        echo '<form method="POST" class="order-actions">';
        echo '<input type="hidden" name="order_id" value="' . $row['id'] . '">';
        // Add this before the complete order button
                        echo '<button type="button" onclick="printOrder(\'' . htmlspecialchars($row['customer_name']) . '\', \'' . htmlspecialchars($row['items']) . '\', ' . $row['total_price'] . ', ' . $row['id'] . ')" class="btn btn-print">طباعة</button>';
        echo '<button type="submit" name="complete_order" class="btn btn-complete">تم التنفيذ</button>';
        echo '</form>';

        echo '</div>';
    }
} else {
    echo '<div class="empty-state">';
    echo '<i class="fas fa-coffee"></i>';
    echo '<p>لا توجد طلبات حالية</p>';
    echo '</div>';
}

// إغلاق الاتصال
$conn->close();
?>
