<?php
include 'database.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['complete_order'])) {
        $order_id = $_POST['order_id'];
        
        // الحصول على بيانات الطلب قبل تحديثه
        $stmt = $conn->prepare("
            SELECT o.id, o.customer_name, o.table_number, o.notes, o.created_at,
            GROUP_CONCAT(CONCAT(oi.item_name, ' (', oi.quantity, ') - ', oi.price, ' ₪')) AS items,
            SUM(oi.quantity) AS total_items,
            SUM(oi.quantity * oi.price) AS total_price
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.id = ?
            GROUP BY o.id
        ");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $order_data = $result->fetch_assoc();
        $stmt->close();
        
        // إضافة الطلب إلى جدول التاريخ
        if ($order_data) {
            $stmt = $conn->prepare("
                INSERT INTO history 
                (order_id, customer_name, table_number, items, total_items, total_price, notes, created_at, completed_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->bind_param(
                "isssidss", 
                $order_data['id'], 
                $order_data['customer_name'], 
                $order_data['table_number'], 
                $order_data['items'], 
                $order_data['total_items'], 
                $order_data['total_price'], 
                $order_data['notes'], 
                $order_data['created_at']
            );
            $stmt->execute();
            $stmt->close();
        }
        
        // تحديث حالة الطلب إلى مكتمل
        $stmt = $conn->prepare("UPDATE orders SET status = 'completed' WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['delete_order'])) {
        $order_id = $_POST['order_id'];
        $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الطلبات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
    color: #333;
    padding: 0;
    margin: 0;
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

/* Order Container */
.order-container {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
    justify-content: center;
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 20px 40px;
}

.order-box {
    background-color: #fff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
    padding: 25px;
    width: 100%;
    max-width: 600px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    overflow: hidden;
}

.order-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
}

.order-box h2 {
    color: #3a6073;
    margin-bottom: 25px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f0f0f0;
    font-size: 1.5rem;
    position: relative;
}

.order-box h2:before {
    content: '';
    position: absolute;
    bottom: -2px;
    right: 0;
    width: 80px;
    height: 2px;
    background: linear-gradient(90deg, #4568dc, #3a6073);
}

/* Order Items */
.order-item {
    background-color: #f8fafc;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    padding: 20px;
    margin-bottom: 20px;
    border-right: 4px solid #4568dc;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.order-item:before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(to bottom, #4568dc, #3a6073);
}

.order-item.completed {
    border-right-color: #27ae60;
    opacity: 0.9;
}

.order-item.completed:before {
    background: linear-gradient(to bottom, #27ae60, #2ecc71);
}

.order-item:hover {
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
    transform: translateY(-3px);
}

.order-item strong {
    color: #3a6073;
    font-size: 18px;
    display: block;
    margin-bottom: 12px;
}

.order-item p {
    color: #555;
    margin-bottom: 8px;
    font-weight: 500;
    font-size: 16px;
    display: flex;
    align-items: center;
}

.order-item span {
    color: #333;
    font-weight: 500;
    font-size: 16px;
    margin-right: 5px;
}

.order-item .items-list {
    margin: 15px 0;
    padding: 15px;
    background-color: #fff;
    border-radius: 8px;
    box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.05);
}

.order-item .item-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    padding-bottom: 8px;
    border-bottom: 1px dashed #eee;
}

.order-item .item-row:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

/* Order Actions */
.order-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 15px;
    gap: 10px;
}

.btn {
    padding: 10px 18px;
    border: none;
    border-radius: 50px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

.btn i {
    margin-left: 8px;
}

.btn-complete {
    background-color: #27ae60;
    color: white;
}

.btn-complete:hover {
    background-color: #2ecc71;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(46, 204, 113, 0.3);
}

.btn-delete {
    background-color: #e74c3c;
    color: white;
}

.btn-delete:hover {
    background-color: #c0392b;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(231, 76, 60, 0.3);
}

.btn-print {
    background-color: #3498db;
    color: white;
}

.btn-print:hover {
    background-color: #2980b9;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
}

/* Additional Info */
.total-price {
    font-weight: bold;
    color: #3a6073;
    margin-top: 12px;
    text-align: left;
    font-size: 16px;
}

.notes {
    margin-top: 15px;
    padding: 12px;
    background-color: #f1f8ff;
    border-radius: 8px;
    color: #3498db;
    font-size: 15px;
    border-right: 3px solid #3498db;
}

.order-time {
    color: #7f8c8d;
    font-size: 14px;
    margin-top: 10px;
    margin-bottom: 10px;
    font-weight: 500;
    display: flex;
    align-items: center;
}

.order-time:before {
    content: '\f017';
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    margin-left: 8px;
    color: #95a5a6;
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
    
    .order-container {
        flex-direction: column;
        padding: 0 10px 30px;
    }
    
    .order-box {
        padding: 15px;
    }
    
    .order-item {
        padding: 15px;
    }
    
    h1 {
        font-size: 1.8rem;
        margin: 20px 0;
    }
    
    .btn {
        padding: 8px 15px;
        font-size: 13px;
    }
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #95a5a6;
}

.empty-state i {
    font-size: 50px;
    margin-bottom: 15px;
    opacity: 0.5;
}

.empty-state p {
    font-size: 18px;
    color: #7f8c8d;
}
    </style>
    
</head>

<body onload="fetchOrders(); fetchCompletedOrders();">
    <!-- إضافة عنصر الصوت -->
    <audio id="notificationSound" src="./sound/w.mp3"></audio>
    
    <div class="navbar">
    <a href="direct_purchase.php" class="navbar-button"><i class="fas fa-shopping-cart"></i> شراء مباشر</a>
        <a href="admin.php" class="navbar-button active-button"><i class="fas fa-tasks"></i> إدارة الطلبات</a>
        <a href="admin_delivery.php" class="navbar-button "><i class="fas fa-tasks"></i> إدارة الدلفري</a>
        <a href="manage_items.php" class="navbar-button"><i class="fas fa-utensils"></i> إدارة الأصناف</a>
        <a href="purchase_history.php" class="navbar-button"><i class="fas fa-history"></i> سجل الطلبات</a>
        <a href="log.php" class="navbar-button"><i class="fas fa-clipboard-list"></i> السجل</a>
        <a href="admin_reports.php" class="navbar-button"><i class="fas fa-tachometer-alt"></i> التقارير والإحصائيات</a>
    </div>
    
    <h1>إدارة الطلبات</h1>
    <div class="order-container">
        <div class="order-box">
            <h2>الطلبات الحالية</h2>
            <div id="orders">
                <?php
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
                        echo '<strong>طلب رقم #' . $row['id'] . '</strong>';
                        echo '<strong>طاولة رقم ' . htmlspecialchars($row['table_number']) . '</strong>';
                        echo '<p><i class="fas fa-user"></i> اسم الزبون: <span>' . htmlspecialchars($row['customer_name']) . '</span></p>';

                        echo '<div class="items-list">';
                        $items = explode(',', $row['items']);
                        foreach ($items as $item) {
                            echo '<div class="item-row"><span>' . htmlspecialchars($item) . '</span></div>';
                        }
                        echo '</div>';

                        if (!empty($row['notes'])) {
                            echo '<div class="notes"><strong><i class="fas fa-sticky-note"></i> ملاحظات:</strong> ' . htmlspecialchars($row['notes']) . '</div>';
                        }

                        echo '<div class="total-price"><i class="fas fa-list"></i> عدد العناصر: ' . $row['total_items'] . '</div>';
                        echo '<div class="total-price"><i class="fas fa-money-bill-wave"></i> المجموع الكلي: ' . number_format($row['total_price'], 2) . ' ₪</div>';
                        
                        // إضافة وقت الطلب للطلبات الحالية
                        if (isset($row['created_at']) && !empty($row['created_at'])) {
                            echo '<div class="order-time">وقت الطلب: ' . date('H:i', strtotime($row['created_at'])) . '</div>';
                        } else {
                            echo '<div class="order-time">وقت الطلب: غير متوفر</div>';
                        }
                        
                        echo '<form method="POST" action="complete_order.php" class="order-actions">';
                        echo '<input type="hidden" name="order_id" value="' . $row['id'] . '">';
                        echo '<button type="button" onclick="printOrder(\'' . htmlspecialchars($row['customer_name']) . '\', \'' . htmlspecialchars($row['items']) . '\', ' . $row['total_price'] . ', ' . $row['id'] . ')" class="btn btn-print"><i class="fas fa-print"></i> طباعة</button>';
                        echo '<button type="submit" name="complete_order" class="btn btn-complete"><i class="fas fa-check"></i> تم التنفيذ</button>';
                        echo '</form>';

                        echo '</div>';
                    }
                } else {
                    echo '<div class="empty-state">';
                    echo '<i class="fas fa-coffee"></i>';
                    echo '<p>لا توجد طلبات حالية</p>';
                    echo '</div>';
                }
                ?>
            </div>
        </div>

        <div class="order-box">
            <h2>الطلبات المكتملة</h2>
            <div id="completedOrders" class="completed-orders-grid">
                <?php
                // جلب الطلبات المكتملة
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
                        ORDER BY MAX(o.created_at) DESC
                        LIMIT 20";

                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        // تغيير طريقة عرض الطلبات المكتملة إلى مربعات
                        echo '<div class="completed-order-box" onclick="showOrderDetails(' . 
                            $row['id'] . ', \'' . 
                            htmlspecialchars($row['customer_name']) . '\', \'' . 
                            htmlspecialchars($row['table_number']) . '\', \'' . 
                            htmlspecialchars(str_replace("'", "\\'", $row['items'])) . '\', \'' . 
                            htmlspecialchars(str_replace("'", "\\'", $row['notes'])) . '\', ' . 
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
            </div>
        </div>
    </div>

    <!-- Modal for order details -->
    <div id="orderDetailsModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <h2 id="modalTitle">تفاصيل الطلب #<span id="modalOrderId"></span></h2>
            <div class="modal-body">
                <p><strong>طاولة رقم: </strong><span id="modalTableNumber"></span></p>
                <p><strong>اسم الزبون: </strong><span id="modalCustomerName"></span></p>
                <p><strong>وقت الطلب: </strong><span id="modalOrderTime"></span></p>
                
                <div class="modal-items-list">
                    <h3>العناصر:</h3>
                    <div id="modalItemsList"></div>
                </div>
                
                <div id="modalNotes" class="notes" style="display: none;">
                    <strong><i class="fas fa-sticky-note"></i> ملاحظات:</strong> 
                    <span id="modalNotesText"></span>
                </div>
                
                <div class="total-price">
                    <i class="fas fa-money-bill-wave"></i> المجموع الكلي: 
                    <span id="modalTotalPrice"></span> ₪
                </div>
                
                <div class="modal-actions">
                    <button id="modalPrintBtn" class="btn btn-print">
                        <i class="fas fa-print"></i> طباعة
                    </button>
                    <button id="modalDeleteBtn" class="btn btn-delete">
                        <i class="fas fa-trash"></i> حذف
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Add these styles to your existing CSS */
        .completed-orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .completed-order-box {
            background-color: #f8fafc;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border-right: 3px solid #27ae60;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100px;
        }
        
        .completed-order-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
            background-color: #eafaf1;
        }
        
        .completed-order-box .table-number {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .completed-order-box .order-id {
            font-size: 14px;
            color: #7f8c8d;
        }
        
        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1050;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 600px;
            position: relative;
            direction: rtl;
        }
        
        .close-modal {
            color: #aaa;
            float: left;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .close-modal:hover {
            color: #333;
        }
        
        .modal-body {
            margin-top: 20px;
        }
        
        .modal-items-list {
            margin: 15px 0;
            padding: 15px;
            background-color: #f8fafc;
            border-radius: 8px;
            box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.05);
        }
        
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
            gap: 10px;
        }
    </style>

    <script>
        // تحديث الطلبات كل 3 ثواني
        setInterval(function() {
            fetchOrders();
            fetchCompletedOrders();
        }, 3000);

        // جلب الطلبات الجديدة عبر AJAX
        function fetchOrders() {
            fetch('get_orders.php')
                .then(response => response.text())
                .then(data => {
                    // تحديث قسم الطلبات الحالية بالبيانات الجديدة
                    document.getElementById('orders').innerHTML = data;
                    
                    // تشغيل الصوت إذا كان هناك طلبات جديدة
                    if (data.includes('order-item')) {
                        document.getElementById('notificationSound').play();
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        // جلب الطلبات المكتملة عبر AJAX
        function fetchCompletedOrders() {
            fetch('get_completed_orders_grid.php')
                .then(response => response.text())
                .then(data => {
                    // تحديث قسم الطلبات المكتملة بالبيانات الجديدة
                    document.getElementById('completedOrders').innerHTML = data;
                })
                .catch(error => console.error('Error:', error));
        }
        
        // دالة طباعة الطلب
        function printOrder(customerName, items, totalPrice, orderId) {
            console.log("Print function called", customerName, items, totalPrice, orderId);
            
            // تحويل سلسلة العناصر إلى مصفوفة
            const itemsArray = items.split(',');
            
            // إنشاء محتوى الطباعة
            let printContent = `
                <div style="font-family: 'Tajawal', sans-serif; text-align: center; direction: rtl; width: 80mm; max-width: 80mm;">
                    <h2 style="font-size: 14px; margin: 5px 0;">إيصال طلب #${orderId}</h2>
                    <p style="font-size: 12px; margin: 5px 0;"><strong>اسم الزبون:</strong> ${customerName}</p>
                    <hr style="margin: 5px 0;">
                    <h3 style="font-size: 12px; margin: 5px 0;">المنتجات:</h3>
                    <table style="width: 100%; border-collapse: collapse; margin: 5px 0; font-size: 10px;">
                        <tr style="border-bottom: 1px solid #ddd;">
                            <th style="text-align: right; padding: 3px;">المنتج</th>
                            <th style="text-align: left; padding: 3px;">السعر</th>
                        </tr>`;
            
            // إضافة كل عنصر إلى الجدول
            itemsArray.forEach(item => {
                const itemParts = item.trim().split(' - ');
                if (itemParts.length >= 2) {
                    const price = itemParts.pop(); // آخر جزء هو السعر
                    const productInfo = itemParts.join(' - '); // باقي الأجزاء هي معلومات المنتج
                    printContent += `
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="text-align: right; padding: 3px; font-size: 10px;">${productInfo}</td>
                            <td style="text-align: left; padding: 3px; font-size: 10px;">${price}</td>
                        </tr>`;
                } else {
                    // في حالة عدم وجود فاصل، أضف العنصر كما هو
                    printContent += `
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="text-align: right; padding: 3px; font-size: 10px;" colspan="2">${item}</td>
                        </tr>`;
                }
            });
            
            // إضافة المجموع الكلي
            printContent += `
                    </table>
                    <hr style="margin: 5px 0;">
                    <p style="font-size: 12px; font-weight: bold; text-align: left; margin: 5px 0;">
                        المجموع الكلي: ${Number(totalPrice).toFixed(2)} ₪
                    </p>
                    <p style="margin: 5px 0; font-size: 10px;">شكراً لزيارتكم!</p>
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
                        <title>طباعة الطلب #${orderId}</title>
                        <meta charset="UTF-8">
                        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
                        <style>
                            @page {
                                size: 80mm auto;
                                margin: 0;
                            }
                            body {
                                margin: 0;
                                padding: 5px;
                                width: 80mm;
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
        
        // دالة عرض تفاصيل الطلب في النافذة المنبثقة
        function showOrderDetails(orderId, customerName, tableNumber, items, notes, totalPrice, orderTime) {
            // تعيين قيم العناصر في النافذة المنبثقة
            document.getElementById('modalOrderId').textContent = orderId;
            document.getElementById('modalTableNumber').textContent = tableNumber;
            document.getElementById('modalCustomerName').textContent = customerName;
            document.getElementById('modalOrderTime').textContent = orderTime;
            
            // معالجة العناصر
            const itemsArray = items.split(',');
            let itemsHtml = '';
            
            itemsArray.forEach(item => {
                itemsHtml += `<div class="item-row"><span>${item}</span></div>`;
            });
            
            document.getElementById('modalItemsList').innerHTML = itemsHtml;
            
            // معالجة الملاحظات
            if (notes && notes.trim() !== '') {
                document.getElementById('modalNotesText').textContent = notes;
                document.getElementById('modalNotes').style.display = 'block';
            } else {
                document.getElementById('modalNotes').style.display = 'none';
            }
            
            // تعيين السعر الإجمالي
            document.getElementById('modalTotalPrice').textContent = Number(totalPrice).toFixed(2);
            
            // إعداد زر الطباعة
            document.getElementById('modalPrintBtn').onclick = function() {
                printOrder(customerName, items, totalPrice, orderId);
            };
            
            // إعداد زر الحذف
            document.getElementById('modalDeleteBtn').onclick = function() {
                if (confirm('هل أنت متأكد من حذف هذا الطلب؟')) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.style.display = 'none';
                    
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'order_id';
                    input.value = orderId;
                    
                    const submitBtn = document.createElement('input');
                    submitBtn.type = 'hidden';
                    submitBtn.name = 'delete_order';
                    submitBtn.value = '1';
                    
                    form.appendChild(input);
                    form.appendChild(submitBtn);
                    document.body.appendChild(form);
                    
                    form.submit();
                }
            };
            
            // عرض النافذة المنبثقة
            document.getElementById('orderDetailsModal').style.display = 'block';
        }
        
        // إغلاق النافذة المنبثقة عند النقر على زر الإغلاق
        document.querySelector('.close-modal').onclick = function() {
            document.getElementById('orderDetailsModal').style.display = 'none';
        };
        
        // إغلاق النافذة المنبثقة عند النقر خارجها
        window.onclick = function(event) {
            const modal = document.getElementById('orderDetailsModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        };
    </script>
</body>

</html>