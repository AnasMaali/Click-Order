<?php
include 'database.php';

// إنشاء Triggers لتحديث جدول unified_orders تلقائياً

// حذف الـ Triggers الموجودة إذا كانت موجودة
$conn->query("DROP TRIGGER IF EXISTS after_history_insert");
$conn->query("DROP TRIGGER IF EXISTS after_history_update");
$conn->query("DROP TRIGGER IF EXISTS after_history_delete");
$conn->query("DROP TRIGGER IF EXISTS after_direct_insert");
$conn->query("DROP TRIGGER IF EXISTS after_direct_update");
$conn->query("DROP TRIGGER IF EXISTS after_direct_delete");
$conn->query("DROP TRIGGER IF EXISTS after_direct_items_insert");
$conn->query("DROP TRIGGER IF EXISTS after_direct_items_update");
$conn->query("DROP TRIGGER IF EXISTS after_direct_items_delete");

// Trigger للإضافة في جدول history
$trigger1 = "
CREATE TRIGGER after_history_insert
AFTER INSERT ON history
FOR EACH ROW
BEGIN
    INSERT INTO unified_orders (order_id, customer_name, table_number, items, notes, total_price, created_at, completed_at, order_type, source_id)
    VALUES (NEW.order_id, NEW.customer_name, NEW.table_number, NEW.items, NEW.notes, NEW.total_price, NEW.created_at, NEW.completed_at, 'table', NEW.id);
END;
";

// Trigger للتحديث في جدول history
$trigger2 = "
CREATE TRIGGER after_history_update
AFTER UPDATE ON history
FOR EACH ROW
BEGIN
    UPDATE unified_orders 
    SET order_id = NEW.order_id,
        customer_name = NEW.customer_name,
        table_number = NEW.table_number,
        items = NEW.items,
        notes = NEW.notes,
        total_price = NEW.total_price,
        created_at = NEW.created_at,
        completed_at = NEW.completed_at
    WHERE source_id = NEW.id AND order_type = 'table';
END;
";

// Trigger للحذف من جدول history
$trigger3 = "
CREATE TRIGGER after_history_delete
AFTER DELETE ON history
FOR EACH ROW
BEGIN
    DELETE FROM unified_orders 
    WHERE source_id = OLD.id AND order_type = 'table';
END;
";

// Trigger للإضافة في جدول direct
$trigger4 = "
CREATE TRIGGER after_direct_insert
AFTER INSERT ON direct
FOR EACH ROW
BEGIN
    INSERT INTO unified_orders (order_id, customer_name, table_number, items, notes, total_price, created_at, completed_at, order_type, source_id)
    VALUES (
        NEW.id, 
        NEW.customer_name, 
        '', 
        (SELECT GROUP_CONCAT(CONCAT(di.quantity, ' × ', di.item_name, ' (', di.price, ' ₪) = ', di.total, ' ₪') SEPARATOR '<br>')
         FROM direct_items di
         WHERE di.order_id = NEW.id),
        NEW.notes, 
        NEW.total_price, 
        NEW.created_at, 
        NEW.created_at, 
        'direct', 
        NEW.id
    );
END;
";

// Trigger للتحديث في جدول direct
$trigger5 = "
CREATE TRIGGER after_direct_update
AFTER UPDATE ON direct
FOR EACH ROW
BEGIN
    UPDATE unified_orders 
    SET order_id = NEW.id,
        customer_name = NEW.customer_name,
        notes = NEW.notes,
        total_price = NEW.total_price,
        created_at = NEW.created_at,
        completed_at = NEW.created_at,
        items = (SELECT GROUP_CONCAT(CONCAT(di.quantity, ' × ', di.item_name, ' (', di.price, ' ₪) = ', di.total, ' ₪') SEPARATOR '<br>')
                FROM direct_items di
                WHERE di.order_id = NEW.id)
    WHERE source_id = NEW.id AND order_type = 'direct';
END;
";

// Trigger للحذف من جدول direct
$trigger6 = "
CREATE TRIGGER after_direct_delete
AFTER DELETE ON direct
FOR EACH ROW
BEGIN
    DELETE FROM unified_orders 
    WHERE source_id = OLD.id AND order_type = 'direct';
END;
";

// Trigger للتعامل مع التغييرات في جدول direct_items (إضافة)
$trigger7 = "
CREATE TRIGGER after_direct_items_insert
AFTER INSERT ON direct_items
FOR EACH ROW
BEGIN
    UPDATE unified_orders 
    SET items = (SELECT GROUP_CONCAT(CONCAT(di.quantity, ' × ', di.item_name, ' (', di.price, ' ₪) = ', di.total, ' ₪') SEPARATOR '<br>')
                FROM direct_items di
                WHERE di.order_id = NEW.order_id)
    WHERE source_id = NEW.order_id AND order_type = 'direct';
END;
";

// Trigger للتعامل مع التغييرات في جدول direct_items (تحديث)
$trigger8 = "
CREATE TRIGGER after_direct_items_update
AFTER UPDATE ON direct_items
FOR EACH ROW
BEGIN
    UPDATE unified_orders 
    SET items = (SELECT GROUP_CONCAT(CONCAT(di.quantity, ' × ', di.item_name, ' (', di.price, ' ₪) = ', di.total, ' ₪') SEPARATOR '<br>')
                FROM direct_items di
                WHERE di.order_id = NEW.order_id)
    WHERE source_id = NEW.order_id AND order_type = 'direct';
END;
";

// Trigger للتعامل مع التغييرات في جدول direct_items (حذف)
$trigger9 = "
CREATE TRIGGER after_direct_items_delete
AFTER DELETE ON direct_items
FOR EACH ROW
BEGIN
    UPDATE unified_orders 
    SET items = (SELECT GROUP_CONCAT(CONCAT(di.quantity, ' × ', di.item_name, ' (', di.price, ' ₪) = ', di.total, ' ₪') SEPARATOR '<br>')
                FROM direct_items di
                WHERE di.order_id = OLD.order_id)
    WHERE source_id = OLD.order_id AND order_type = 'direct';
END;
";

// تنفيذ الـ Triggers
if ($conn->multi_query($trigger1)) {
    do {
        // استهلاك النتائج
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger2)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger3)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger4)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger5)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger6)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger7)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger8)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

if ($conn->multi_query($trigger9)) {
    do {
        if ($result = $conn->store_result()) {
            $result->free();
        }
    } while ($conn->more_results() && $conn->next_result());
}

echo "تم إنشاء الـ Triggers بنجاح!";

// إغلاق الاتصال
$conn->close();
?>