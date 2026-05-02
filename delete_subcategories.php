<?php
include 'database.php';

// بدء المعاملة لضمان تنفيذ جميع العمليات بنجاح أو التراجع عنها جميعًا
$conn->begin_transaction();

try {
    // 1. نقل جميع العناصر من الأصناف الفرعية إلى الأصناف الرئيسية المقابلة
    $sql = "UPDATE items i 
            JOIN categories c ON i.category_id = c.id 
            SET i.category_id = c.parent_id 
            WHERE c.parent_id IS NOT NULL";
    $conn->query($sql);
    
    // 2. حذف جميع العناصر المتبقية في الأصناف الفرعية (إذا كان هناك أي عناصر لم يتم نقلها)
    $sql = "DELETE FROM items 
            WHERE category_id IN (SELECT id FROM categories WHERE parent_id IS NOT NULL)";
    $conn->query($sql);
    
    // 3. حذف جميع الأصناف الفرعية
    $sql = "DELETE FROM categories WHERE parent_id IS NOT NULL";
    $conn->query($sql);
    
    // تأكيد المعاملة
    $conn->commit();
    
    echo "<div style='text-align: center; margin-top: 50px; font-family: Arial;'>";
    echo "<h2>تم حذف جميع الأصناف الفرعية بنجاح</h2>";
    echo "<p>تم نقل العناصر الموجودة في الأصناف الفرعية إلى الأصناف الرئيسية المقابلة.</p>";
    echo "<a href='manage_items.php' style='display: inline-block; padding: 10px 20px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px;'>العودة إلى إدارة الأصناف</a>";
    echo "</div>";
    
} catch (Exception $e) {
    // التراجع عن المعاملة في حالة حدوث خطأ
    $conn->rollback();
    
    echo "<div style='text-align: center; margin-top: 50px; font-family: Arial;'>";
    echo "<h2>حدث خطأ أثناء حذف الأصناف الفرعية</h2>";
    echo "<p>الخطأ: " . $e->getMessage() . "</p>";
    echo "<a href='manage_items.php' style='display: inline-block; padding: 10px 20px; background-color: #f44336; color: white; text-decoration: none; border-radius: 5px;'>العودة إلى إدارة الأصناف</a>";
    echo "</div>";
}

$conn->close();
?>