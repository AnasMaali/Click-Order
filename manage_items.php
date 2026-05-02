<?php
include 'database.php';

// Handle form submissions
// أضف هذا الكود في قسم معالجة النماذج (في بداية الملف)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add new item
    if (isset($_POST['add_item'])) {
        $name = $_POST['item_name'];
        $price = $_POST['item_price'];
        $original_price = !empty($_POST['original_price']) ? $_POST['original_price'] : NULL;
        $category_id = $_POST['category_id'];
        
        // الحصول على أعلى قيمة ترتيب في هذه الفئة
        $order_result = $conn->query("SELECT MAX(display_order) as max_order FROM items WHERE category_id = $category_id");
        $order_row = $order_result->fetch_assoc();
        $display_order = ($order_row['max_order'] ?? 0) + 1;
        
        // معالجة الصورة المرفوعة للمنتج
        $image = NULL;
        if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
            $upload_dir = 'images/products/';
            
            // التأكد من وجود المجلد، وإنشاؤه إذا لم يكن موجوداً
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // الحصول على امتداد الملف
            $file_ext = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
            
            // إنشاء اسم ملف فريد باستخدام اسم المنتج والوقت
            $image_name = preg_replace('/\s+/', '_', $name) . '_' . time() . '.' . $file_ext;
            $image_path = $upload_dir . $image_name;
            
            // نقل الملف المرفوع إلى المجلد المحدد
            if (move_uploaded_file($_FILES['item_image']['tmp_name'], $image_path)) {
                $image = $image_name;
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO items (name, price, co_price, category_id, display_order, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sddiis", $name, $price, $original_price, $category_id, $display_order, $image);
        $stmt->execute();
        $stmt->close();
        
        // إضافة إعادة توجيه بعد إضافة العنصر
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Update item
    if (isset($_POST['update_item'])) {
        $item_id = $_POST['item_id'];
        $name = $_POST['item_name'];
        $price = $_POST['item_price'];
        $original_price = !empty($_POST['original_price']) ? $_POST['original_price'] : NULL;
        $category_id = $_POST['category_id'];
        
        // معالجة الصورة المرفوعة للمنتج عند التحديث
        if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
            $upload_dir = 'images/products/';
            
            // التأكد من وجود المجلد، وإنشاؤه إذا لم يكن موجوداً
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // الحصول على امتداد الملف
            $file_ext = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
            
            // إنشاء اسم ملف فريد باستخدام اسم المنتج والوقت
            $image_name = preg_replace('/\s+/', '_', $name) . '_' . time() . '.' . $file_ext;
            $image_path = $upload_dir . $image_name;
            
            // نقل الملف المرفوع إلى المجلد المحدد
            if (move_uploaded_file($_FILES['item_image']['tmp_name'], $image_path)) {
                // تحديث المنتج مع الصورة الجديدة
                $stmt = $conn->prepare("UPDATE items SET name = ?, price = ?, co_price = ?, category_id = ?, image = ? WHERE id = ?");
                $stmt->bind_param("sddisi", $name, $price, $original_price, $category_id, $image_name, $item_id);
            }
        } else {
            // تحديث المنتج بدون تغيير الصورة
            $stmt = $conn->prepare("UPDATE items SET name = ?, price = ?, co_price = ?, category_id = ? WHERE id = ?");
            $stmt->bind_param("sddii", $name, $price, $original_price, $category_id, $item_id);
        }
        
        $stmt->execute();
        $stmt->close();
        
        // إضافة إعادة توجيه بعد تحديث العنصر
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Delete item
    if (isset($_POST['delete_item'])) {
        $item_id = $_POST['item_id'];
        
        $stmt = $conn->prepare("DELETE FROM items WHERE id = ?");
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $stmt->close();
        
        // إضافة إعادة توجيه بعد حذف العنصر
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Update item
    if (isset($_POST['update_item'])) {
        $item_id = $_POST['item_id'];
        $name = $_POST['item_name'];
        $price = $_POST['item_price'];
        $category_id = $_POST['category_id'];
        
        $stmt = $conn->prepare("UPDATE items SET name = ?, price = ?, category_id = ? WHERE id = ?");
        $stmt->bind_param("sdii", $name, $price, $category_id, $item_id);
        $stmt->execute();
        $stmt->close();
        
        // إضافة إعادة توجيه بعد تحديث العنصر
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Add new category
    if (isset($_POST['add_category'])) {
        $name = $_POST['category_name'];
        $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : NULL;
        
        // معالجة الصورة المرفوعة (للفئات الرئيسية فقط)
        $icon = NULL;
        if ($parent_id === NULL && isset($_FILES['category_icon']) && $_FILES['category_icon']['error'] == 0) {
            $upload_dir = 'icon/';
            
            // التأكد من وجود المجلد، وإنشاؤه إذا لم يكن موجوداً
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // الحصول على امتداد الملف
            $file_ext = pathinfo($_FILES['category_icon']['name'], PATHINFO_EXTENSION);
            
            // إنشاء اسم ملف فريد باستخدام اسم الفئة
            $icon_name = preg_replace('/\s+/', '_', $name) . '.' . $file_ext;
            $icon_path = $upload_dir . $icon_name;
            
            // نقل الملف المرفوع إلى المجلد المحدد
            if (move_uploaded_file($_FILES['category_icon']['tmp_name'], $icon_path)) {
                $icon = $icon_name;
            }
        }
        
        // Get the max display order for this parent
        $order_sql = "SELECT MAX(display_order) as max_order FROM categories";
        if ($parent_id) {
            $order_sql .= " WHERE parent_id = $parent_id";
        } else {
            $order_sql .= " WHERE parent_id IS NULL";
        }
        
        $order_result = $conn->query($order_sql);
        $order_row = $order_result->fetch_assoc();
        $display_order = ($order_row['max_order'] ?? 0) + 1;
        
        // تصحيح مشكلة إضافة الفئات الفرعية
        if ($parent_id === NULL) {
            // إضافة فئة رئيسية
            $stmt = $conn->prepare("INSERT INTO categories (name, parent_id, display_order, icon) VALUES (?, NULL, ?, ?)");
            $stmt->bind_param("sis", $name, $display_order, $icon);
        } else {
            // إضافة فئة فرعية - تأكد من أن parent_id هو عدد صحيح
            $parent_id = (int)$parent_id; // تحويل إلى عدد صحيح للتأكد
            
            // تحقق من وجود الفئة الرئيسية قبل إضافة الفئة الفرعية
            $check_parent = $conn->prepare("SELECT id FROM categories WHERE id = ?");
            $check_parent->bind_param("i", $parent_id);
            $check_parent->execute();
            $parent_result = $check_parent->get_result();
            
            if ($parent_result->num_rows > 0) {
                $stmt = $conn->prepare("INSERT INTO categories (name, parent_id, display_order) VALUES (?, ?, ?)");
                $stmt->bind_param("sii", $name, $parent_id, $display_order);
                $stmt->execute();
                $stmt->close();
            } else {
                // الفئة الرئيسية غير موجودة
                echo "<script>alert('الفئة الرئيسية غير موجودة!');</script>";
            }
            
            $check_parent->close();
            
            // إعادة توجيه لتجنب إعادة إرسال النموذج
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        
        if (isset($stmt) && !$stmt->execute()) {
            echo "Error: " . $stmt->error;
        }
        if (isset($stmt)) {
            $stmt->close();
        }
        
        // إعادة توجيه لتجنب إعادة إرسال النموذج
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Delete category
    if (isset($_POST['delete_category'])) {
        $category_id = $_POST['category_id'];
        
        // تحقق مما إذا كانت الفئة فرعية أو رئيسية
        $check_parent = $conn->prepare("SELECT parent_id FROM categories WHERE id = ?");
        $check_parent->bind_param("i", $category_id);
        $check_parent->execute();
        $result = $check_parent->get_result();
        $category_data = $result->fetch_assoc();
        $check_parent->close();
        
        // حذف جميع العناصر المرتبطة بهذه الفئة أولاً
        $stmt = $conn->prepare("DELETE FROM items WHERE category_id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $stmt->close();
        
        // إذا كانت فئة رئيسية، حذف الفئات الفرعية وعناصرها
        if ($category_data['parent_id'] === NULL) {
            $subcategories_result = $conn->query("SELECT id FROM categories WHERE parent_id = $category_id");
            while ($subcategory = $subcategories_result->fetch_assoc()) {
                $subcategory_id = $subcategory['id'];
                
                // حذف عناصر الفئة الفرعية
                $stmt = $conn->prepare("DELETE FROM items WHERE category_id = ?");
                $stmt->bind_param("i", $subcategory_id);
                $stmt->execute();
                $stmt->close();
                
                // حذف الفئة الفرعية نفسها
                $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->bind_param("i", $subcategory_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // حذف الفئة نفسها (سواء كانت رئيسية أو فرعية)
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $stmt->close();
        
        // إعادة توجيه لتجنب إعادة إرسال النموذج
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Delete all items in a category
    if (isset($_POST['delete_all_items'])) {
        $category_id = $_POST['category_id'];
        
        $stmt = $conn->prepare("DELETE FROM items WHERE category_id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $stmt->close();
        
        // إعادة توجيه لتجنب إعادة إرسال النموذج
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Move category up in order
    if (isset($_POST['move_category_up'])) {
        $category_id = $_POST['category_id'];
    
        // Get current display order
        $stmt = $conn->prepare("SELECT display_order FROM categories WHERE id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $current_category = $result->fetch_assoc();
        $current_order = $current_category['display_order'];
        $stmt->close();
    
        // Get the previous category
        $stmt = $conn->prepare("SELECT id, display_order FROM categories WHERE parent_id IS NULL AND display_order < ? ORDER BY display_order DESC LIMIT 1");
        $stmt->bind_param("i", $current_order);
        $stmt->execute();
        $result = $stmt->get_result();
    
        if ($result->num_rows > 0) {
            $prev_category = $result->fetch_assoc();
            $prev_id = $prev_category['id'];
            $prev_order = $prev_category['display_order'];
    
            // Swap orders
            $stmt = $conn->prepare("UPDATE categories SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $prev_order, $category_id);
            $stmt->execute();
    
            $stmt = $conn->prepare("UPDATE categories SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $current_order, $prev_id);
            $stmt->execute();
        }
        $stmt->close();
    
        // Redirect to avoid form resubmission
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Move category down in order
    if (isset($_POST['move_category_down'])) {
        $category_id = $_POST['category_id'];
    
        // Get current display order
        $stmt = $conn->prepare("SELECT display_order FROM categories WHERE id = ?");
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $current_category = $result->fetch_assoc();
        $current_order = $current_category['display_order'];
        $stmt->close();
    
        // Get the next category
        $stmt = $conn->prepare("SELECT id, display_order FROM categories WHERE parent_id IS NULL AND display_order > ? ORDER BY display_order ASC LIMIT 1");
        $stmt->bind_param("i", $current_order);
        $stmt->execute();
        $result = $stmt->get_result();
    
        if ($result->num_rows > 0) {
            $next_category = $result->fetch_assoc();
            $next_id = $next_category['id'];
            $next_order = $next_category['display_order'];
    
            // Swap orders
            $stmt = $conn->prepare("UPDATE categories SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $next_order, $category_id);
            $stmt->execute();
    
            $stmt = $conn->prepare("UPDATE categories SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $current_order, $next_id);
            $stmt->execute();
        }
        $stmt->close();
    
        // Redirect to avoid form resubmission
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Move item up in order
    if (isset($_POST['move_up'])) {
        $item_id = $_POST['item_id'];
        $category_id = $_POST['category_id'];
        
        // الحصول على ترتيب العنصر الحالي
        $stmt = $conn->prepare("SELECT display_order FROM items WHERE id = ?");
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $current_item = $result->fetch_assoc();
        $current_order = $current_item['display_order'];
        $stmt->close();
        
        // الحصول على العنصر الذي يسبقه في الترتيب
        $stmt = $conn->prepare("SELECT id, display_order FROM items WHERE category_id = ? AND display_order < ? ORDER BY display_order DESC LIMIT 1");
        $stmt->bind_param("ii", $category_id, $current_order);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $prev_item = $result->fetch_assoc();
            $prev_id = $prev_item['id'];
            $prev_order = $prev_item['display_order'];
            
            // تبديل الترتيب
            $stmt = $conn->prepare("UPDATE items SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $prev_order, $item_id);
            $stmt->execute();
            
            $stmt = $conn->prepare("UPDATE items SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $current_order, $prev_id);
            $stmt->execute();
        }
        $stmt->close();
        
        // إعادة توجيه لتجنب إعادة إرسال النموذج
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
    
    // Move item down in order
    if (isset($_POST['move_down'])) {
        $item_id = $_POST['item_id'];
        $category_id = $_POST['category_id'];
        
        // الحصول على ترتيب العنصر الحالي
        $stmt = $conn->prepare("SELECT display_order FROM items WHERE id = ?");
        $stmt->bind_param("i", $item_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $current_item = $result->fetch_assoc();
        $current_order = $current_item['display_order'];
        $stmt->close();
        
        // الحصول على العنصر الذي يليه في الترتيب
        $stmt = $conn->prepare("SELECT id, display_order FROM items WHERE category_id = ? AND display_order > ? ORDER BY display_order ASC LIMIT 1");
        $stmt->bind_param("ii", $category_id, $current_order);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $next_item = $result->fetch_assoc();
            $next_id = $next_item['id'];
            $next_order = $next_item['display_order'];
            
            // تبديل الترتيب
            $stmt = $conn->prepare("UPDATE items SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $next_order, $item_id);
            $stmt->execute();
            
            $stmt = $conn->prepare("UPDATE items SET display_order = ? WHERE id = ?");
            $stmt->bind_param("ii", $current_order, $next_id);
            $stmt->execute();
        }
        $stmt->close();
        
        // إعادة توجيه لتجنب إعادة إرسال النموذج
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الأصناف</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        * {
            font-family: 'Tajawal', sans-serif;
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        html {
            overflow-y: scroll;
            scroll-behavior: smooth;
        }
        
        body {
            background-color: #f5f7fa;
            padding: 0;
            margin: 0;
            color: #333;
        }

        /* Navbar Styles */
        .navbar {
            background: linear-gradient(135deg, #4568dc, #3a6073);
            padding: 15px 0;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            flex-wrap: wrap;
        }

        .navbar-button {
            background-color: rgba(255, 255, 255, 0.15);
            color: white;
            border: none;
            padding: 10px 20px;
            margin: 5px 8px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            backdrop-filter: blur(5px);
        }

        .navbar-button:hover {
            background-color: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .active-button {
            background-color: #fff;
            color: #4568dc;
        }

        .active-button:hover {
            background-color: #fff;
        }

        /* Header Styles */
        h1 {
            text-align: center;
            margin: 30px 0;
            color: #3a6073;
            font-size: 2.2rem;
            position: relative;
            padding-bottom: 15px;
        }

        h1:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(90deg, #4568dc, #3a6073);
            border-radius: 2px;
        }

        /* Category Form Container */
        .category-form-container {
            background-color: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 25px;
            max-width: 1200px;
            margin: 0 auto 30px;
        }

        .category-form-container h2 {
            color: #3a6073;
            margin-bottom: 20px;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
        }

        .category-form-container h2 i {
            margin-left: 10px;
            color: #4568dc;
        }

        /* Form Styles */
        .category-form, .item-form {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            align-items: center;
            flex-wrap: wrap;
        }

        input[type="text"], 
        input[type="number"] {
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            flex-grow: 1;
            transition: all 0.3s ease;
            min-width: 200px;
        }

        input[type="text"]:focus, 
        input[type="number"]:focus {
            border-color: #4568dc;
            box-shadow: 0 0 0 2px rgba(69, 104, 220, 0.2);
            outline: none;
        }

        /* Button Styles */
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            background-color: #4568dc;
            color: white;
            margin: 5px;
        }

        .btn i {
            margin-left: 8px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .btn-delete {
            background-color: #e74c3c;
        }

        .btn-delete:hover {
            background-color: #c0392b;
        }

        /* File Input Styles */
        .file-input-container {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .file-input-container input[type=file] {
            font-size: 100px;
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-input-button {
            display: inline-block;
            padding: 12px 18px;
            background-color: #4568dc;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-input-button:hover {
            background-color: #3a56b7;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .file-name {
            margin-right: 10px;
            font-size: 14px;
            color: #666;
        }

        /* Category Section Styles */
        .category-section {
            background-color: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 25px;
            margin-bottom: 30px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .category-section:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }

        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        .category-header h2 {
            color: #3a6073;
            font-size: 1.5rem;
            margin: 0;
        }

        /* Subcategory Section Styles */
        .subcategory-section {
            background-color: #f8fafc;
            border-radius: 12px;
            padding: 20px;
            margin: 15px 0;
            border-right: 4px solid #4568dc;
            transition: all 0.3s ease;
        }

        .subcategory-section:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
            transform: translateY(-3px);
        }

        .subcategory-section h3 {
            color: #3a6073;
            margin-bottom: 15px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
        }

        .subcategory-section h3 i {
            margin-left: 10px;
            color: #4568dc;
        }

        /* Table Styles */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .items-table th, 
        .items-table td {
            padding: 12px 15px;
            text-align: right;
        }

        .items-table th {
            background-color: #4568dc;
            color: white;
            font-weight: 500;
        }

        .items-table tr {
            background-color: #fff;
            transition: background-color 0.3s ease;
        }

        .items-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .items-table tr:hover {
            background-color: #f0f4f8;
        }

        /* Category Icon */
        .category-icon {
            width: 30px;
            height: 30px;
            margin-left: 10px;
            object-fit: contain;
        }

        /* Delete Category Button */
        .btn-delete-category {
            background-color: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
        }

        .btn-delete-category i {
            margin-left: 8px;
        }

        .btn-delete-category:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(231, 76, 60, 0.3);
        }

        /* Edit Form Styles */
        .edit-form {
            background-color: #f8fafc;
            padding: 20px;
            border-radius: 12px;
            margin-top: 15px;
            border-right: 4px solid #4568dc;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .edit-form input[type="text"],
        .edit-form input[type="number"] {
            margin-bottom: 15px;
            width: 100%;
            max-width: 300px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 30px;
            color: #95a5a6;
            font-size: 16px;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #bdc3c7;
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .navbar {
                padding: 10px 5px;
            }
            
            .navbar-button {
                padding: 8px 15px;
                font-size: 14px;
                margin: 3px;
            }
            
            .category-form-container,
            .category-section {
                padding: 15px;
                margin-bottom: 20px;
            }
            
            h1 {
                font-size: 1.8rem;
                margin: 20px 0;
            }
            
            .category-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .category-header form {
                margin-top: 10px;
                align-self: flex-end;
            }
            
            .btn {
                padding: 8px 15px;
                font-size: 14px;
            }
            
            .items-table th, 
            .items-table td {
                padding: 8px 10px;
                font-size: 14px;
            }
            
            .edit-form {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
<a href="direct_purchase.php" class="navbar-button"><i class="fas fa-shopping-cart"></i> شراء مباشر</a>
        <a href="admin.php" class="navbar-button "><i class="fas fa-tasks"></i> إدارة الطلبات</a>
        <a href="admin_delivery.php" class="navbar-button  "><i class="fas fa-tasks"></i> إدارة الدلفري</a>
        <a href="manage_items.php" class="navbar-button active-button"><i class="fas fa-utensils"></i> إدارة الأصناف</a>
        <a href="purchase_history.php" class="navbar-button"><i class="fas fa-history"></i> سجل الطلبات</a>
        <a href="log.php" class="navbar-button"><i class="fas fa-clipboard-list"></i> السجل</a>
        <a href="admin_reports.php" class="navbar-button"><i class="fas fa-tachometer-alt"></i> التقارير والإحصائيات</a>
    </div>
    
    <h1>إدارة الأصناف</h1>
    
    <!-- Remove the back button since we now have the navbar -->
    <!-- <a href="admin.php" class="btn back-button">العودة إلى إدارة الطلبات</a> -->
    
    <!-- Add new main category form -->
    <div class="category-form-container">
        <h2>إضافة صنف رئيسي جديد</h2>
        <form method="POST" class="category-form" enctype="multipart/form-data">
            <input type="text" name="category_name" placeholder="اسم الصنف الرئيسي" required>
            
            <div class="file-input-container">
                <button type="button" class="file-input-button">اختر أيقونة</button>
                <span class="file-name" id="file-name-display">لم يتم اختيار ملف</span>
                <input type="file" name="category_icon" id="category-icon-input" accept="image/*" onchange="updateFileName()">
            </div>
            
            <button type="submit" name="add_category" class="btn">إضافة</button>
        </form>
    </div>
    
    <?php
    // Get all main categories
    $main_categories_result = $conn->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY display_order");
    
    while ($main_category = $main_categories_result->fetch_assoc()) {
        echo '<div class="category-section">';
        echo '<div class="category-header">';
        
        // عرض أيقونة الفئة إذا كانت موجودة
        if (!empty($main_category['icon'])) {
            echo '<div style="display: flex; align-items: center;">';
            echo '<img src="icon/' . htmlspecialchars($main_category['icon']) . '" alt="' . htmlspecialchars($main_category['name']) . '" class="category-icon">';
            echo '<h2>' . htmlspecialchars($main_category['name']) . '</h2>';
            echo '</div>';
        } else {
            echo '<h2>' . htmlspecialchars($main_category['name']) . '</h2>';
        }

        // Add move up and down buttons for main categories
        echo '<form method="POST" style="display:inline;">';
        echo '<input type="hidden" name="category_id" value="' . $main_category['id'] . '">';
        echo '<button type="submit" name="move_category_up" class="btn">↑</button>';
        echo '<button type="submit" name="move_category_down" class="btn">↓</button>';
        echo '</form>';

        // زر حذف الفئة الرئيسية (متاح دائماً الآن)
        echo '<form method="POST" style="display:inline;">';
        echo '<input type="hidden" name="category_id" value="' . $main_category['id'] . '">';
        echo '<button type="submit" name="delete_category" class="btn-delete-category" onclick="return confirm(\'هل أنت متأكد من حذف هذا الصنف وجميع العناصر والفئات الفرعية المرتبطة بهذه الفئة أولاً\')">حذف</button>';
        echo '</form>';
        
        echo '</div>';
        
        // Remove the "Add new subcategory form" section that was here
        
        // Get subcategories for this main category
        $subcategories_result = $conn->query("SELECT * FROM categories WHERE parent_id = " . $main_category['id'] . " ORDER BY display_order");
        
        // في قسم عرض الأصناف الفرعية
        if ($subcategories_result->num_rows > 0) {
            while ($subcategory = $subcategories_result->fetch_assoc()) {
                echo '<div class="subcategory-section">';
                echo '<div class="category-header">';
                echo '<h3>' . htmlspecialchars($subcategory['name']) . '</h3>';
                
                // تحسين زر حذف الفئة الفرعية
                echo '<form method="POST" style="display:inline;">';
                echo '<input type="hidden" name="category_id" value="' . $subcategory['id'] . '">';
                echo '<button type="submit" name="delete_category" class="btn-delete-category" style="background-color: #ff4444; padding: 5px 10px; margin-right: 5px;" onclick="return confirm(\'هل أنت متأكد من حذف هذا الصنف الفرعي وجميع العناصر المرتبطة به؟\')">حذف الصنف الفرعي</button>';
                echo '</form>';
                
                echo '</div>';
                
                // Add new item form for this subcategory
                echo '<form method="POST" class="item-form" enctype="multipart/form-data">';
                echo '<input type="hidden" name="category_id" value="' . $subcategory['id'] . '">';
                echo '<input type="text" name="item_name" placeholder="اسم العنصر" required>';
                echo '<input type="number" name="item_price" placeholder="السعر" step="0.01" required>';
                echo '<input type="number" name="original_price" placeholder="السعر الاصلي" step="0.01">';
                
                // إضافة حقل رفع الصورة
                echo '<div class="file-input-container">';
                echo '<button type="button" class="file-input-button">صورة المنتج</button>';
                echo '<span class="file-name" id="item-file-name-' . $subcategory['id'] . '">لم يتم اختيار ملف</span>';
                echo '<input type="file" name="item_image" id="item-image-input-' . $subcategory['id'] . '" accept="image/*" onchange="updateItemFileName(' . $subcategory['id'] . ')">';
                echo '</div>';
                
                echo '<button type="submit" name="add_item" class="btn">إضافة</button>';
                echo '</form>';
                
                // Display items in this subcategory
                $items_result = $conn->query("SELECT * FROM items WHERE category_id = " . $subcategory['id'] . " ORDER BY display_order");
                
                if ($items_result->num_rows > 0) {
                    echo '<table class="items-table">';
                    echo '<tr><th>الاسم</th><th>السعر</th><th>السعر الاصلي</th><th>الإجراءات</th></tr>';
                    
                    while ($item = $items_result->fetch_assoc()) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($item['name']) . '</td>';
                        echo '<td>' . number_format($item['price'], 2) . ' ₪</td>';
                        echo '<td>' . (!empty($item['co_price']) ? number_format($item['co_price'], 2) . ' ₪' : '-') . '</td>';
                        echo '<td>';
                        
                        // Move up and down buttons
                        echo '<form method="POST" style="display:inline;">';
                        echo '<input type="hidden" name="item_id" value="' . $item['id'] . '">';
                        echo '<input type="hidden" name="category_id" value="' . $subcategory['id'] . '">';
                        echo '<button type="submit" name="move_up" class="btn">↑</button>';
                        echo '<button type="submit" name="move_down" class="btn">↓</button>';
                        echo '</form>';
                        
                        // Edit form (hidden by default, shown via JavaScript)
                        echo '<div class="edit-form" id="edit-' . $item['id'] . '" style="display:none;">';
                        echo '<form method="POST" enctype="multipart/form-data">';
                        echo '<input type="hidden" name="item_id" value="' . $item['id'] . '">';
                        echo '<input type="hidden" name="category_id" value="' . $main_category['id'] . '">';
                        echo '<input type="text" name="item_name" value="' . htmlspecialchars($item['name']) . '" required style="margin-bottom: 10px; display: block; width: 20%;">';
                        echo '<input type="number" name="item_price" value="' . $item['price'] . '" step="0.01" required style="margin-bottom: 15px; display: block; width: 20%;">';
                        echo '<input type="number" name="original_price" value="' . (!empty($item['co_price']) ? $item['co_price'] : '') . '" placeholder="السعر الاصلي" step="0.01" style="margin-bottom: 15px; display: block; width: 20%;">';
                        echo '<div class="file-input-container" style="margin-bottom: 15px; display: block;">';
                        echo '<button type="button" class="file-input-button">تغيير الصورة</button>';
                        echo '<span class="file-name" id="edit-file-name-' . $item['id'] . '" style="margin-right: 10px;">';
                        echo !empty($item['image']) ? $item['image'] : 'لم يتم اختيار ملف';
                        echo '</span>';
                        echo '<input type="file" name="item_image" id="edit-image-input-' . $item['id'] . '" accept="image/*" onchange="updateEditFileName(' . $item['id'] . ')">';
                        echo '</div>';
                        
                        // عرض الصورة الحالية إذا وجدت
                        if (!empty($item['image'])) {
                            echo '<div style="margin: 10px 0;">';
                            echo '<img src="images/products/' . $item['image'] . '" alt="صورة المنتج" style="max-width: 100px; max-height: 100px;">';
                            echo '</div>';
                        }
                        
                        echo '<button type="submit" name="update_item" class="btn">حفظ</button>';
                        echo '<button type="button" onclick="hideEditForm(' . $item['id'] . ')" class="btn">إلغاء</button>';
                        echo '</form>';
                        echo '</div>';
                        
                        // Action buttons
                        echo '<button onclick="showEditForm(' . $item['id'] . ')" class="btn">تعديل</button>';
                        echo '<form method="POST" style="display:inline;">';
                        echo '<input type="hidden" name="item_id" value="' . $item['id'] . '">';
                        echo '<button type="submit" name="delete_item" class="btn btn-delete" onclick="return confirm(\'هل أنت متأكد من حذف هذا العنصر؟\')">حذف</button>';
                        echo '</form>';
                        
                        echo '</td>';
                        echo '</tr>';
                    }
                    
                    echo '</table>';
                } else {
                    echo '<p>لا توجد عناصر في هذا الصنف الفرعي.</p>';
                }
                
                echo '</div>'; // End subcategory-section
                }
                } else {
                    // If no subcategories, allow adding items directly to the main category
                    echo '<div class="subcategory-section">';
                    echo '<h3>عناصر ' . htmlspecialchars($main_category['name']) . '</h3>';
                    
                    // Add new item form for the main category
                    echo '<form method="POST" class="item-form" enctype="multipart/form-data">';
                    echo '<input type="hidden" name="category_id" value="' . $main_category['id'] . '">';
                    echo '<input type="text" name="item_name" placeholder="اسم العنصر" required>';
                    echo '<input type="number" name="item_price" placeholder="السعر" step="0.01" required>';
                    echo '<input type="number" name="original_price" placeholder="السعر الاصلي" step="0.01">';
                    
                    // إضافة حقل رفع الصورة
                    echo '<div class="file-input-container">';
                    echo '<button type="button" class="file-input-button">صورة المنتج</button>';
                    echo '<span class="file-name" id="item-file-name-main-' . $main_category['id'] . '">لم يتم اختيار ملف</span>';
                    echo '<input type="file" name="item_image" id="item-image-input-main-' . $main_category['id'] . '" accept="image/*" onchange="updateItemFileNameMain(' . $main_category['id'] . ')">';
                    echo '</div>';
                    
                    echo '<button type="submit" name="add_item" class="btn">إضافة</button>';
                    echo '</form>';
                    
                    // Display items in this main category
                    $items_result = $conn->query("SELECT * FROM items WHERE category_id = " . $main_category['id'] . " ORDER BY display_order");
                    
                    if ($items_result->num_rows > 0) {
                        echo '<table class="items-table">';
                        echo '<tr><th>الاسم</th><th>السعر</th><th>السعر الاصلي</th><th>الإجراءات</th></tr>';
                        
                        while ($item = $items_result->fetch_assoc()) {
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($item['name']) . '</td>';
                            echo '<td>' . number_format($item['price'], 2) . ' ₪</td>';
                            echo '<td>' . (!empty($item['co_price']) ? number_format($item['co_price'], 2) . ' ₪' : '-') . '</td>';
                            echo '<td>';
                            
                            // إضافة أزرار التحريك لأعلى وأسفل
                            echo '<form method="POST" style="display:inline;">';
                            echo '<input type="hidden" name="item_id" value="' . $item['id'] . '">';
                            echo '<input type="hidden" name="category_id" value="' . $main_category['id'] . '">';
                            echo '<button type="submit" name="move_up" class="btn">↑</button>';
                            echo '<button type="submit" name="move_down" class="btn">↓</button>';
                            echo '</form>';
                            
                            // Edit form (hidden by default, shown via JavaScript)
                            echo '<div class="edit-form" id="edit-' . $item['id'] . '" style="display:none;">';
                            echo '<form method="POST" enctype="multipart/form-data">';
                            echo '<input type="hidden" name="item_id" value="' . $item['id'] . '">';
                            echo '<input type="hidden" name="category_id" value="' . $main_category['id'] . '">';
                            echo '<input type="text" name="item_name" value="' . htmlspecialchars($item['name']) . '" required style="margin-bottom: 10px; display: block; width: 20%;">';
                            echo '<input type="number" name="item_price" value="' . $item['price'] . '" step="0.01" required style="margin-bottom: 15px; display: block; width: 20%;">';
                            echo '<input type="number" name="original_price" value="' . (!empty($item['co_price']) ? $item['co_price'] : '') . '" placeholder="السعر الاصلي" step="0.01" style="margin-bottom: 15px; display: block; width: 20%;">';
                            echo '<div class="file-input-container" style="margin-bottom: 15px; display: block;">';
                            echo '<button type="button" class="file-input-button">تغيير الصورة</button>';
                            echo '<span class="file-name" id="edit-file-name-' . $item['id'] . '" style="margin-right: 10px;">';
                            echo !empty($item['image']) ? $item['image'] : 'لم يتم اختيار ملف';
                            echo '</span>';
                            echo '<input type="file" name="item_image" id="edit-image-input-' . $item['id'] . '" accept="image/*" onchange="updateEditFileName(' . $item['id'] . ')">';
                            echo '</div>';
                            
                            // عرض الصورة الحالية إذا وجدت
                            if (!empty($item['image'])) {
                                echo '<div style="margin: 10px 0;">';
                                echo '<img src="images/products/' . $item['image'] . '" alt="صورة المنتج" style="max-width: 100px; max-height: 100px;">';
                                echo '</div>';
                            }
                            
                            echo '<div style="margin-top: 20px;">';
                            echo '<button type="submit" name="update_item" class="btn" style="margin-left: 15px;">حفظ</button>';
                            echo '<button type="button" onclick="hideEditForm(' . $item['id'] . ')" class="btn">إلغاء</button>';
                            echo '</div>';
                            
                            echo '</form>';
                            echo '</div>';
                            
                            // Action buttons
                            echo '<button onclick="showEditForm(' . $item['id'] . ')" class="btn">تعديل</button>';
                            echo '<form method="POST" style="display:inline;">';
                            echo '<input type="hidden" name="item_id" value="' . $item['id'] . '">';
                            echo '<button type="submit" name="delete_item" class="btn btn-delete" onclick="return confirm(\'هل أنت متأكد من حذف هذا العنصر؟\')">حذف</button>';
                            echo '</form>';
                            
                            echo '</td>';
                            echo '</tr>';
                        }
                        
                        echo '</table>';
                    } else {
                        echo '<p>لا توجد عناصر في هذا الصنف.</p>';
                    }
                    
                    echo '</div>'; // End subcategory-section for main category items
                }
                
                echo '</div>'; // End category-section
            }
            
            $conn->close();
            ?>
            
            <script>
                function showEditForm(itemId) {
                    document.getElementById('edit-' + itemId).style.display = 'block';
                    
                    // Hide the edit and delete buttons when edit form is shown
                    const editButton = document.querySelector(`button[onclick="showEditForm(${itemId})"]`);
                    const deleteForm = editButton.nextElementSibling;
                    
                    if (editButton) editButton.style.display = 'none';
                    if (deleteForm) deleteForm.style.display = 'none';
                    
                    // Also hide the move up/down buttons form
                    const moveButtonsForm = editButton.parentElement.querySelector('form');
                    if (moveButtonsForm) moveButtonsForm.style.display = 'none';
                }
                
                function hideEditForm(itemId) {
                    document.getElementById('edit-' + itemId).style.display = 'none';
                    
                    // Show the edit and delete buttons again when edit form is hidden
                    const editButton = document.querySelector(`button[onclick="showEditForm(${itemId})"]`);
                    const deleteForm = editButton.nextElementSibling;
                    
                    if (editButton) editButton.style.display = 'inline-block';
                    if (deleteForm) deleteForm.style.display = 'inline';
                    
                    // Also show the move up/down buttons form again
                    const moveButtonsForm = editButton.parentElement.querySelector('form');
                    if (moveButtonsForm) moveButtonsForm.style.display = 'inline';
                }
                
                function updateFileName() {
                    const input = document.getElementById('category-icon-input');
                    const fileNameDisplay = document.getElementById('file-name-display');
                    
                    if (input.files.length > 0) {
                        fileNameDisplay.textContent = input.files[0].name;
                    } else {
                        fileNameDisplay.textContent = 'لم يتم اختيار ملف';
                    }
                }
                
                function updateItemFileName(categoryId) {
                    const input = document.getElementById('item-image-input-' + categoryId);
                    const fileNameDisplay = document.getElementById('item-file-name-' + categoryId);
                    
                    if (input.files.length > 0) {
                        fileNameDisplay.textContent = input.files[0].name;
                    } else {
                        fileNameDisplay.textContent = 'لم يتم اختيار ملف';
                    }
                }
                
                function updateItemFileNameMain(categoryId) {
                    const input = document.getElementById('item-image-input-main-' + categoryId);
                    const fileNameDisplay = document.getElementById('item-file-name-main-' + categoryId);
                    
                    if (input.files.length > 0) {
                        fileNameDisplay.textContent = input.files[0].name;
                    } else {
                        fileNameDisplay.textContent = 'لم يتم اختيار ملف';
                    }
                }
                
                function updateEditFileName(itemId) {
                    const input = document.getElementById('edit-image-input-' + itemId);
                    const fileNameDisplay = document.getElementById('edit-file-name-' + itemId);
                    
                    if (input.files.length > 0) {
                        fileNameDisplay.textContent = input.files[0].name;
                    } else {
                        fileNameDisplay.textContent = 'لم يتم اختيار ملف';
                    }
                }
                
                // منع إعادة إرسال النموذج عند تحديث الصفحة
                if (window.history.replaceState) {
                    window.history.replaceState(null, null, window.location.href);
                }
            </script>
</body>
</html>
