<?php
include 'database.php';

// بدء المعاملة
$conn->begin_transaction();

try {
    // الحصول على جميع الفئات
    $categories_result = $conn->query("SELECT id FROM categories");
    
    while ($category = $categories_result->fetch_assoc()) {
        $category_id = $category['id'];
        
        // الحصول على العناصر في هذه الفئة
        $items_result = $conn->query("SELECT id FROM items WHERE category_id = $category_id ORDER BY id");
        
        $order = 1;
        while ($item = $items_result->fetch_assoc()) {
            $item_id = $item['id'];
            
            // تحديث ترتيب العرض
            $conn->query("UPDATE items SET display_order = $order WHERE id = $item_id");
            $order++;
        }
    }
    
    // تأكيد المعاملة
    $conn->commit();
    
    echo "<div style='text-align: center; margin-top: 50px; font-family: Arial;'>";
    echo "<h2>تم إعادة ترتيب العناصر بنجاح</h2>";
    echo "<a href='manage_items.php' style='display: inline-block; padding: 10px 20px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px;'>العودة إلى إدارة الأصناف</a>";
    echo "</div>";
    
} catch (Exception $e) {
    // التراجع عن المعاملة في حالة حدوث خطأ
    $conn->rollback();
    
    echo "<div style='text-align: center; margin-top: 50px; font-family: Arial;'>";
    echo "<h2>حدث خطأ أثناء إعادة ترتيب العناصر</h2>";
    echo "<p>الخطأ: " . $e->getMessage() . "</p>";
    echo "<a href='manage_items.php' style='display: inline-block; padding: 10px 20px; background-color: #f44336; color: white; text-decoration: none; border-radius: 5px;'>العودة إلى إدارة الأصناف</a>";
    echo "</div>";
}

$conn->close();
?>