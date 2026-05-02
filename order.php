<?php
include 'database.php';

// التحقق من وجود رقم طاولة في الجلسة (من QR code)
session_start();
$table_from_qr = isset($_SESSION['table_number']) ? $_SESSION['table_number'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // تنظيف المدخلات والتحقق منها
    $customer_name = trim(htmlspecialchars($_POST['customer_name'] ?? ''));
    
    // استخدام رقم الطاولة من الجلسة إذا كان متاحًا، وإلا استخدام القيمة المرسلة من النموذج
    $table_number = isset($_POST['table_number']) ? (int)$_POST['table_number'] : 0;
    if ($table_from_qr && $table_number === 0) {
        $table_number = $table_from_qr;
    }
    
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

    if ($table_number <= 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'خطأ: رقم الطاولة غير صالح']);
        exit;
    }

    // حساب عدد الطلبات الحالية
    $count_query = "SELECT COUNT(*) as current_count FROM orders WHERE status IS NULL OR status != 'completed'";
    $count_result = $conn->query($count_query);
    $count_data = $count_result->fetch_assoc();
    $current_count = $count_data['current_count']; // إزالة +1 لعدم احتساب الطلب الحالي

    // بدء المعاملة
    $conn->begin_transaction();

    try {
        // إدخال الطلب الرئيسي مع عدد الطلبات
        $sql_order = "INSERT INTO orders (customer_name, table_number, notes, total_price, count) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql_order);
        $total_price = 0;
        $stmt->bind_param("sisdi", $customer_name, $table_number, $notes, $total_price, $current_count);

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
                    $sql_item = "INSERT INTO order_items (order_id, item_name, quantity, price) VALUES (?, ?, ?, ?)";
                    $stmt_item = $conn->prepare($sql_item);
                    $stmt_item->bind_param("isid", $order_id, $item_name, $quantity, $price);

                    if (!$stmt_item->execute()) {
                        throw new Exception("خطأ في إضافة العنصر");
                    }
                    $stmt_item->close();
                }
            }
            
            // تحديث إجمالي سعر الطلب في جدول الطلبات
            $sql_update_total = "UPDATE orders SET total_price = ? WHERE id = ?";
            $stmt_total = $conn->prepare($sql_update_total);
            $stmt_total->bind_param("di", $total_order_price, $order_id);
            $stmt_total->execute();
            $stmt_total->close();

            $conn->commit();
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true, 
                'message' => 'تم إرسال الطلب بنجاح!', 
                'order_id' => $order_id,
                'count' => $current_count,
                'message_with_count' => 'تم إرسال الطلب بنجاح! أمامك ' . $current_count . ' طلبات'
            ]);
        } else {
            throw new Exception("خطأ في إضافة الطلب");
        }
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
    <title>خدمة الزبائن</title>
    <link rel="stylesheet" href="./css/order-modern.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <!-- <link rel="stylesheet" href="./css/order.css"> -->
    <style>
       

    </style>
</head>

<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">

</head>

<body>
    <div class="notification" id="tableNotification">يرجى اختيار طاولتك أولاً!</div>
    <div class="container">
        <img src="./icon/click logo.svg" alt="Logo" class="logo">
        <h1 class="servis__title">خدمة الزبائن</h1>

        <div id="tableModal" class="modal">
            <div class="table_select"> 
            <div class="modal-content">
                <span class="close" onclick="closeTableModal()" style="display: <?php echo $table_from_qr ? 'none' : 'block'; ?>">×</span>
                <h2><?php echo $table_from_qr ? 'أدخل اسمك' : 'اختر طاولتك'; ?></h2>
                <input class="input-container" type="text" id="customername" placeholder="أدخل اسمك">
                
                <?php if (!$table_from_qr): ?>
                <!-- عرض خريطة الطاولات فقط إذا لم يكن هناك طاولة محددة من QR -->
                <div class="table-map">
                <?php
                // جلب الطاولات من قاعدة البيانات
                $tables_query = "SELECT * FROM tables ORDER BY table_number";
                $tables_result = $conn->query($tables_query);
                
                if ($tables_result->num_rows > 0) {
                    while ($table = $tables_result->fetch_assoc()) {
                        $table_class = $table['status'] == 'occupied' ? 'table-seat taken' : 'table-seat';
                        echo '<div class="' . $table_class . '" onclick="selectTable(this, ' . $table['table_number'] . ')">' . $table['table_number'] . '</div>';
                    }
                } else {
                    // إذا لم تكن هناك طاولات في قاعدة البيانات، عرض الطاولات الافتراضية
                    for ($i = 1; $i <= 16; $i++) {
                        echo '<div class="table-seat" onclick="selectTable(this, ' . $i . ')">' . $i . '</div>';
                    }
                }
                ?>
                </div>
                <?php else: ?>
                <!-- إذا كانت هناك طاولة محددة من QR، عرض زر تأكيد فقط -->
                 <div class="conform_name">
                <button id="confirmTableBtn" class="btnsubmit" >تأكيد</button>
                </div>
                <p style="text-align: center;margin-top: 10px;color: var(--primary-color);font-weight: bold;">
                    طاولتك: <span id="qrTableNumber"><?php echo $table_from_qr; ?></span>
                </p>
                <?php endif; ?>
            </div>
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
                            echo '<button type="button" onclick="changeQuantity(this, -1); event.stopPropagation();" style="font-size: 20px; line-height: 1;">-</button>';
                            echo '<span class="quantity-value">0</span>';
                            echo '<button type="button" onclick="changeQuantity(this, 1); event.stopPropagation();" style="font-size: 20px; line-height: 1;">+</button>';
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

       
        <div class="bottom-navbar">
            <div id="cartButton" onclick="openCartModal()" disabled>
                <span id="cartCount">0</span>
            </div>
            
            <div class="navbar-center">
                <button class="btnsubmit" id="submitOrder" onclick="submitOrder()" disabled>إرسال الطلب</button>
                <button id="addNotes" onclick="openNotesModal()">إضافة ملاحظات</button>
            </div>
            
            <div class="table-number" onclick="openTableModal()">
                <div class="table-text">
                    <p id="chooseTableText" style="display: <?php echo $table_from_qr ? 'none' : 'block'; ?>">اختر طاولتك</p>
                    <p id="selectedTableText" style="display: <?php echo $table_from_qr ? 'block' : 'none'; ?>">طاولتك: <span id="tableNumber"><?php echo $table_from_qr ?: ''; ?></span></p>
                </div>
            </div>
        </div>

        <p id="orderAgainMessage" style="color: #ffa4a4; display: none; font-size: 20px;">إذا تريد الطلب مرة أخرى، قم باختيار رقم الطاولة</p>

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
        // تعريف متغير لتخزين رقم الطاولة من QR
        const tableFromQR = <?php echo $table_from_qr ? $table_from_qr : 'null'; ?>;
        
        window.onload = function() {
            // إذا كان هناك رقم طاولة من QR، تغيير سلوك النافذة المنبثقة
            if (tableFromQR) {
                // إضافة مستمع حدث لزر التأكيد
                const confirmBtn = document.getElementById('confirmTableBtn');
                if (confirmBtn) {
                    confirmBtn.addEventListener('click', function() {
                        const name = document.getElementById('customername').value.trim();
                        if (name.length > 0) {
                            // تعيين اسم العميل ورقم الطاولة
                            currentCustomerName = name;
                            selectedTable = tableFromQR;
                            
                            // تحديث واجهة المستخدم
                            document.getElementById('chooseTableText').style.display = 'none';
                            document.getElementById('selectedTableText').style.display = 'block';
                            document.getElementById('tableNumber').textContent = tableFromQR;
                            
                            // تخزين رقم الطاولة في التخزين المحلي
                            localStorage.setItem('tableNumber', tableFromQR);
                            
                            // إغلاق النافذة المنبثقة
                            closeTableModal();
                            
                            // تحديث حالة الأزرار
                            updateButtonStates();
                        } else {
                            alert('يرجى إدخال اسمك أولاً');
                        }
                    });
                }
                
                // إضافة مستمع حدث للضغط على Enter في حقل الاسم
                document.getElementById('customername').addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const confirmBtn = document.getElementById('confirmTableBtn');
                        if (confirmBtn) {
                            confirmBtn.click();
                        }
                    }
                });
                
                // التركيز على حقل الاسم مباشرة
                setTimeout(() => {
                    document.getElementById('customername').focus();
                }, 300);
            }
            
            openTableModal();
        };

        let selectedTable = null;
        let cart = {};
        let notes = '';
        let currentCustomerName = '';

        function openTableModal() {
            document.getElementById('tableModal').style.display = 'block';
        }

        function closeTableModal() {
            document.getElementById('tableModal').style.display = 'none';
        }

        // تعديل دالة selectTable للتوافق مع التغييرات
        function selectTable(element, tableNum) {
            if (element.classList.contains('taken')) return;

            currentCustomerName = document.getElementById('customername').value.trim();

            if (currentCustomerName === '') {
                alert('يرجى إدخال اسمك أولاً');
                return;
            }

            localStorage.setItem('tableNumber', tableNum);
            document.querySelectorAll('.table-seat').forEach(seat => seat.classList.remove('selected'));
            element.classList.add('selected');
            selectedTable = tableNum;
            document.getElementById('chooseTableText').style.display = 'none';
            document.getElementById('selectedTableText').style.display = 'block';
            document.getElementById('tableNumber').textContent = tableNum;
            closeTableModal();
            updateButtonStates();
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
            const cartButton = document.getElementById('cartButton');
            const submitButton = document.getElementById('submitOrder');
            const confirmButton = document.getElementById('confirmOrder');
            const hasItems = Object.keys(cart).length > 0;

            cartButton.disabled = !selectedTable;
            submitButton.disabled = !selectedTable || !hasItems;
            confirmButton.disabled = !hasItems;
        }

        function showNotification() {
            const notification = document.getElementById('tableNotification');
            notification.style.display = 'block';
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }

        function openCartModal() {
            if (!selectedTable) {
                showNotification();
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
                    // trashIcon.classList.add('trash-icon');
                    // trashIcon.textContent = '×';
                    trashIcon.onclick = () => removeCartItem(category, item);

                    const itemPrice = document.createElement('span');
                    itemPrice.classList.add('price');
                    const price = cart[category][item].price;
                    const quantity = cart[category][item].quantity;
                    itemPrice.textContent = (price * quantity) + ' شيكل';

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

            document.getElementById('cartTotal').textContent = 'المجموع: ' + total + ' شيكل';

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
            openCartModal();
        }

        function submitOrder() {
            if (!selectedTable || Object.keys(cart).length === 0) {
                alert('يرجى اختيار طاولة وإضافة عناصر إلى السلة أولاً');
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
            formData.append('customer_name', currentCustomerName);
            formData.append('table_number', selectedTable);
            formData.append('notes', notes);
            formData.append('items', JSON.stringify(cartItems));
            formData.append('total_price', totalOrderPrice);

            // إرسال البيانات باستخدام Fetch API
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // إغلاق نافذة السلة
                closeCartModal();
                
                // إنشاء وعرض إشعار النجاح مع رقم الطلب وعدد الطلبات
                const successNotification = document.createElement('div');
                successNotification.className = 'success-notification';
                
                // استخدام الرسالة مع عدد الطلبات
                if (data.count > 0) {
                    successNotification.innerHTML = `تم إرسال الطلب بنجاح!<br>
                    <span style="font-size: 16px; margin-top: 8px; display: block;">رقم طلبك: ${data.order_id}</span>
                    <span style="font-size: 16px; margin-top: 8px; display: block;">أمامك: ${data.count} طلبات</span>`;
                } else {
                    successNotification.innerHTML = `${data.message}<br>
                    <span style="font-size: 16px; margin-top: 8px; display: block;">رقم طلبك: ${data.order_id}</span>`;
                }
                
                document.body.appendChild(successNotification);
                
                // إعادة تعيين السلة والحالة
                cart = {};
                notes = '';
                
                // الاحتفاظ برقم الطاولة واسم العميل
                // selectedTable = null;
                document.getElementById('chooseTableText').style.display = 'none';
                document.getElementById('selectedTableText').style.display = 'block';
                // document.getElementById('tableNumber').textContent = '';
                
                // تحديث العداد وحالة الأزرار
                updateCartCount();
                updateButtonStates();
                syncMenuWithCart();
                
                // إخفاء رسالة الطلب مرة أخرى لأننا نحتفظ برقم الطاولة
                document.getElementById('orderAgainMessage').style.display = 'none';
                
                // إخفاء الإشعار بعد 3 ثوانٍ
                setTimeout(() => {
                    successNotification.style.opacity = '0';
                    setTimeout(() => {
                        document.body.removeChild(successNotification);
                    }, 500);
                }, 5000);
                
                // إعادة تفعيل زر الإرسال لأن الطاولة لا تزال محددة
                submitBtn.disabled = true; // سيتم تحديثه بواسطة updateButtonStates() لاحقاً
                confirmBtn.disabled = true;
                submitBtn.textContent = 'إرسال الطلب';
                confirmBtn.textContent = 'تأكيد الطلب';
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ أثناء إرسال الطلب. يرجى المحاولة مرة أخرى.');
                
                // إعادة تعيين أزرار الإرسال
                submitBtn.disabled = false;
                confirmBtn.disabled = false;
                submitBtn.textContent = 'إرسال الطلب';
                confirmBtn.textContent = 'تأكيد الطلب';
                updateButtonStates();
            });
        }
    </script>
</body>

</html>
