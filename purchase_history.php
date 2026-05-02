<?php
include 'database.php';

// Set default date range to current day instead of current month
$today = date('Y-m-d');

// Use today's date as default if no dates are specified
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : $today;
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : $today;

// Add time to end_date to include the entire day
$end_date_with_time = $end_date . ' 23:59:59';

// Fetch orders from direct table
$sql = "SELECT d.id, d.customer_name, d.created_at as purchase_date, d.total_price as total_amount, 
               d.notes, d.total_items
        FROM direct d
        WHERE d.created_at BETWEEN ? AND ? 
        ORDER BY d.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start_date, $end_date_with_time);
$stmt->execute();
$result = $stmt->get_result();
$purchase_history = $result->fetch_all(MYSQLI_ASSOC);

// Calculate summary statistics
$total_sales = 0;
$total_items = 0;

foreach ($purchase_history as $key => $purchase) {
    $total_sales += $purchase['total_amount'];
    $total_items += $purchase['total_items'];
    
    // Fetch items for each order
    $items_sql = "SELECT item_name, quantity, price, total 
                 FROM direct_items 
                 WHERE order_id = ?";
    $items_stmt = $conn->prepare($items_sql);
    $items_stmt->bind_param("i", $purchase['id']);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    $purchase_history[$key]['items'] = $items_result->fetch_all(MYSQLI_ASSOC);
    $items_stmt->close();
}

if (isset($_POST['delete_order']) && isset($_POST['order_id'])) {
    $order_id = (int)$_POST['order_id'];
    
    try {
        $conn->begin_transaction();
        
        // First delete items from direct_items table
        $delete_items_sql = "DELETE FROM direct_items WHERE order_id = ?";
        $delete_items_stmt = $conn->prepare($delete_items_sql);
        $delete_items_stmt->bind_param("i", $order_id);
        $delete_items_stmt->execute();
        $delete_items_stmt->close();
        
        // Then delete the order from direct table
        $delete_order_sql = "DELETE FROM direct WHERE id = ?";
        $delete_order_stmt = $conn->prepare($delete_order_sql);
        $delete_order_stmt->bind_param("i", $order_id);
        $delete_order_stmt->execute();
        $delete_order_stmt->close();
        
        $conn->commit();
        
        // Redirect to refresh the page
        header("Location: purchase_history.php?start_date=$start_date&end_date=$end_date&deleted=1");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "حدث خطأ أثناء حذف الطلب: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل الشراء</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Tajawal', sans-serif;
    }
    html {
    overflow-y: scroll;
    scroll-behavior: smooth;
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
    
    /* Container */
    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 15px;
    }
    
    /* Filter Section */
    .filter-section {
        background-color: #fff;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .filter-section form {
        display: flex;
        gap: 15px;
        align-items: center;
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .filter-section label {
        font-weight: 500;
        color: #3a6073;
        margin-left: 5px;
    }
    
    .filter-section input[type="date"] {
        padding: 10px 15px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        font-size: 15px;
        transition: all 0.3s ease;
    }
    
    .filter-section input[type="date"]:focus {
        border-color: #4568dc;
        box-shadow: 0 0 0 2px rgba(69, 104, 220, 0.2);
        outline: none;
    }
    
    .filter-button {
        background-color: #4568dc;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .filter-button:hover {
        background-color: #3a56b7;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(69, 104, 220, 0.3);
    }
    
    /* Summary Section */
    .summary-section {
        display: flex;
        gap: 20px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }
    
    .summary-box {
        background-color: #fff;
        border-radius: 12px;
        padding: 20px;
        flex: 1;
        min-width: 200px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
        text-align: center;
    }
    
    .summary-box:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    
    .summary-box h3 {
        color: #3a6073;
        margin-bottom: 10px;
        font-size: 1.2rem;
    }
    
    .summary-box p {
        color: #4568dc;
        font-size: 1.8rem;
        font-weight: 700;
    }
    
    /* Purchase Table */
    .purchase-table {
        width: 100%;
        border-collapse: collapse;
        background-color: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        margin-bottom: 30px;
    }
    
    .purchase-table thead {
        background-color: #4568dc;
        color: white;
    }
    
    .purchase-table th {
        padding: 15px;
        text-align: right;
        font-weight: 500;
    }
    
    .purchase-table td {
        padding: 15px;
        border-bottom: 1px solid #f0f0f0;
        vertical-align: top;
    }
    
    .purchase-table tr:last-child td {
        border-bottom: none;
    }
    
    .purchase-table tbody tr {
        transition: all 0.3s ease;
    }
    
    .purchase-table tbody tr:hover {
        background-color: #f8faff;
    }
    
    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 10px;
    }
    
    .action-btn {
        padding: 8px 15px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.3s ease;
        font-size: 14px;
    }
    
    .edit-btn {
        background-color: #3498db;
        color: white;
    }
    
    .edit-btn:hover {
        background-color: #2980b9;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
    }
    
    .delete-btn {
        background-color: #e74c3c;
        color: white;
    }
    
    .delete-btn:hover {
        background-color: #c0392b;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(231, 76, 60, 0.3);
    }
    
    .save-btn {
        background-color: #2ecc71;
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.3s ease;
        margin-top: 15px;
    }
    
    .save-btn:hover {
        background-color: #27ae60;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(46, 204, 113, 0.3);
    }
    
    /* Modal Styles */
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
        backdrop-filter: blur(5px);
    }
    
    .modal-content {
        background-color: #fff;
        margin: 50px auto;
        padding: 25px;
        border-radius: 12px;
        width: 80%;
        max-width: 800px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        animation: modalFadeIn 0.3s ease;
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
    
    .close {
        color: #aaa;
        float: left;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .close:hover {
        color: #4568dc;
    }
    
    .modal h2 {
        color: #3a6073;
        margin-bottom: 20px;
        text-align: center;
        padding-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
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
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        font-size: 15px;
        transition: all 0.3s ease;
    }
    
    .form-control:focus {
        border-color: #4568dc;
        box-shadow: 0 0 0 2px rgba(69, 104, 220, 0.2);
        outline: none;
    }
    
    /* Item Row Styles */
    .item-row {
        display: flex;
        gap: 10px;
        margin-bottom: 10px;
        align-items: center;
    }
    
    /* Responsive Styles */
    @media (max-width: 992px) {
        .summary-section {
            flex-direction: column;
        }
        
        .summary-box {
            width: 100%;
        }
        
        .modal-content {
            width: 95%;
            padding: 15px;
        }
    }
    
    @media (max-width: 768px) {
        .purchase-table {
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
    }
    
    /* Toggle Buttons */
    #toggleMonthly, #toggleYearly {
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
    
    #toggleMonthly:hover, #toggleYearly:hover {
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
</style>
</head>
<body>
    <div class="navbar">
    <a href="direct_purchase.php" class="navbar-button"><i class="fas fa-shopping-cart"></i> شراء مباشر</a>
        <a href="admin.php" class="navbar-button "><i class="fas fa-tasks"></i> إدارة الطلبات</a>
        <a href="admin_delivery.php" class="navbar-button  "><i class="fas fa-tasks"></i> إدارة الدلفري</a>
        <a href="manage_items.php" class="navbar-button"><i class="fas fa-utensils"></i> إدارة الأصناف</a>
        <a href="purchase_history.php" class="navbar-button active-button"><i class="fas fa-history"></i> سجل الطلبات</a>
        <a href="log.php" class="navbar-button"><i class="fas fa-clipboard-list"></i> السجل</a>
        <a href="admin_reports.php" class="navbar-button"><i class="fas fa-tachometer-alt"></i> التقارير والإحصائيات</a>
    </div>
    <h1>سجل الشراء</h1>
    <div class="container">
        <div class="filter-section">
            <form method="GET" action="" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <div>
                    <label for="start_date">من تاريخ:</label>
                    <input class=".date-filter input" type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div>
                    <label for="end_date">إلى تاريخ:</label>
                    <input class=".date-filter input" type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <button type="submit" class="filter-button">تصفية</button>
            </form>
        </div>

        <div class="summary-section">
            <div class="summary-box" style="width: 100%; text-align: center;">
                <h3>إجمالي المبيعات من <?php echo date('d/m/Y', strtotime($start_date)); ?> إلى <?php echo date('d/m/Y', strtotime($end_date)); ?></h3>
                <p><?php echo number_format($total_sales, 2); ?> ₪</p>
                
                <div style="display: flex; justify-content: center; gap: 15px; margin-top: 15px;">
                    <button id="toggleMonthly" class="filter-button">عرض إجمالي المبيعات الشهرية</button>
                    <button id="toggleYearly" class="filter-button">عرض إجمالي المبيعات السنوية</button>
                </div>
                
                <div id="monthlySummary" style="display: none; margin-top: 15px;">
                    <h3>إجمالي المبيعات الشهرية (<?php echo date('m/Y', strtotime($start_date)); ?>)</h3>
                    <p id="monthlyTotal">جاري التحميل...</p>
                </div>
                
                <div id="yearlySummary" style="display: none; margin-top: 15px;">
                    <h3>إجمالي المبيعات السنوية (<?php echo date('Y', strtotime($start_date)); ?>)</h3>
                    <p id="yearlyTotal">جاري التحميل...</p>
                </div>
            </div>
            
            <div class="summary-box">
                <h3>عدد الطلبات</h3>
                <p><?php echo count($purchase_history); ?></p>
            </div>
            <div class="summary-box">
                <h3>عدد المنتجات</h3>
                <p><?php echo $total_items; ?></p>
            </div>
        </div>

        <table class="purchase-table">
            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>اسم الزبون</th>
                    <th>المنتجات</th>
                    <th>المجموع</th>
                    <th>ملاحظات</th>
                    <th>إجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($purchase_history) > 0): ?>
                    <?php foreach ($purchase_history as $purchase): ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i', strtotime($purchase['purchase_date'])); ?></td>
                        <td><?php echo htmlspecialchars($purchase['customer_name']); ?></td>
                        <td>
                            <?php 
                            if (!empty($purchase['items'])) {
                                foreach ($purchase['items'] as $item) {
                                    echo htmlspecialchars($item['item_name']) . ' - ' . 
                                         $item['quantity'] . ' × ' . 
                                         number_format($item['price'], 2) . ' = ' . 
                                         '₪ ' . number_format($item['total'], 2) . '<br>';
                                }
                            } else {
                                echo 'لا توجد منتجات';
                            }
                            ?>
                        </td>
                        <td><?php echo number_format($purchase['total_amount'], 2); ?> ₪</td>
                        <td><?php echo htmlspecialchars($purchase['notes']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="action-btn edit-btn" onclick="openEditModal(<?php echo $purchase['id']; ?>)">تعديل</button>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا الطلب؟');">
                                    <input type="hidden" name="order_id" value="<?php echo $purchase['id']; ?>">
                                    <button type="submit" name="delete_order" class="action-btn delete-btn">حذف</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">لا توجد بيانات في سجل الشراء للفترة المحددة</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>


<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeEditModal()">&times;</span>
        <h2>تعديل الطلب</h2>
        <!-- In the edit form, add these hidden fields -->
        <form id="editForm" method="POST" action="update_order.php">
            <input type="hidden" id="edit_order_id" name="order_id">
            <input type="hidden" name="start_date" value="<?php echo $start_date; ?>">
            <input type="hidden" name="end_date" value="<?php echo $end_date; ?>">
            
            <div class="form-group">
                <label for="customer_name">اسم الزبون:</label>
                <input type="text" id="customer_name" name="customer_name" class="form-control">
            </div>
            
            <div class="form-group">
                <label for="notes">ملاحظات:</label>
                <textarea id="notes" name="notes" class="form-control" rows="3"></textarea>
            </div>
            
            <div class="form-group">
                <label>المنتجات:</label>
                <div id="items_container"></div>
                <button type="button" onclick="addItemRow()" class="action-btn edit-btn" style="margin-top: 10px;">إضافة منتج</button>
            </div>
            
            <div class="form-group">
                <label>المجموع الكلي:</label>
                <div id="total_price" style="font-size: 18px; font-weight: bold;"></div>
            </div>
            
            <button type="submit" class="save-btn">حفظ التغييرات</button>
        </form>
    </div>
</div>

<script>
    // Global variables to store order data
    let currentOrderId = 0;
    let orderItems = [];
    
    // Function to open edit modal
    function openEditModal(orderId) {
        currentOrderId = orderId;
        document.getElementById('edit_order_id').value = orderId;
        
        // Fetch order data
        fetch('get_order_data.php?id=' + orderId)
            .then(response => response.json())
            .then(data => {
                // Fill form with order data
                document.getElementById('customer_name').value = data.order.customer_name;
                document.getElementById('notes').value = data.order.notes;
                
                // Store items
                orderItems = data.items;
                
                // Render items
                renderItems();
                
                // Calculate total
                calculateTotal();
                
                // Show modal
                document.getElementById('editModal').style.display = 'block';
            })
            .catch(error => {
                console.error('Error fetching order data:', error);
                alert('حدث خطأ أثناء جلب بيانات الطلب');
            });
    }
    
    // Function to close edit modal
    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
        // Reset form
        document.getElementById('editForm').reset();
        document.getElementById('items_container').innerHTML = '';
        orderItems = [];
    }
    
    // Function to render items
    function renderItems() {
        const container = document.getElementById('items_container');
        container.innerHTML = '';
        
        orderItems.forEach((item, index) => {
            addItemRow(item, index);
        });
    }
    
    // Function to add item row
    function addItemRow(item = null, index = null) {
        const container = document.getElementById('items_container');
        const newIndex = index !== null ? index : orderItems.length;
        
        if (item === null) {
            // Add new empty item
            orderItems.push({
                item_name: '',
                quantity: 1,
                price: 0
            });
        }
        
        const row = document.createElement('div');
        row.className = 'item-row';
        row.innerHTML = `
            <input type="text" name="item_name[]" class="form-control" placeholder="اسم المنتج" value="${item ? item.item_name : ''}" style="flex: 3" required>
            <input type="number" name="quantity[]" class="form-control" placeholder="الكمية" value="${item ? item.quantity : 1}" min="1" style="flex: 1" onchange="updateQuantity(${newIndex}, this.value)" required>
            <input type="number" name="price[]" class="form-control" placeholder="السعر" value="${item ? item.price : 0}" step="0.01" min="0" style="flex: 1" onchange="updatePrice(${newIndex}, this.value)" required>
            <span style="flex: 1; text-align: center;">${item ? (item.quantity * item.price).toFixed(2) : '0.00'} ₪</span>
            <button type="button" class="action-btn delete-btn" onclick="removeItem(${newIndex})">×</button>
        `;
        
        container.appendChild(row);
    }
    
    // Function to update quantity
    function updateQuantity(index, value) {
        orderItems[index].quantity = parseInt(value);
        calculateTotal();
        renderItems();
    }
    
    // Function to update price
    function updatePrice(index, value) {
        orderItems[index].price = parseFloat(value);
        calculateTotal();
        renderItems();
    }
    
    // Function to remove item
    function removeItem(index) {
        orderItems.splice(index, 1);
        calculateTotal();
        renderItems();
    }
    
    // Function to calculate total
    function calculateTotal() {
        let total = 0;
        orderItems.forEach(item => {
            total += item.quantity * item.price;
        });
        
        document.getElementById('total_price').textContent = total.toFixed(2) + ' ₪';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target == modal) {
            closeEditModal();
        }
    }
</script>

<script>
    // Existing script code...
    
    // Add these functions for the summary toggles
    document.getElementById('toggleMonthly').addEventListener('click', function() {
        const monthlySummary = document.getElementById('monthlySummary');
        const button = document.getElementById('toggleMonthly');
        
        if (monthlySummary.style.display === 'none') {
            monthlySummary.style.display = 'block';
            button.textContent = 'إخفاء إجمالي المبيعات الشهرية';
            
            // Get the month and year from the start date
            const date = new Date('<?php echo $start_date; ?>');
            const month = date.getMonth() + 1; // JavaScript months are 0-indexed
            const year = date.getFullYear();
            
            // Fetch monthly total
            fetch(`get_sales_summary.php?type=monthly&month=${month}&year=${year}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('monthlyTotal').textContent = 
                        parseFloat(data.total).toFixed(2) + ' ₪';
                })
                .catch(error => {
                    console.error('Error fetching monthly total:', error);
                    document.getElementById('monthlyTotal').textContent = 'حدث خطأ';
                });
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
            
            // Get the year from the start date
            const date = new Date('<?php echo $start_date; ?>');
            const year = date.getFullYear();
            
            // Fetch yearly total
            fetch(`get_sales_summary.php?type=yearly&year=${year}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('yearlyTotal').textContent = 
                        parseFloat(data.total).toFixed(2) + ' ₪';
                })
                .catch(error => {
                    console.error('Error fetching yearly total:', error);
                    document.getElementById('yearlyTotal').textContent = 'حدث خطأ';
                });
        } else {
            yearlySummary.style.display = 'none';
            button.textContent = 'عرض إجمالي المبيعات السنوية';
        }
    });
</script>
