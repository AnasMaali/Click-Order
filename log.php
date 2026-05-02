<?php
include 'database.php';

// معالجة طلبات الحذف والتعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_history'])) {
        $history_id = $_POST['history_id'];
        $stmt = $conn->prepare("DELETE FROM history WHERE id = ?");
        $stmt->bind_param("i", $history_id);
        $stmt->execute();
        $stmt->close();
        // إعادة توجيه لتحديث الصفحة
        $redirect_url = "log.php";
        if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
            $redirect_url .= "?start_date=" . $_GET['start_date'] . "&end_date=" . $_GET['end_date'];
        } elseif (isset($_GET['date'])) {
            $redirect_url .= "?date=" . $_GET['date'];
        }
        header("Location: " . $redirect_url);
        exit;
    }
}

// تحديد التاريخ المطلوب (اليوم افتراضيًا)
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : $date_filter;
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : $date_filter;

// حساب إجمالي المبيعات للفترة المحددة من جدول history
$total_sales_query = "SELECT SUM(total_price) AS daily_total
                     FROM history
                     WHERE DATE(completed_at) BETWEEN ? AND ?";

$stmt = $conn->prepare($total_sales_query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$total_result = $stmt->get_result()->fetch_assoc();
$daily_total = $total_result['daily_total'] ?: 0;

// حساب إجمالي المبيعات للشهر الحالي
$month = date('m', strtotime($date_filter));
$year = date('Y', strtotime($date_filter));
$monthly_sales_query = "SELECT SUM(total_price) AS monthly_total
                           FROM history
                           WHERE MONTH(completed_at) = ? AND YEAR(completed_at) = ?";

$stmt = $conn->prepare($monthly_sales_query);
$stmt->bind_param("ss", $month, $year);
$stmt->execute();
$monthly_result = $stmt->get_result()->fetch_assoc();
$monthly_total = $monthly_result['monthly_total'] ?: 0;

// حساب إجمالي المبيعات للسنة الحالية
$yearly_sales_query = "SELECT SUM(total_price) AS yearly_total
                          FROM history
                          WHERE YEAR(completed_at) = ?";

$stmt = $conn->prepare($yearly_sales_query);
$stmt->bind_param("s", $year);
$stmt->execute();
$yearly_result = $stmt->get_result()->fetch_assoc();
$yearly_total = $yearly_result['yearly_total'] ?: 0;
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل الطلبات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- <link rel="stylesheet" href="css/admin.css"> -->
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
        padding-bottom: 30px;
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
    h1 {
        text-align: center;
        margin: 20px 0;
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
    
    /* Date Filter */
    .date-filter {
        max-width: 1200px;
        margin: 0 auto 20px;
        background-color: #fff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .date-filter form {
        display: flex;
        gap: 15px;
        align-items: center;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .date-filter label {
        font-weight: 500;
        color: #3a6073;
        margin-left: 5px;
    }
    
    .date-filter input[type="date"],
    .date-filter input[type="number"] {
        padding: 10px 15px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        font-size: 15px;
        transition: all 0.3s ease;
    }
    
    .date-filter input[type="date"]:focus,
    .date-filter input[type="number"]:focus {
        border-color: #4568dc;
        box-shadow: 0 0 0 2px rgba(69, 104, 220, 0.2);
        outline: none;
    }
    
    .date-filter button {
        background-color: #4568dc;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .date-filter button:hover {
        background-color: #3a56b7;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(69, 104, 220, 0.3);
    }
    
    .search-form {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #f0f0f0;
    }
    
    .reset-search {
        color: #e74c3c;
        text-decoration: none;
        margin-left: 10px;
        font-size: 14px;
        transition: all 0.3s ease;
    }
    
    .reset-search:hover {
        color: #c0392b;
        text-decoration: underline;
    }
    
    /* Summary Box */
    .summary-box {
        max-width: 1200px;
        margin: 0 auto 20px;
        background-color: #fff;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .summary-box h2 {
        color: #3a6073;
        margin-bottom: 10px;
        font-size: 1.5rem;
    }
    
    .summary-box .total {
        color: #4568dc;
        font-size: 2rem;
        font-weight: 700;
        margin: 10px 0;
    }
    
    .toggle-summary-btn {
        background-color: #4568dc;
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 14px;
    }
    
    .toggle-summary-btn:hover {
        background-color: #3a56b7;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(69, 104, 220, 0.3);
    }
    
    #monthlySummary, #yearlySummary {
        background-color: #f8faff;
        border-radius: 8px;
        padding: 15px;
        margin-top: 15px;
        border-right: 4px solid #4568dc;
        animation: fadeIn 0.5s ease;
    }
    
    @keyframes fadeIn {
        from {
            opacity: 0;
        }
        to {
            opacity: 1;
        }
    }
    
    /* Orders Table */
    .orders-table {
        max-width: 1200px;
        margin: 0 auto;
        width: 100%;
        border-collapse: collapse;
        background-color: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .orders-table thead {
        background-color: #4568dc;
        color: white;
    }
    
    .orders-table th {
        padding: 15px;
        text-align: right;
        font-weight: 500;
    }
    
    .orders-table td {
        padding: 15px;
        
        vertical-align: top;
    }
    
    .orders-table tr:last-child td {
        border-bottom: none;
    }
    
    .orders-table tbody tr {
        transition: all 0.3s ease;
        border: 1px solid #e0e0e0;
    }
    
    .orders-table tbody tr:hover {
        background-color: #f8faff;
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 5px;
        flex-wrap: wrap;
    }
    
    .btn-print, .btn-edit, .btn-delete {
        padding: 8px 12px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.3s ease;
        font-size: 14px;
    }
    
    .btn-print {
        background-color: #2ecc71;
        color: white;
    }
    
    .btn-print:hover {
        background-color: #27ae60;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(46, 204, 113, 0.3);
    }
    
    .btn-edit {
        background-color: #3498db;
        color: white;
    }
    
    .btn-edit:hover {
        background-color: #2980b9;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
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
    
    /* Edit Modal */
    .edit-modal {
        display: none;
        position: fixed;
        z-index: 1050;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
        align-items: center;
        justify-content: center;
    }
    
    .modal-content {
        background-color: #fff;
        padding: 25px;
        border-radius: 12px;
        width: 80%;
        max-width: 800px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        animation: modalFadeIn 0.3s ease;
        max-height: 90vh;
        overflow-y: auto;
    }
    
    @keyframes modalFadeIn {
        from {
            opacity: 0;
            transform: translateY(-50px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .modal-header h2 {
        color: #3a6073;
        margin: 0;
    }
    
    .close-modal {
        color: #aaa;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        background: none;
        border: none;
        transition: all 0.3s ease;
    }
    
    .close-modal:hover {
        color: #4568dc;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: #3a6073;
    }
    
    .form-group input[type="text"],
    .form-group input[type="number"],
    .form-group textarea {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        font-size: 15px;
        transition: all 0.3s ease;
    }
    
    .form-group input[type="text"]:focus,
    .form-group input[type="number"]:focus,
    .form-group textarea:focus {
        border-color: #4568dc;
        box-shadow: 0 0 0 2px rgba(69, 104, 220, 0.2);
        outline: none;
    }
    
    .form-actions {
        text-align: center;
        margin-top: 20px;
    }
    
    .form-actions button {
        background-color: #4568dc;
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .form-actions button:hover {
        background-color: #3a56b7;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(69, 104, 220, 0.3);
    }
    
    .item-edit-row {
        background-color: #f8faff;
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 10px;
        border-right: 3px solid #4568dc;
    }
    
    /* Responsive Styles */
    @media (max-width: 992px) {
        .modal-content {
            width: 95%;
            padding: 15px;
        }
    }
    
    @media (max-width: 768px) {
        .orders-table {
            display: block;
            overflow-x: auto;
            white-space: nowrap;
        }
        
        .navbar-button {
            padding: 8px 15px;
            font-size: 14px;
            margin: 3px;
        }
        
        h1 {
            font-size: 1.8rem;
        }
        
        .date-filter form {
            flex-direction: column;
            align-items: stretch;
        }
        
        .date-filter input[type="date"],
        .date-filter input[type="number"] {
            width: 100%;
        }
    }
</style>
</head>
<body>
<div class="navbar">
<a href="direct_purchase.php" class="navbar-button"><i class="fas fa-shopping-cart"></i> شراء مباشر</a>
        <a href="admin.php" class="navbar-button "><i class="fas fa-tasks"></i> إدارة الطلبات</a>
        <a href="admin_delivery.php" class="navbar-button  "><i class="fas fa-tasks"></i> إدارة الدلفري</a>
        <a href="manage_items.php" class="navbar-button"><i class="fas fa-utensils"></i> إدارة الأصناف</a>
        <a href="purchase_history.php" class="navbar-button"><i class="fas fa-history"></i> سجل الطلبات</a>
        <a href="log.php" class="navbar-button active-button"><i class="fas fa-clipboard-list"></i> السجل</a>
        <a href="admin_reports.php" class="navbar-button"><i class="fas fa-tachometer-alt"></i> التقارير والإحصائيات</a>
    </div>
    
    <h1>سجل الطلبات</h1>
    
    <div class="date-filter">
        <form method="GET">
            <label for="start_date">من تاريخ:</label>
            <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
            
            <label for="end_date">إلى تاريخ:</label>
            <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
            
            <button type="submit">عرض</button>
        </form>
        
        <div style="margin-top: 15px;">
            <form method="GET" class="search-form">
                <label for="order_id">البحث برقم الطلب:</label>
                <input type="number" id="order_id" name="order_id" placeholder="أدخل رقم الطلب" value="<?php echo isset($_GET['order_id']) ? $_GET['order_id'] : ''; ?>">
                <button type="submit">بحث</button>
                <?php if(isset($_GET['order_id'])): ?>
                    <a href="log.php" class="reset-search">إعادة تعيين البحث</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <div class="summary-box">
        <h2>إجمالي المبيعات من <?php echo date('d/m/Y', strtotime($start_date)); ?> إلى <?php echo date('d/m/Y', strtotime($end_date)); ?></h2>
        <div class="total"><?php echo number_format($daily_total, 2); ?> ₪</div>
        
        <div style="display: flex; justify-content: center; gap: 15px; margin-top: 10px;">
            <button id="toggleMonthly" class="toggle-summary-btn">عرض إجمالي المبيعات الشهرية</button>
            <button id="toggleYearly" class="toggle-summary-btn">عرض إجمالي المبيعات السنوية</button>
        </div>
        
        <div id="monthlySummary" style="display: none; margin-top: 15px;">
            <h3>إجمالي المبيعات الشهري (<?php echo date('m/Y', strtotime($date_filter)); ?>)</h3>
            <div class="total"><?php echo number_format($monthly_total, 2); ?> ₪</div>
        </div>
        
        <div id="yearlySummary" style="display: none; margin-top: 15px;">
            <h3>إجمالي المبيعات السنوي (<?php echo date('Y', strtotime($date_filter)); ?>)</h3>
            <div class="total"><?php echo number_format($yearly_total, 2); ?> ₪</div>
        </div>
    </div>
    
    <table class="orders-table">
        <thead>
            <tr class="tra">
                <th>رقم الطلب</th>
                <th>اسم الزبون</th>
                <th>رقم الطاولة</th>
                <th>العناصر</th>
                <th>الملاحظات</th>
                <th>المجموع</th>
                <th>وقت الطلب</th>
                <th>الإجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // جلب الطلبات المكتملة للفترة المحددة من جدول history
            if (isset($_GET['order_id']) && !empty($_GET['order_id'])) {
                // البحث برقم الطلب
                $orders_query = "SELECT id, order_id, customer_name, table_number, items, notes, 
                               total_price, created_at, completed_at
                               FROM history
                               WHERE order_id = ?
                               ORDER BY order_id ASC";
                
                $stmt = $conn->prepare($orders_query);
                $stmt->bind_param("i", $_GET['order_id']);
            } else {
                // عرض الطلبات حسب التاريخ
                $orders_query = "SELECT id, order_id, customer_name, table_number, items, notes, 
                               total_price, created_at, completed_at
                               FROM history
                               WHERE DATE(completed_at) BETWEEN ? AND ?
                               ORDER BY completed_at DESC, order_id DESC";
                
                $stmt = $conn->prepare($orders_query);
                $stmt->bind_param("ss", $start_date, $end_date);
            }
            
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    echo '<tr>';
                    echo '<td>' . $row['order_id'] . '</td>';
                    echo '<td>' . htmlspecialchars($row['customer_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($row['table_number']) . '</td>';
                    echo '<td>' . str_replace(',', '<br>', $row['items']) . '</td>';
                    echo '<td>' . (empty($row['notes']) ? '-' : htmlspecialchars($row['notes'])) . '</td>';
                    echo '<td>' . number_format($row['total_price'], 2) . ' ₪</td>';
                    echo '<td>' . date('H:i', strtotime($row['created_at'])) . '</td>';
                    echo '<td class="action-buttons">';
                    echo '<button class="btn-print" onclick="printOrder(\'' . htmlspecialchars($row['customer_name'], ENT_QUOTES) . '\', \'' . htmlspecialchars($row['items'], ENT_QUOTES) . '\', ' . $row['total_price'] . ', ' . $row['order_id'] . ')" style="background-color: #2ecc71; color: white; padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">طباعة</button>';
                    echo '<button class="btn-edit" onclick="openEditModal(' . $row['id'] . ', \'' . htmlspecialchars($row['customer_name'], ENT_QUOTES) . '\', \'' . htmlspecialchars($row['table_number'], ENT_QUOTES) . '\', \'' . htmlspecialchars($row['notes'] ?: '', ENT_QUOTES) . '\')">تعديل</button>';
                    echo '<form method="POST" style="display:inline;" onsubmit="return confirm(\'هل أنت متأكد من حذف هذا الطلب؟\')">';
                    echo '<input type="hidden" name="history_id" value="' . $row['id'] . '">';
                    echo '<button type="submit" name="delete_history" class="btn-delete">حذف</button>';
                    echo '</form>';
                    echo '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="8" style="text-align: center;">لا توجد طلبات مكتملة في هذا التاريخ</td></tr>';
            }
            
            // إغلاق الاتصال
            $conn->close();
            ?>
        </tbody>
    </table>
    
    <!-- نافذة تعديل الطلب -->
    <div id="editModal" class="edit-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>تعديل الطلب</h2>
                <button class="close-modal" onclick="closeEditModal()">&times;</button>
            </div>
            <form id="editForm" method="POST" action="update_history.php">
                <input type="hidden" id="history_id" name="history_id">
                <div class="form-group">
                    <label for="customer_name">اسم الزبون:</label>
                    <input type="text" id="customer_name" name="customer_name" required>
                </div>
                <div class="form-group">
                    <label for="table_number">رقم الطاولة:</label>
                    <input type="text" id="table_number" name="table_number" required>
                </div>
                <div class="form-group">
                    <label for="items_container">العناصر:</label>
                    <div id="items_container">
                        <!-- سيتم إضافة العناصر هنا بشكل ديناميكي -->
                    </div>
                    <button type="button" onclick="addNewItem()" class="btn-edit" style="margin-top: 10px;">إضافة عنصر</button>
                </div>
                <div class="form-group">
                    <label for="notes">ملاحظات:</label>
                    <textarea id="notes" name="notes" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>المجموع الكلي:</label>
                    <div id="total_price_display" style="font-weight: bold; font-size: 18px; color: #6c5ce7;"></div>
                </div>
                <input type="hidden" name="date_filter" value="<?php echo $date_filter; ?>">
                <div class="form-actions">
                    <button type="submit" name="update_history">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let itemsData = [];
        
        function openEditModal(id, customerName, tableNumber, notes) {
            document.getElementById('history_id').value = id;
            document.getElementById('customer_name').value = customerName;
            document.getElementById('table_number').value = tableNumber;
            document.getElementById('notes').value = notes;
            
            // جلب العناصر من قاعدة البيانات
            fetch('get_history_items.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    itemsData = data;
                    renderItems();
                    updateTotalPrice();
                })
                .catch(error => console.error('Error:', error));
            
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
            // إعادة تعيين البيانات
            itemsData = [];
            document.getElementById('items_container').innerHTML = '';
        }
        
        function renderItems() {
            const container = document.getElementById('items_container');
            container.innerHTML = '';
            
            itemsData.forEach((item, index) => {
                const itemDiv = document.createElement('div');
                itemDiv.className = 'item-edit-row';
                itemDiv.style.display = 'flex';
                itemDiv.style.marginBottom = '10px';
                itemDiv.style.gap = '10px';
                
                itemDiv.innerHTML = `
                    <input type="text" name="item_name[]" value="${item.name}" placeholder="اسم العنصر" style="flex: 3" required>
                    <input type="number" name="item_quantity[]" value="${item.quantity}" min="1" placeholder="الكمية" style="flex: 1" onchange="updateItemPrice(${index}, this.value)" required>
                    <input type="number" name="item_price[]" value="${item.price}" step="0.01" min="0" placeholder="السعر" style="flex: 1" onchange="updateItemUnitPrice(${index}, this.value)" required>
                    <button type="button" onclick="removeItem(${index})" class="btn-delete" style="flex: 0">×</button>
                `;
                
                container.appendChild(itemDiv);
            });
        }
        
        function addNewItem() {
            itemsData.push({
                name: '',
                quantity: 1,
                price: 0
            });
            renderItems();
            updateTotalPrice();
        }
        
        function removeItem(index) {
            itemsData.splice(index, 1);
            renderItems();
            updateTotalPrice();
        }
        
        function updateItemPrice(index, quantity) {
            itemsData[index].quantity = parseInt(quantity);
            updateTotalPrice();
        }
        
        function updateItemUnitPrice(index, price) {
            itemsData[index].price = parseFloat(price);
            updateTotalPrice();
        }
        
        function updateTotalPrice() {
            let total = 0;
            itemsData.forEach(item => {
                total += item.quantity * item.price;
            });
            
            document.getElementById('total_price_display').textContent = total.toFixed(2) + ' ₪';
            // إضافة حقل مخفي للسعر الإجمالي
            let hiddenInput = document.getElementById('total_price_input');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.id = 'total_price_input';
                hiddenInput.name = 'total_price';
                document.getElementById('editForm').appendChild(hiddenInput);
            }
            hiddenInput.value = total.toFixed(2);
        }
        
        // إغلاق النافذة عند النقر خارجها
        window.onclick = function(event) {
            if (event.target == document.getElementById('editModal')) {
                closeEditModal();
            }
        }
        
        // كود التبديل لإظهار/إخفاء إجمالي المبيعات الشهرية والسنوية
        document.getElementById('toggleMonthly').addEventListener('click', function() {
            const monthlySummary = document.getElementById('monthlySummary');
            const button = document.getElementById('toggleMonthly');
            
            if (monthlySummary.style.display === 'none') {
                monthlySummary.style.display = 'block';
                button.textContent = 'إخفاء إجمالي المبيعات الشهرية';
            } else {
                monthlySummary.style.display = 'none';
                button.textContent = 'عرض إجمالي المبيعات الشهرية';
            }
        });
        
        document.getElementById('toggleYearly').addEventListener('click', function() {
            const yearlySummary = document.getElementById('yearlySummary');
            const button = document.getElementById('toggleYearly');
            
            if (yearlySummary.style.display === 'none') {
                yearlySummary.style.display = 'block';
                button.textContent = 'إخفاء إجمالي المبيعات السنوية';
            } else {
                yearlySummary.style.display = 'none';
                button.textContent = 'عرض إجمالي المبيعات السنوية';
            }
        });
        
        // دالة طباعة الطلب
        function printOrder(customerName, items, totalPrice, orderId) {
            console.log("Print function called", customerName, items, totalPrice, orderId);
            
            // تحويل سلسلة العناصر إلى مصفوفة
            const itemsArray = items.split('<br>');
            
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