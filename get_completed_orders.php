<?php
include 'database.php';

// جلب الطلبات المكتملة
$sql = "SELECT o.id, o.customer_name, o.table_number, o.notes, o.created_at,
        GROUP_CONCAT(CONCAT(oi.item_name, ' (', oi.quantity, ') - ', oi.price, ' ₪')) AS items,
        SUM(oi.quantity) AS total_items,
        SUM(oi.quantity * oi.price) AS total_price
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.status = 'completed'
        GROUP BY o.id
        ORDER BY o.id ASC
        LIMIT 20";

$result = $conn->query($sql);

// يجب أن يكون لديك كود مشابه لهذا في ملف get_completed_orders.php
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo '<div class="order-item completed">';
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
        
        // إضافة وقت إرسال الطلب
        if (isset($row['created_at'])) {
            echo '<div class="order-time">وقت الطلب: ' . date('H:i', strtotime($row['created_at'])) . '</div>';
        }
        
        echo '<form method="POST" class="order-actions">';
        echo '<input type="hidden" name="order_id" value="' . $row['id'] . '">';
        // Add this before the delete button
                        echo '<button type="button" onclick="printOrder(\'' . htmlspecialchars($row['customer_name']) . '\', \'' . htmlspecialchars($row['items']) . '\', ' . $row['total_price'] . ', ' . $row['id'] . ')" class="btn btn-print">طباعة</button>';
        echo '<button type="submit" name="delete_order" class="btn btn-delete">حذف</button>';
        echo '</form>';

        echo '</div>';
    }
} else {
    echo '<div class="empty-state">';
    echo '<i class="fas fa-check-circle"></i>';
    echo '<p>لا توجد طلبات مكتملة</p>';
    echo '</div>';
}

// إضافة سكريبت الطباعة
echo '<script>
function printOrder(orderId) {
    // إنشاء نافذة طباعة جديدة
    const printWindow = window.open("print_order.php?id=" + orderId, "_blank", "width=600,height=600");
    
    // طباعة النافذة عند تحميلها
    printWindow.onload = function() {
        printWindow.print();
    };
}
</script>';

// إغلاق الاتصال
$conn->close();
?>