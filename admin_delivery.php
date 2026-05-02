<?php
include 'database.php';
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// معالجة تحديث حالة الطلب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    $status_note = trim(htmlspecialchars($_POST['status_note'] ?? ''));
    
    // التحقق من صحة البيانات
    $valid_statuses = ['pending', 'approved', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];
    if (!in_array($new_status, $valid_statuses)) {
        $_SESSION['error_message'] = 'حالة الطلب غير صالحة';
        header('Location: admin_delivery.php');
        exit;
    }
    
    // تحديث حالة الطلب
    $conn->begin_transaction();
    
    try {
        // تحديث الحالة في جدول الطلبات
        $update_query = "UPDATE delivery_orders SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("si", $new_status, $order_id);
        $stmt->execute();
        
        // إضافة سجل في تاريخ الحالة
        $history_query = "INSERT INTO delivery_status_history (order_id, status, notes) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($history_query);
        $stmt->bind_param("iss", $order_id, $new_status, $status_note);
        $stmt->execute();
        
        $conn->commit();
        $_SESSION['success_message'] = 'تم تحديث حالة الطلب بنجاح';
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = 'حدث خطأ أثناء تحديث حالة الطلب: ' . $e->getMessage();
    }
    
    header('Location: admin_delivery.php');
    exit;
}

// جلب الطلبات من قاعدة البيانات
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_term = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT * FROM delivery_orders WHERE 1=1";

if (!empty($status_filter)) {
    $query .= " AND status = '" . $conn->real_escape_string($status_filter) . "'";
}

if (!empty($search_term)) {
    $query .= " AND (customer_name LIKE '%" . $conn->real_escape_string($search_term) . "%' 
                OR phone_number LIKE '%" . $conn->real_escape_string($search_term) . "%'
                OR id = '" . $conn->real_escape_string($search_term) . "')";
}

$query .= " ORDER BY created_at DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة طلبات التوصيل</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2ecc71;
            --accent-color: #f1c40f;
            --text-color: #34495e;
            --light-bg: #f8f9fa;
            --dark-bg: #2c3e50;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --info-color: #3498db;
            --border-radius: 10px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            font-family: 'Tajawal', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background-color: var(--light-bg);
            color: var(--text-color);
            
        }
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
        .container {
            max-width: 1200px;
            margin: 0 auto;
            
        }
        
        header {
            text-align: center;
    margin: 20px 0;
    color: #3a6073;
    font-size: 2.2rem;
    position: relative;
    /* padding-bottom: 15px; */
    
        }
        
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
    border-radius: 2px;}

        .admin-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn i {
            font-size: 16px;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
        }
        
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            background-color: white;
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .search-box {
            flex-grow: 1;
            max-width: 300px;
        }
        
        input, select {
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            border-radius: var(--border-radius);
            font-size: 14px;
            transition: var(--transition);
            width: 100%;
        }
        
        input:focus, select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
            outline: none;
        }
        
        .orders-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .order-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }
        
        .order-header {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #f8f9fa;
        }
        
        .order-id {
            font-weight: bold;
            font-size: 1.2rem;
            color: var(--primary-color);
        }
        
        .order-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            text-align: center;
        }
        
        .status-pending {
            background-color: var(--warning-color);
            color: white;
        }
        
        .status-approved {
            background-color: var(--info-color);
            color: white;
        }
        
        .status-preparing {
            background-color: var(--accent-color);
            color: var(--text-color);
        }
        
        .status-out_for_delivery {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .status-delivered {
            background-color: var(--success-color);
            color: white;
        }
        
        .status-cancelled {
            background-color: var(--danger-color);
            color: white;
        }
        
        .order-body {
            padding: 20px;
        }
        
        .customer-info {
            margin-bottom: 20px;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: var(--border-radius);
        }
        
        .info-row {
            display: flex;
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: 500;
            min-width: 100px;
            color: var(--primary-color);
        }
        
        .order-items {
            margin-bottom: 20px;
        }
        
        .order-items h3 {
            margin-bottom: 15px;
            color: var(--text-color);
            font-size: 1.1rem;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 8px;
        }
        
        .item-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #eee;
        }
        
        .item-name {
            flex-grow: 1;
        }
        
        .item-quantity {
            margin: 0 15px;
            color: var(--info-color);
            font-weight: 500;
        }
        
        .item-price {
            color: var(--primary-color);
            font-weight: 500;
        }
        
        .order-total {
            text-align: left;
            font-weight: bold;
            margin-top: 15px;
            font-size: 1.2rem;
            color: var(--primary-color);
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: var(--border-radius);
        }
        
        .order-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .status-form {
            display: flex;
            gap: 10px;
            width: 100%;
            flex-wrap: wrap;
        }
        
        .status-select {
            flex-grow: 1;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            box-shadow: var(--box-shadow);
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success-color);
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger-color);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            background-color: white;
            margin: 50px auto;
            padding: 25px;
            border-radius: var(--border-radius);
            max-width: 500px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .modal-content h2 {
            color: var(--primary-color);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 24px;
            cursor: pointer;
            color: #aaa;
            transition: var(--transition);
        }
        
        .close:hover {
            color: var(--danger-color);
        }
        
        .status-history {
            margin-top: 15px;
        }
        
        .history-item {
            padding: 12px;
            border-bottom: 1px solid #eee;
            background-color: #f8f9fa;
            margin-bottom: 10px;
            border-radius: var(--border-radius);
        }
        
        .history-status {
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .history-time {
            color: #777;
            font-size: 0.9rem;
        }
        
        .history-notes {
            margin-top: 8px;
            font-style: italic;
            background-color: #fff;
            padding: 8px;
            border-radius: 5px;
            border-left: 3px solid var(--accent-color);
        }
        
        .no-orders {
            grid-column: 1 / -1;
            text-align: center;
            padding: 50px;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }
        
        @media (max-width: 768px) {
            .orders-container {
                grid-template-columns: 1fr;
            }
            
            .filters {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                flex-wrap: wrap;
            }
            
            .search-box {
                max-width: none;
            }
            
            header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .admin-actions {
                width: 100%;
                justify-content: space-between;
            }
            
            .order-actions {
                flex-direction: column;
            }
            
            .status-form {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<div class="navbar">
        <a href="direct_purchase.php" class="navbar-button"><i class="fas fa-shopping-cart"></i> شراء مباشر</a>
        <a href="admin.php" class="navbar-button "><i class="fas fa-tasks"></i> إدارة الطلبات</a>
        <a href="admin_delivery.php" class="navbar-button active-button "><i class="fas fa-tasks"></i> إدارة الدلفري</a>
        <a href="manage_items.php" class="navbar-button"><i class="fas fa-utensils"></i> إدارة الأصناف</a>
        <a href="purchase_history.php" class="navbar-button"><i class="fas fa-history"></i> سجل الطلبات</a>
        <a href="log.php" class="navbar-button"><i class="fas fa-clipboard-list"></i> السجل</a>
        <a href="admin_reports.php" class="navbar-button"><i class="fas fa-tachometer-alt"></i> التقارير والإحصائيات</a>
    </div>
    <header>
            <h1>إدارة طلبات التوصيل</h1>     
        </header>
    <div class="container">
        
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php 
                    echo $_SESSION['success_message']; 
                    unset($_SESSION['success_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php 
                    echo $_SESSION['error_message']; 
                    unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="filters">
            <form action="" method="GET" class="filter-group">
                <label for="status">تصفية حسب الحالة:</label>
                <select name="status" id="status" onchange="this.form.submit()">
                    <option value="">جميع الحالات</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>قيد الانتظار</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>تمت الموافقة</option>
                    <option value="preparing" <?php echo $status_filter === 'preparing' ? 'selected' : ''; ?>>جاري التحضير</option>
                    <option value="out_for_delivery" <?php echo $status_filter === 'out_for_delivery' ? 'selected' : ''; ?>>جاري التوصيل</option>
                    <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>تم التوصيل</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>ملغي</option>
                </select>
            </form>
            
            <form action="" method="GET" class="filter-group">
                <div class="search-box">
                    <input type="text" name="search" placeholder="بحث عن اسم أو رقم هاتف أو رقم طلب" value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                <button type="submit" class="btn btn-primary">بحث</button>
                <?php if (!empty($search_term) || !empty($status_filter)): ?>
                    <a href="admin_delivery.php" class="btn btn-secondary">إعادة ضبط</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="orders-container">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($order = $result->fetch_assoc()): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-id">طلب #<?php echo $order['id']; ?></div>
                            <div class="order-status status-<?php echo $order['status']; ?>">
                                <?php
                                    $status_text = '';
                                    switch ($order['status']) {
                                        case 'pending':
                                            $status_text = 'قيد الانتظار';
                                            break;
                                        case 'approved':
                                            $status_text = 'تمت الموافقة';
                                            break;
                                        case 'preparing':
                                            $status_text = 'جاري التحضير';
                                            break;
                                        case 'out_for_delivery':
                                            $status_text = 'جاري التوصيل';
                                            break;
                                        case 'delivered':
                                            $status_text = 'تم التوصيل';
                                            break;
                                        case 'cancelled':
                                            $status_text = 'ملغي';
                                            break;
                                    }
                                    echo $status_text;
                                ?>
                            </div>
                        </div>
                        <div class="order-body">
                            <div class="customer-info">
                                <div class="info-row">
                                    <div class="info-label">الاسم:</div>
                                    <div><?php echo htmlspecialchars($order['customer_name']); ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">الهاتف:</div>
                                    <div><?php echo htmlspecialchars($order['phone_number']); ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">العنوان:</div>
                                    <div><?php echo htmlspecialchars($order['address']); ?></div>
                                </div>
                                <div class="info-row">
                                    <div class="info-label">التاريخ:</div>
                                    <div><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></div>
                                </div>
                                <?php if (!empty($order['notes'])): ?>
                                <div class="info-row">
                                    <div class="info-label">ملاحظات:</div>
                                    <div><?php echo htmlspecialchars($order['notes']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="order-items">
                                <h3>العناصر</h3>
                                <?php
                                    $items_query = "SELECT * FROM delivery_order_items WHERE order_id = " . $order['id'];
                                    $items_result = $conn->query($items_query);
                                    $total = 0;
                                    
                                    if ($items_result && $items_result->num_rows > 0) {
                                        while ($item = $items_result->fetch_assoc()) {
                                            echo '<div class="item-row">';
                                            echo '<div class="item-name">' . htmlspecialchars($item['item_name']) . '</div>';
                                            echo '<div class="item-quantity">×' . $item['quantity'] . '</div>';
                                            echo '<div class="item-price">' . number_format($item['price'], 2) . ' ₪</div>';
                                            echo '</div>';
                                            $total += $item['price'] * $item['quantity'];
                                        }
                                    } else {
                                        echo '<p>لا توجد عناصر</p>';
                                    }
                                ?>
                                <div class="order-total">المجموع: <?php echo number_format($total, 2); ?> ₪</div>
                            </div>
                            
                            <div class="order-actions">
                                <form action="" method="POST" class="status-form">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="new_status" class="status-select">
                                        <option value="">تغيير الحالة</option>
                                        <option value="pending" <?php echo $order['status'] === 'pending' ? 'disabled' : ''; ?>>قيد الانتظار</option>
                                        <option value="approved" <?php echo $order['status'] === 'approved' ? 'disabled' : ''; ?>>تمت الموافقة</option>
                                        <option value="preparing" <?php echo $order['status'] === 'preparing' ? 'disabled' : ''; ?>>جاري التحضير</option>
                                        <option value="out_for_delivery" <?php echo $order['status'] === 'out_for_delivery' ? 'disabled' : ''; ?>>جاري التوصيل</option>
                                        <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'disabled' : ''; ?>>تم التوصيل</option>
                                        <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'disabled' : ''; ?>>ملغي</option>
                                    </select>
                                    <input type="text" name="status_note" placeholder="ملاحظات (اختياري)">
                                    <button type="submit" class="btn btn-primary">تحديث</button>
                                </form>
                                <button class="btn btn-secondary" onclick="viewHistory(<?php echo $order['id']; ?>)">سجل الحالة</button>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-orders">
                    <p>لا توجد طلبات توصيل متاحة</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- نافذة منبثقة لعرض سجل الحالة -->
    <div id="historyModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeHistoryModal()">&times;</span>
            <h2>سجل حالة الطلب</h2>
            <div id="historyContent"></div>
        </div>
    </div>
    
    <script>
        // عرض سجل الحالة
        function viewHistory(orderId) {
            const modal = document.getElementById('historyModal');
            const historyContent = document.getElementById('historyContent');
            
            // إظهار رسالة تحميل
            historyContent.innerHTML = '<p>جاري تحميل السجل...</p>';
            modal.style.display = 'block';
            
            // جلب سجل الحالة من الخادم
            fetch(`get_order_history.php?order_id=${orderId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let historyHtml = '<div class="status-history">';
                        
                        if (data.history.length > 0) {
                            data.history.forEach(item => {
                                let statusText = '';
                                switch (item.status) {
                                    case 'pending': statusText = 'قيد الانتظار'; break;
                                    case 'approved': statusText = 'تمت الموافقة'; break;
                                    case 'preparing': statusText = 'جاري التحضير'; break;
                                    case 'out_for_delivery': statusText = 'جاري التوصيل'; break;
                                    case 'delivered': statusText = 'تم التوصيل'; break;
                                    case 'cancelled': statusText = 'ملغي'; break;
                                }
                                
                                historyHtml += `
                                    <div class="history-item">
                                        <div class="history-status">${statusText}</div>
                                        <div class="history-time">${item.created_at}</div>
                                        ${item.notes ? `<div class="history-notes">${item.notes}</div>` : ''}
                                    </div>
                                `;
                            });
                        } else {
                            historyHtml += '<p>لا يوجد سجل للحالة</p>';
                        }
                        
                        historyHtml += '</div>';
                        historyContent.innerHTML = historyHtml;
                    } else {
                        historyContent.innerHTML = `<p class="error">${data.message}</p>`;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    historyContent.innerHTML = '<p class="error">حدث خطأ أثناء تحميل السجل</p>';
                });
        }
        
        // إغلاق النافذة المنبثقة
        function closeHistoryModal() {
            document.getElementById('historyModal').style.display = 'none';
        }
        
        // إغلاق النافذة المنبثقة عند النقر خارجها
        window.onclick = function(event) {
            const modal = document.getElementById('historyModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
        
        // تحديث حالة الطلب
        document.querySelectorAll('.status-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const statusSelect = this.querySelector('select[name="new_status"]');
                if (!statusSelect.value) {
                    e.preventDefault();
                    alert('يرجى اختيار حالة');
                }
            });
        });
    </script>
</body>
</html>