<?php
include 'database.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // تنظيف المدخلات والتحقق منها
    $customer_name = trim(htmlspecialchars($_POST['customer_name'] ?? ''));
    $phone_number = trim(htmlspecialchars($_POST['phone_number'] ?? ''));
    $address = trim(htmlspecialchars($_POST['address'] ?? ''));
    $notes = trim(htmlspecialchars($_POST['notes'] ?? ''));

    $items = [];
    if (isset($_POST['items'])) {
        $decoded = json_decode($_POST['items'], true);
        $items = (json_last_error() === JSON_ERROR_NONE) ? $decoded : [];
    }

    // التحقق من صحة المدخلات
    if (empty($customer_name)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'خطأ: يجب إدخال اسم الزبون']);
        exit;
    }

    if (empty($phone_number)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'خطأ: يجب إدخال رقم الهاتف']);
        exit;
    }

    if (empty($address)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'خطأ: يجب إدخال العنوان']);
        exit;
    }

    // بدء المعاملة
    $conn->begin_transaction();

    try {
        // إدخال الطلب الرئيسي
        $sql_order = "INSERT INTO delivery_orders (customer_name, phone_number, address, notes, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')";
        $stmt = $conn->prepare($sql_order);
        $total_price = 0;
        $stmt->bind_param("ssssd", $customer_name, $phone_number, $address, $notes, $total_price);

        if ($stmt->execute()) {
            $order_id = $conn->insert_id;
            $stmt->close();

            // إدخال العناصر
            $total_order_price = 0;
            foreach ($items as $item) {
                $item_name = htmlspecialchars($item['item_name'] ?? '');
                $quantity = (int)($item['quantity'] ?? 0);
                $price = (float)($item['price'] ?? 0);
                $item_total = (float)($item['item_total'] ?? ($price * $quantity));
                
                $total_order_price += $item_total;

                if (!empty($item_name) && $quantity > 0) {
                    $sql_item = "INSERT INTO delivery_order_items (order_id, item_name, quantity, price) VALUES (?, ?, ?, ?)";
                    $stmt_item = $conn->prepare($sql_item);
                    $stmt_item->bind_param("isid", $order_id, $item_name, $quantity, $price);

                    if (!$stmt_item->execute()) {
                        throw new Exception("خطأ في إضافة العنصر");
                    }
                    $stmt_item->close();
                }
            }
            
            // تحديث إجمالي سعر الطلب في جدول الطلبات
            $sql_update_total = "UPDATE delivery_orders SET total_price = ? WHERE id = ?";
            $stmt_total = $conn->prepare($sql_update_total);
            $stmt_total->bind_param("di", $total_order_price, $order_id);
            $stmt_total->execute();
            $stmt_total->close();

            // إضافة سجل حالة الطلب
            $sql_status = "INSERT INTO delivery_status_history (order_id, status) VALUES (?, 'pending')";
            $stmt_status = $conn->prepare($sql_status);
            $stmt_status->bind_param("i", $order_id);
            $stmt_status->execute();
            $stmt_status->close();

            $conn->commit();
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'message' => 'تم إرسال الطلب بنجاح!', 
                'order_id' => $order_id
            ]);
        } else {
            throw new Exception("خطأ في إضافة الطلب");
        }
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Delivery Order Error: " . $e->getMessage());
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
    <title>طلب توصيل</title>
    <link rel="stylesheet" href="./css/1.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        /* إضافة أنماط للنموذج المخفي والزر */
        .delivery-form-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .delivery-form {
            background-color: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 450px;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
        }
        
        .delivery-form h2 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        .delivery-form .close {
            position: absolute;
            top: 15px;
            left: 15px;
            font-size: 24px;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
        }
        
        .delivery-form .close:hover {
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(41, 128, 185, 0.2);
            outline: none;
        }
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }
        
        .save-info-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 20px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: background-color 0.3s, transform 0.2s;
            margin-top: 10px;
        }
        
        .save-info-btn:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .save-info-btn:active {
            transform: translateY(0);
        }
        
        @media (max-width: 480px) {
            .delivery-form {
                padding: 20px;
            }
            
            .form-control {
                padding: 10px 12px;
            }
            
            .save-info-btn {
                padding: 10px 15px;
            }
        }

        #userInfoButton{
            position: static;
    width: auto;
    height: auto;
    margin-left: 10px;
    background-color: var(--card-color);
    border-radius: var(--border-radius);
    display: flex
;
    justify-content: center;
    align-items: center;
    color: var(--primary-color);
    font-weight: bold;
    padding: 10px 20px;
    box-shadow: var(--shadow);
    cursor: pointer;
    transition: all 0.3s ease;
        }
        #serInfoButton:hover{
        transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(41, 128, 185, 0.25);
}
    </style>
</head>

<body>
    <div class="notification" id="formNotification">يرجى إكمال بيانات التوصيل أولاً!</div>
    <div class="container">
        <img src="./icon/click logo.svg" alt="Logo" class="logo">
        <h1 class="servis__title">طلب توصيل</h1>

        <!-- نافذة معلومات التوصيل -->
        <div class="delivery-form-modal" id="deliveryFormModal">
            <div class="delivery-form">
                <span class="close" onclick="closeDeliveryForm()">×</span>
                <h2>معلومات التوصيل</h2>
                <div class="form-group">
                    <label for="customer_name">الاسم</label>
                    <input type="text" id="customer_name" class="form-control" placeholder="أدخل اسمك الكامل">
                </div>
                <div class="form-group">
                    <label for="phone_number">رقم الهاتف</label>
                    <input type="tel" id="phone_number" class="form-control" placeholder="أدخل رقم هاتفك">
                </div>
                <div class="form-group">
                    <label for="address">العنوان</label>
                    <textarea id="address" class="form-control" placeholder="أدخل عنوان التوصيل بالتفصيل"></textarea>
                </div>
                <button class="save-info-btn" onclick="saveDeliveryInfo()">حفظ المعلومات</button>
            </div>
        </div>

        <div class="categories">
            <?php
            // جلب الفئات من قاعدة البيانات
            $categories_query = "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY display_order";
            $categories_result = $conn->query($categories_query);
            
            $first_category = true;
            while ($category = $categories_result->fetch_assoc()) {
                $category_id = $category['id'];
                $category_name = $category['name'];
                $category_icon = $category['icon'] ?? $category_name . '.svg';
                // استخدام معرف الفئة كمعرف فريد للقائمة
                $category_slug = strtolower(preg_replace('/\s+/', '_', $category_name));
                
                echo '<button class="category-button ' . ($first_category ? 'active' : '') . '" onclick="showCategory(\'' . $category_slug . '\')">';
                echo '<img src="./icon/' . $category_icon . '" alt="' . $category_name . '" class="category-icon">';
                echo '<span>' . $category_name . '</span>';
                echo '</button>';
                
                $first_category = false;
            }
            ?>
        </div>

        <?php
        // إعادة تعيين مؤشر النتائج للفئات
        $categories_query = "SELECT * FROM categories WHERE parent_id IS NULL ORDER BY display_order";
        $categories_result = $conn->query($categories_query);
        
        $first_category = true;
        while ($category = $categories_result->fetch_assoc()) {
            $category_id = $category['id'];
            $category_name = $category['name'];
            $category_slug = strtolower(preg_replace('/\s+/', '_', $category_name));
            
            echo '<div id="' . $category_slug . '-menu" class="menu' . ($first_category ? ' active' : '') . '">';
            echo '<h2 class="section-title">' . $category_name . '</h2>';
            
            // جلب الفئات الفرعية
            $subcategories_query = "SELECT * FROM categories WHERE parent_id = $category_id ORDER BY display_order";
            $subcategories_result = $conn->query($subcategories_query);
            
            if ($subcategories_result->num_rows > 0) {
                // إذا كان هناك فئات فرعية، اعرض كل فئة فرعية مع عناصرها
                while ($subcategory = $subcategories_result->fetch_assoc()) {
                    $subcategory_id = $subcategory['id'];
                    $subcategory_name = $subcategory['name'];
                    
                    echo '<h3 class="subcategory-title">' . $subcategory_name . '</h3>';
                    
                    // جلب العناصر في هذه الفئة الفرعية
                    $items_query = "SELECT * FROM items WHERE category_id = $subcategory_id AND active = 1 ORDER BY display_order";
                    $items_result = $conn->query($items_query);
                    
                    if ($items_result->num_rows > 0) {
                        echo '<div class="items-grid">';
                        while ($item = $items_result->fetch_assoc()) {
                            $image_path = !empty($item['image']) ? './images/products/' . $item['image'] : './images/products/default.jpg';
                            
                            echo '<div class="item-box" onclick="toggleItem(this)">';
                            echo '<img src="' . $image_path . '" alt="' . $item['name'] . '" class="item-image">';
                            echo '<div class="item-name">' . $item['name'] . '</div>';
                            echo '<div class="item-price">₪ ' . $item['price'] . '</div>';
                            echo '<div class="quantity">';
                            echo '<button type="button" onclick="changeQuantity(this, -1); event.stopPropagation();">-</button>';
                            echo '<span class="quantity-value">0</span>';
                            echo '<button type="button" onclick="changeQuantity(this, 1); event.stopPropagation();">+</button>';
                            echo '</div>';
                            echo '</div>';
                        }
                        echo '</div>';
                    } else {
                        echo '<p>لا توجد عناصر في هذه الفئة</p>';
                    }
                }
            } else {
                // إذا لم تكن هناك فئات فرعية، اعرض العناصر مباشرة تحت الفئة الرئيسية
                $items_query = "SELECT * FROM items WHERE category_id = $category_id AND active = 1 ORDER BY display_order";
                $items_result = $conn->query($items_query);
                
                if ($items_result->num_rows > 0) {
                    echo '<div class="items-grid">';
                    while ($item = $items_result->fetch_assoc()) {
                        $image_path = !empty($item['image']) ? './images/products/' . $item['image'] : './images/products/default.jpg';
                        
                        echo '<div class="item-box" onclick="toggleItem(this)">';
                        echo '<img src="' . $image_path . '" alt="' . $item['name'] . '" class="item-image">';
                        echo '<div class="item-name">' . $item['name'] . '</div>';
                        echo '<div class="item-price">₪ ' . $item['price'] . '</div>';
                        echo '<div class="quantity">';
                        echo '<button onclick="changeQuantity(this, -1); event.stopPropagation();">−</button>';
                        echo '<span class="quantity-value">0</span>';
                        echo '<button onclick="changeQuantity(this, 1); event.stopPropagation();">+</button>';
                        echo '</div>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<p>لا توجد عناصر في هذه الفئة</p>';
                }
            }
            
            echo '</div>'; // نهاية div.menu
            
            $first_category = false;
        }
        
        // إغلاق اتصال قاعدة البيانات
        $conn->close();
        ?>

        <!-- نافذة عرض معلومات التوصيل -->
        <div id="deliveryInfoDisplay">
            <h2>معلومات التوصيل</h2>
            <div class="info-item">
                <div class="info-label">الاسم</div>
                <div id="displayName" class="info-value">-</div>
            </div>
            <div class="info-item">
                <div class="info-label">رقم الهاتف</div>
                <div id="displayPhone" class="info-value">-</div>
            </div>
            <div class="info-item">
                <div class="info-label">العنوان</div>
                <div id="displayAddress" class="info-value">-</div>
            </div>
            <button class="close-info" onclick="closeDeliveryInfo()">إغلاق</button>
            <button class="close-info" style="background-color: var(--secondary-color);" onclick="openDeliveryForm()">تعديل</button>
        </div>

        <div class="bottom-navbar">
            <div id="userInfoButton" onclick="displayDeliveryInfo()">معلومات <br> التوصيل</div>
            
            <div class="navbar-center">
                <button class="btnsubmit" id="submitOrder" onclick="submitOrder()" disabled>إرسال الطلب</button>
                <button id="addNotes" onclick="openNotesModal()">إضافة ملاحظات</button>
            </div>
            
            <div id="cartButton" onclick="openCartModal()">
                <span id="cartCount">0</span>
            </div>
        </div>

        <div id="notesModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeNotesModal()">×</span>
                <h2>إضافة ملاحظات</h2>
                <textarea id="orderNotes" placeholder="اكتب ملاحظاتك هنا..."></textarea>
                <button id="saveNotes" onclick="saveNotes()">حفظ</button>
            </div>
        </div>

        <div id="cartModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeCartModal()">×</span>
                <h2>عربة التسوق</h2>
                <div id="cartItems"></div>
                <p id="cartTotal">المجموع: 0 شيكل</p>
                <p id="cartNotes" style="display: none; color: #8fd1f4; margin: 10px 0;"></p>
                <div class="btn_dis">
                    <button class="btnsubmit" id="confirmOrder" onclick="submitOrder()" disabled>تأكيد الطلب</button>
                    <button id="cancelOrder" onclick="closeCartModal()">إلغاء</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let cart = {};
        let notes = '';

        // دوال معلومات التوصيل
        function openDeliveryForm() {
            document.getElementById('deliveryFormModal').style.display = 'flex';
            document.getElementById('deliveryInfoDisplay').style.display = 'none';
        }

        function closeDeliveryForm() {
            document.getElementById('deliveryFormModal').style.display = 'none';
        }

        function saveDeliveryInfo() {
            updateButtonStates();
            closeDeliveryForm();
        }
        
        function displayDeliveryInfo() {
            // بدلاً من عرض معلومات التوصيل، سنفتح نموذج إدخال المعلومات مباشرة
            openDeliveryForm();
        }
        
        function closeDeliveryInfo() {
            document.getElementById('deliveryInfoDisplay').style.display = 'none';
        }

        function showCategory(category) {
            document.querySelectorAll('.menu').forEach(menu => menu.classList.remove('active'));
            document.querySelectorAll('.category-button').forEach(btn => btn.classList.remove('active'));
            document.getElementById(category + '-menu').classList.add('active');
            document.querySelector(`.category-button[onclick="showCategory('${category}')"]`).classList.add('active');
        }

        function toggleItem(element) {
            const quantityDiv = element.querySelector('.quantity');
            const quantityValue = element.querySelector('.quantity-value');
            if (!element.classList.contains('selected')) {
                element.classList.add('selected');
                changeQuantity(quantityDiv.querySelector('button:last-child'), 1);
            } else {
                if (parseInt(quantityValue.textContent) === 0) {
                    element.classList.remove('selected');
                }
            }
        }

        function changeQuantity(button, change) {
            const itemBox = button.closest('.item-box');
            const quantityValue = itemBox.querySelector('.quantity-value');
            let value = parseInt(quantityValue.textContent) + change;
            if (value < 0) value = 0;
            quantityValue.textContent = value;
            
            // Always update the selected state based on quantity
            if (value === 0) {
                itemBox.classList.remove('selected');
            } else {
                itemBox.classList.add('selected');
            }
            
            // Update the cart with the new quantity
            updateCart(itemBox);
        }

        function updateCart(element) {
            const itemName = element.querySelector('.item-name').textContent;
            const priceText = element.querySelector('.item-price').textContent;
            const price = parseFloat(priceText.replace('₪', '').trim()) || 0;
            const quantity = parseInt(element.querySelector('.quantity-value').textContent);
            const category = element.closest('.menu').id.split('-')[0];

            if (quantity > 0) {
                if (!cart[category]) cart[category] = {};
                cart[category][itemName] = {
                    quantity,
                    price
                };
            } else {
                if (cart[category] && cart[category][itemName]) {
                    delete cart[category][itemName];
                    if (Object.keys(cart[category]).length === 0) delete cart[category];
                }
            }

            updateCartCount();
            updateButtonStates();
        }

        function updateCartCount() {
            let totalItems = 0;
            for (let category in cart) {
                for (let item in cart[category]) {
                    totalItems += cart[category][item].quantity;
                }
            }
            document.getElementById('cartCount').textContent = totalItems;
        }

        function updateButtonStates() {
            const submitButton = document.getElementById('submitOrder');
            const confirmButton = document.getElementById('confirmOrder');
            const hasItems = Object.keys(cart).length > 0;
            const customerName = document.getElementById('customer_name').value.trim();
            const phoneNumber = document.getElementById('phone_number').value.trim();
            const address = document.getElementById('address').value.trim();
            
            const formComplete = customerName && phoneNumber && address;
            
            submitButton.disabled = !hasItems || !formComplete;
            confirmButton.disabled = !hasItems || !formComplete;
        }

        function showFormNotification() {
            const notification = document.getElementById('formNotification');
            notification.style.display = 'block';
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }

        function openCartModal() {
            const customerName = document.getElementById('customer_name').value.trim();
            const phoneNumber = document.getElementById('phone_number').value.trim();
            const address = document.getElementById('address').value.trim();
            
            if (!customerName || !phoneNumber || !address) {
                showFormNotification();
                return;
            }

            const cartItemsDiv = document.getElementById('cartItems');
            cartItemsDiv.innerHTML = '';
            let total = 0;

            for (let category in cart) {
                const categoryDiv = document.createElement('div');
                categoryDiv.classList.add('cart-category');
                const categoryTitle = document.createElement('h3');
                categoryTitle.textContent = document.getElementById(category + '-menu').querySelector('.section-title').textContent;
                categoryDiv.appendChild(categoryTitle);

                for (let item in cart[category]) {
                    const itemDiv = document.createElement('div');
                    itemDiv.classList.add('cart-item');
                    const itemDetails = document.createElement('div');
                    itemDetails.classList.add('item-details');

                    const itemName = document.createElement('span');
                    itemName.textContent = item;
                    itemDetails.appendChild(itemName);

                    const controlsDiv = document.createElement('div');
                    controlsDiv.classList.add('cart-item-controls');

                    const trashIcon = document.createElement('span');
                    trashIcon.innerHTML = '🗑️';
                    trashIcon.style.cursor = 'pointer';
                    trashIcon.onclick = () => removeCartItem(category, item);

                    const itemPrice = document.createElement('span');
                    itemPrice.classList.add('price');
                    const price = cart[category][item].price;
                    const quantity = cart[category][item].quantity;
                    itemPrice.textContent = (price * quantity).toFixed(2) + ' ₪';

                    const quantityDiv = document.createElement('div');
                    quantityDiv.classList.add('cart-quantity');
                    const minusButton = document.createElement('button');
                    minusButton.textContent = '−';
                    minusButton.onclick = () => changeCartQuantity(category, item, -1);
                    const quantitySpan = document.createElement('span');
                    quantitySpan.textContent = cart[category][item].quantity;
                    const plusButton = document.createElement('button');
                    plusButton.textContent = '+';
                    plusButton.onclick = () => changeCartQuantity(category, item, 1);
                    quantityDiv.appendChild(minusButton);
                    quantityDiv.appendChild(quantitySpan);
                    quantityDiv.appendChild(plusButton);

                    controlsDiv.appendChild(trashIcon);
                    controlsDiv.appendChild(itemPrice);
                    controlsDiv.appendChild(quantityDiv);

                    itemDiv.appendChild(itemDetails);
                    itemDiv.appendChild(controlsDiv);
                    categoryDiv.appendChild(itemDiv);

                    total += price * quantity;
                }

                cartItemsDiv.appendChild(categoryDiv);
            }

            document.getElementById('cartTotal').textContent = 'المجموع: ' + total.toFixed(2) + ' ₪';

            const cartNotes = document.getElementById('cartNotes');
            if (notes) {
                cartNotes.style.display = 'block';
                cartNotes.textContent = 'الملاحظات: ' + notes;
            } else {
                cartNotes.style.display = 'none';
            }

            document.getElementById('cartModal').style.display = 'block';
        }

        function closeCartModal() {
            document.getElementById('cartModal').style.display = 'none';
        }

        function changeCartQuantity(category, item, change) {
            cart[category][item].quantity += change;
            if (cart[category][item].quantity <= 0) {
                delete cart[category][item];
                if (Object.keys(cart[category]).length === 0) delete cart[category];
            }
            updateCartCount();
            updateButtonStates();
            syncMenuWithCart();
            openCartModal();
        }

        function removeCartItem(category, item) {
            delete cart[category][item];
            if (Object.keys(cart[category]).length === 0) delete cart[category];
            updateCartCount();
            updateButtonStates();
            syncMenuWithCart();
            openCartModal();
        }

        function syncMenuWithCart() {
            document.querySelectorAll('.item-box').forEach(item => {
                const itemName = item.querySelector('.item-name').textContent;
                const category = item.closest('.menu').id.split('-')[0];
                const quantityValue = item.querySelector('.quantity-value');

                if (cart[category] && cart[category][itemName]) {
                    quantityValue.textContent = cart[category][itemName].quantity;
                    item.classList.add('selected');
                } else {
                    quantityValue.textContent = '0';
                    item.classList.remove('selected');
                }
            });
        }

        function openNotesModal() {
            document.getElementById('orderNotes').value = notes;
            document.getElementById('notesModal').style.display = 'block';
        }

        function closeNotesModal() {
            document.getElementById('notesModal').style.display = 'none';
        }

        function saveNotes() {
            notes = document.getElementById('orderNotes').value;
            closeNotesModal();
        }

        function submitOrder() {
            const customerName = document.getElementById('customer_name').value.trim();
            const phoneNumber = document.getElementById('phone_number').value.trim();
            const address = document.getElementById('address').value.trim();
            
            if (!customerName || !phoneNumber || !address) {
                showFormNotification();
                return;
            }

            if (Object.keys(cart).length === 0) {
                alert('يرجى إضافة عناصر إلى السلة أولاً');
                return;
            }

            // تعطيل زر الإرسال أثناء المعالجة
            const submitBtn = document.getElementById('submitOrder');
            const confirmBtn = document.getElementById('confirmOrder');
            submitBtn.disabled = true;
            confirmBtn.disabled = true;
            submitBtn.textContent = 'جاري الإرسال...';
            confirmBtn.textContent = 'جاري الإرسال...';

            // تحويل بيانات السلة إلى تنسيق مناسب للإرسال
            const cartItems = [];
            let totalOrderPrice = 0;
            for (let category in cart) {
                for (let item in cart[category]) {
                    const itemPrice = cart[category][item].price;
                    const quantity = cart[category][item].quantity;
                    const itemTotalPrice = itemPrice * quantity;
                    totalOrderPrice += itemTotalPrice;
                    
                    cartItems.push({
                        item_name: item,
                        quantity: quantity,
                        price: itemPrice,
                        item_total: itemTotalPrice
                    });
                }
            }

            // إعداد البيانات للإرسال
            const formData = new FormData();
            formData.append('customer_name', customerName);
            formData.append('phone_number', phoneNumber);
            formData.append('address', address);
            formData.append('notes', notes);
            formData.append('items', JSON.stringify(cartItems));

            // إرسال البيانات باستخدام Fetch API
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // إغلاق نافذة السلة
                closeCartModal();
                
                // إنشاء وعرض إشعار النجاح مع رقم الطلب
                const successNotification = document.createElement('div');
                successNotification.className = 'success-notification';
                
                if (data.success) {
                    successNotification.innerHTML = `${data.message}<br>
                    <span style="font-size: 16px; margin-top: 8px; display: block;">رقم طلبك: ${data.order_id}</span>`;
                } else {
                    successNotification.innerHTML = data.message;
                    successNotification.style.backgroundColor = '#e74c3c';
                }
                
                document.body.appendChild(successNotification);
                
                // إعادة تعيين السلة والحالة إذا كان الطلب ناجحًا
                if (data.success) {
                    cart = {};
                    updateCartCount();
                    syncMenuWithCart();
                }
                
                // إعادة تمكين الأزرار
                submitBtn.disabled = false;
                confirmBtn.disabled = false;
                submitBtn.textContent = 'إرسال الطلب';
                confirmBtn.textContent = 'تأكيد الطلب';
                
                // إخفاء الإشعار بعد فترة
                setTimeout(() => {
                    successNotification.style.opacity = '0';
                    setTimeout(() => {
                        document.body.removeChild(successNotification);
                    }, 500);
                }, 5000);
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ أثناء إرسال الطلب، يرجى المحاولة مرة أخرى');
                
                // إعادة تمكين الأزرار
                submitBtn.disabled = false;
                confirmBtn.disabled = false;
                submitBtn.textContent = 'إرسال الطلب';
                confirmBtn.textContent = 'تأكيد الطلب';
            });
        }

        // إضافة مستمعي الأحداث عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            // مراقبة تغييرات حقول النموذج لتحديث حالة الأزرار
            document.getElementById('customer_name').addEventListener('input', updateButtonStates);
            document.getElementById('phone_number').addEventListener('input', updateButtonStates);
            document.getElementById('address').addEventListener('input', updateButtonStates);
            
            // تحديث حالة الأزرار عند التحميل
            updateButtonStates();
            
            // فتح نموذج معلومات التوصيل تلقائياً عند تحميل الصفحة
            openDeliveryForm();
        });
    </script>
</body>
</html>