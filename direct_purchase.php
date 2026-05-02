<?php
include 'database.php';

// Process form submission for direct purchase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['items'])) {
    try {
        $conn->begin_transaction();
        
        $customer_name = isset($_POST['customer_name']) ? htmlspecialchars($_POST['customer_name']) : 'زبون';
        $notes = isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : '';
        $items = json_decode($_POST['items'], true);
        
        // Calculate total order price
        $total_order_price = 0;
        $total_items_count = 0;
        
        foreach ($items as $item) {
            $item_total = (float)($item['item_total'] ?? ($item['price'] * $item['quantity']));
            $total_order_price += $item_total;
            $total_items_count += $item['quantity'];
        }
        
        // Insert the main order record
        $sql_direct = "INSERT INTO direct (customer_name, total_price, notes, total_items) 
                      VALUES (?, ?, ?, ?)";
        $stmt_direct = $conn->prepare($sql_direct);
        $stmt_direct->bind_param("sdsi", $customer_name, $total_order_price, $notes, $total_items_count);

        if (!$stmt_direct->execute()) {
            throw new Exception("خطأ في إضافة الطلب إلى جدول direct");
        }
        
        $order_id = $conn->insert_id;
        $stmt_direct->close();
        
        // Insert each item individually
        $sql_item = "INSERT INTO direct_items (order_id, item_name, quantity, price, total) 
                    VALUES (?, ?, ?, ?, ?)";
        $stmt_item = $conn->prepare($sql_item);
        
        foreach ($items as $item) {
            $item_name = $item['item_name'];
            $quantity = $item['quantity'];
            $price = $item['price'];
            $item_total = (float)($item['item_total'] ?? ($price * $quantity));
            
            $stmt_item->bind_param("isids", $order_id, $item_name, $quantity, $price, $item_total);
            
            if (!$stmt_item->execute()) {
                throw new Exception("خطأ في إضافة عنصر إلى جدول direct_items");
            }
        }
        
        $stmt_item->close();

        $conn->commit();
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true, 
            'message' => 'تم إتمام عملية البيع بنجاح!'
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Order Error: " . $e->getMessage());
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'حدث خطأ أثناء معالجة الطلب، يرجى المحاولة لاحقاً']);
    }

    $conn->close();
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>البيع المباشر</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            direction: rtl;
        }
        
        /* Navbar Styles */
        .navbar {
            background: linear-gradient(135deg, #4568dc, #3a6073);
            padding: 15px 0;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 20px;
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
        
        /* Page Title */
        .servis__title {
            text-align: center;
            margin: 20px 0;
            color: #3a6073;
            font-size: 2.2rem;
            position: relative;
            padding-bottom: 15px;
        }
        
        .servis__title:after {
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
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Cashier Layout */
        .cashier-container {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        /* Products Section */
        .products-section {
            flex: 1;
            min-width: 300px;
            background-color: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 20px;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 180px);
            overflow: hidden;
        }
        
        /* Categories */
        .categories {
            display: flex;
            overflow-x: auto;
            padding-bottom: 15px;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            gap: 10px;
            scrollbar-width: thin;
            scrollbar-color: #4568dc #f5f7fa;
        }
        
        .categories::-webkit-scrollbar {
            height: 6px;
        }
        
        .categories::-webkit-scrollbar-track {
            background: #f5f7fa;
            border-radius: 10px;
        }
        
        .categories::-webkit-scrollbar-thumb {
            background-color: #4568dc;
            border-radius: 10px;
        }
        
        .category-button {
            background-color: #f5f7fa;
            color: #3a6073;
            border: none;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            flex-shrink: 0;
        }
        
        .category-button:hover {
            background-color: #e9ecf2;
            transform: translateY(-2px);
        }
        
        .category-button.active {
            background-color: #4568dc;
            color: white;
            box-shadow: 0 4px 8px rgba(69, 104, 220, 0.3);
        }
        
        /* Menu */
        .menu {
            display: none;
            flex: 1;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #4568dc #f5f7fa;
        }
        
        .menu.active {
            display: block;
        }
        
        .menu::-webkit-scrollbar {
            width: 6px;
        }
        
        .menu::-webkit-scrollbar-track {
            background: #f5f7fa;
            border-radius: 10px;
        }
        
        .menu::-webkit-scrollbar-thumb {
            background-color: #4568dc;
            border-radius: 10px;
        }
        
        /* Product Grid */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            padding: 10px 5px;
        }
        
        /* Product Card */
        .product-card {
            background: linear-gradient(145deg, #ffffff, #f5f7fa);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 100px;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
            background: linear-gradient(145deg, #f8faff, #edf1f7);
        }
        
        .product-card h3 {
            font-size: 16px;
            margin-bottom: 10px;
            color: #3a6073;
        }
        
        .product-card p {
            font-size: 18px;
            font-weight: 700;
            color: #4568dc;
            margin: 0;
        }
        
        /* Cart Section */
        .cart-section {
            width: 350px;
            background-color: #fff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 20px;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 180px);
        }
        
        .cart-section h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #3a6073;
            font-size: 1.5rem;
            padding-bottom: 10px;
            border-bottom: 2px solid #f5f7fa;
        }
        
        /* Input Styles */
        .input-container {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            resize: none;
        }
        
        .input-container:focus {
            border-color: #4568dc;
            box-shadow: 0 0 0 2px rgba(69, 104, 220, 0.2);
            outline: none;
        }
        
        textarea.input-container {
            height: 80px;
        }
        
        /* Cart Items */
        .cart-items {
            flex: 1;
            overflow-y: auto;
            margin-bottom: 15px;
            scrollbar-width: thin;
            scrollbar-color: #4568dc #f5f7fa;
        }
        
        .cart-items::-webkit-scrollbar {
            width: 6px;
        }
        
        .cart-items::-webkit-scrollbar-track {
            background: #f5f7fa;
            border-radius: 10px;
        }
        
        .cart-items::-webkit-scrollbar-thumb {
            background-color: #4568dc;
            border-radius: 10px;
        }
        
        .cart-item {
            background-color: #f8faff;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            background-color: #f0f4ff;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
        }
        
        .cart-item h4 {
            margin: 0 0 5px 0;
            color: #3a6073;
        }
        
        .cart-item button {
            border: none;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .cart-item button:hover {
            transform: scale(1.1);
        }
        
        /* Total Section */
        .total-section {
            background-color: #f8faff;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }
        
        .total-section h3 {
            margin: 0;
            color: #3a6073;
            font-size: 18px;
            display: flex;
            justify-content: space-between;
        }
        
        .total-section span {
            color: #4568dc;
            font-weight: 700;
        }
        
        /* Checkout Button */
        .checkout-button {
            background: linear-gradient(135deg, #4568dc, #3a6073);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 8px rgba(69, 104, 220, 0.3);
        }
        
        .checkout-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(69, 104, 220, 0.4);
        }
        
        .checkout-button:active {
            transform: translateY(1px);
        }
        
        /* Success Message */
        .success-message {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background-color: #4caf50;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            z-index: 1001;
            display: none;
            font-weight: 500;
            font-size: 16px;
            text-align: center;
        }
        
        /* Responsive Design */
        @media (max-width: 1200px) {
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            }
        }
        
        @media (max-width: 992px) {
            .cashier-container {
                flex-direction: column;
            }
            
            .products-section, .cart-section {
                width: 100%;
                height: auto;
                max-height: 500px;
            }
            
            .cart-section {
                margin-bottom: 30px;
            }
        }
        
        @media (max-width: 576px) {
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
                gap: 10px;
            }
            
            .product-card {
                padding: 10px;
                min-height: 80px;
            }
            
            .product-card h3 {
                font-size: 14px;
                margin-bottom: 5px;
            }
            
            .product-card p {
                font-size: 16px;
            }
            
            .navbar-button {
                padding: 8px 15px;
                font-size: 14px;
                margin: 3px;
            }
            
            .servis__title {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
<a href="direct_purchase.php" class="navbar-button active-button"><i class="fas fa-shopping-cart"></i> شراء مباشر</a>
        <a href="admin.php" class="navbar-button"><i class="fas fa-tasks"></i> إدارة الطلبات</a>
        <a href="admin_delivery.php" class="navbar-button "><i class="fas fa-tasks"></i> إدارة الدلفري</a>
        <a href="manage_items.php" class="navbar-button"><i class="fas fa-utensils"></i> إدارة الأصناف</a>
        <a href="purchase_history.php" class="navbar-button"><i class="fas fa-history"></i> سجل الطلبات</a>
        <a href="log.php" class="navbar-button"><i class="fas fa-clipboard-list"></i> السجل</a>
        <a href="admin_reports.php" class="navbar-button"><i class="fas fa-tachometer-alt"></i> التقارير والإحصائيات</a>
</div>
    <h1 class="servis__title">البيع المباشر</h1>
    <div class="container">
        
       

        <div class="cashier-container">
            <div class="products-section">
                <div class="categories">
                    <?php
                    $categories_query = "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY display_order";
                    $categories_result = $conn->query($categories_query);
                    
                    $first_category = true;
                    while ($category = $categories_result->fetch_assoc()) {
                        $category_name = $category['name'];
                        $category_slug = strtolower(preg_replace('/\s+/', '_', $category_name));
                        
                        echo '<button class="category-button ' . ($first_category ? 'active' : '') . '" onclick="showCategory(\'' . $category_slug . '\')">'
                            . '<span>' . $category_name . '</span>'
                            . '</button>';
                        
                        $first_category = false;
                    }
                    ?>
                </div>

                <?php
                $categories_result->data_seek(0);
                $first_category = true;
                while ($category = $categories_result->fetch_assoc()) {
                    $category_id = $category['id'];
                    $category_name = $category['name'];
                    $category_slug = strtolower(preg_replace('/\s+/', '_', $category_name));
                    
                    echo '<div id="' . $category_slug . '-menu" class="menu' . ($first_category ? ' active' : '') . '">'
                        . '<div class="product-grid">';
                    
                    $items_query = "SELECT * FROM items WHERE category_id = $category_id AND active = 1 ORDER BY display_order";
                    $items_result = $conn->query($items_query);
                    
                    while ($item = $items_result->fetch_assoc()) {
                        echo '<div class="product-card" onclick="addToCart(\'' . $item['name'] . '\', ' . $item['price'] . ')">'
                            . '<h3>' . $item['name'] . '</h3>'
                            . '<p>' . $item['price'] . ' ₪</p>'
                            . '</div>';
                    }
                    
                    echo '</div></div>';
                    $first_category = false;
                }
                $conn->close();
                ?>
            </div>

            <div class="cart-section">
                <h2>سلة المشتريات</h2>
                <input type="text" id="customer_name" placeholder="اسم الزبون" class="input-container">
                <textarea id="notes" placeholder="ملاحظات" class="input-container"></textarea>
                <div class="cart-items" id="cartItems"></div>
                <div class="total-section">
                    <h3>المجموع: <span id="cartTotal">0</span> ₪</h3>
                </div>
                <button class="checkout-button" onclick="checkout()">إتمام عملية البيع</button>
            </div>
        </div>
    </div>

    <div class="success-message" id="successMessage"></div>

    <script>
        let cart = [];
        let total = 0;

        function showCategory(categoryId) {
            document.querySelectorAll('.menu').forEach(menu => menu.classList.remove('active'));
            document.querySelectorAll('.category-button').forEach(button => button.classList.remove('active'));
            
            document.getElementById(categoryId + '-menu').classList.add('active');
            document.querySelector(`[onclick="showCategory('${categoryId}')"]`).classList.add('active');
        }

        function addToCart(itemName, price) {
            const existingItem = cart.find(item => item.item_name === itemName);
            
            if (existingItem) {
                existingItem.quantity++;
                existingItem.item_total = existingItem.quantity * existingItem.price;
            } else {
                cart.push({
                    item_name: itemName,
                    price: price,
                    quantity: 1,
                    item_total: price
                });
            }
            
            updateCartDisplay();
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
        }

        function updateQuantity(index, change) {
            const item = cart[index];
            item.quantity = Math.max(1, item.quantity + change);
            item.item_total = item.quantity * item.price;
            updateCartDisplay();
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');
            cartItems.innerHTML = '';
            total = 0;

            cart.forEach((item, index) => {
                total += item.item_total;
                
                const itemElement = document.createElement('div');
                itemElement.className = 'cart-item';
                itemElement.style.padding = '10px 5px';
                itemElement.style.marginBottom = '5px';
                itemElement.style.borderBottom = '1px solid #8fa5ff';
                itemElement.innerHTML = `
                    <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                        <h4 style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 60%; margin: 0;">${item.item_name}</h4>
                        <div style="display: flex; align-items: center; flex-shrink: 0;">
                            <button onclick="updateQuantity(${index}, -1)" style="background: rgba(255,255,255,0.1); border-radius: 5px; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: bold;">-</button>
                            <span style="padding: 0 10px; font-size: 16px;">${item.quantity}</span>
                            <button onclick="updateQuantity(${index}, 1)" style="background: rgba(255,255,255,0.1); border-radius: 5px; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: bold;">+</button>
                            <button onclick="removeFromCart(${index})" style="margin-right: 5px; border-radius: 5px; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; background-color: #ff6b6b; font-size: 18px; font-weight: bold;">×</button>
                        </div>
                    </div>
                    <div style="width: 100%; text-align: left; margin-top: 5px;">
                        <p style="margin: 0;">${item.item_total} ₪</p>
                    </div>
                `;
                cartItems.appendChild(itemElement);
            });

            document.getElementById('cartTotal').textContent = total;
        }

        function showSuccessMessage(message) {
            const successMessage = document.getElementById('successMessage');
            successMessage.textContent = message;
            successMessage.style.display = 'block';
            
            setTimeout(() => {
                successMessage.style.display = 'none';
            }, 3000);
        }

        function checkout() {
            const customerName = document.getElementById('customer_name').value.trim();
            const notes = document.getElementById('notes').value.trim();

            if (cart.length === 0) {
                alert('السلة فارغة');
                return;
            }

            const orderData = {
                customer_name: customerName,
                notes: notes,
                items: JSON.stringify(cart)
            };

            fetch('direct_purchase.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccessMessage(data.message);
                    
                    // طباعة الإيصال
                    printReceipt(customerName, cart, total);
                    
                    cart = [];
                    updateCartDisplay();
                    document.getElementById('customer_name').value = '';
                    document.getElementById('notes').value = '';
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ أثناء معالجة الطلب');
            });
        }
        
        // دالة طباعة الإيصال
        function printReceipt(customerName, items, totalPrice) {
            // إنشاء محتوى الطباعة
            let printContent = `
                <div style="font-family: 'Tajawal', sans-serif; text-align: center; direction: rtl; width: 95mm; max-width: 95mm;">
                    <h2 style="font-size: 16px; margin: 5px 0;">إيصال مبيعات</h2>`;
                    
            // إضافة اسم الزبون إذا كان موجوداً
            if (customerName) {
                printContent += `<p style="font-size: 14px; margin: 5px 0;"><strong>اسم الزبون:</strong> ${customerName}</p>`;
            }
            
            printContent += `
                    <p style="font-size: 12px; margin: 5px 0;"><strong>التاريخ:</strong> ${new Date().toLocaleDateString('ar-SA')}</p>
                    <p style="font-size: 12px; margin: 5px 0;"><strong>الوقت:</strong> ${new Date().toLocaleTimeString('ar-SA')}</p>
                    <hr style="margin: 5px 0;">
                    <h3 style="font-size: 14px; margin: 5px 0;">المنتجات:</h3>
                    <table style="width: 100%; border-collapse: collapse; margin: 5px 0; font-size: 12px;">
                        <tr style="border-bottom: 1px solid #ddd;">
                            <th style="text-align: right; padding: 3px;">المنتج</th>
                            <th style="text-align: center; padding: 3px;">الكمية</th>
                            <th style="text-align: left; padding: 3px;">السعر</th>
                        </tr>`;
            
            // إضافة كل عنصر إلى الجدول
            items.forEach(item => {
                printContent += `
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="text-align: right; padding: 3px; font-size: 12px;">${item.item_name}</td>
                        <td style="text-align: center; padding: 3px; font-size: 12px;">${item.quantity}</td>
                        <td style="text-align: left; padding: 3px; font-size: 12px;">${item.item_total} ₪</td>
                    </tr>`;
            });
            
            // إضافة المجموع الكلي
            printContent += `
                </table>
                <hr style="margin: 5px 0;">
                <p style="font-size: 14px; font-weight: bold; text-align: left; margin: 5px 0;">
                    المجموع الكلي: ${Number(totalPrice).toFixed(2)} ₪
                </p>
                <p style="margin: 10px 0; font-size: 12px;">شكراً لزيارتكم!</p>
            </div>`;
            
            try {
                // إنشاء عنصر iframe مخفي للطباعة
                const iframe = document.createElement('iframe');
                iframe.style.display = 'none';
                document.body.appendChild(iframe);
                
                // كتابة محتوى الطباعة في الـ iframe
                iframe.contentDocument.write(`
                    <html>
                    <head>
                        <title>طباعة الإيصال</title>
                        <meta charset="UTF-8">
                        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
                        <style>
                            @page {
                                size: 95mm 95mm;
                                margin: 0;
                            }
                            body {
                                margin: 0;
                                padding: 5px;
                                width: 95mm;
                                font-family: 'Tajawal', sans-serif;
                            }
                            * {
                                box-sizing: border-box;
                            }
                        </style>
                    </head>
                    <body>${printContent}</body>
                    </html>
                `);
                
                iframe.contentDocument.close();
                
                // تأخير الطباعة قليلاً للتأكد من تحميل الخطوط
                setTimeout(() => {
                    iframe.contentWindow.print();
                    
                    // إزالة الـ iframe بعد الطباعة
                    setTimeout(() => {
                        document.body.removeChild(iframe);
                    }, 1000);
                }, 1000);
            } catch (error) {
                console.error("Error printing:", error);
                alert("حدث خطأ أثناء محاولة الطباعة: " + error.message);
            }
        }
    </script>
</body>
</html>