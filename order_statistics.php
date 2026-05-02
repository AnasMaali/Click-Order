<?php
include 'database.php';
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// تحديد الفترة الزمنية
$period = isset($_GET['period']) ? $_GET['period'] : 'day';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// تحديد شروط التاريخ بناءً على الفترة المحددة
$date_condition = "";
if ($period === 'custom' && !empty($start_date) && !empty($end_date)) {
    $date_condition = " WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'";
} elseif ($period === 'day') {
    $date_condition = " WHERE DATE(created_at) = CURDATE()";
} elseif ($period === 'month') {
    $date_condition = " WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())";
} elseif ($period === 'year') {
    $date_condition = " WHERE YEAR(created_at) = YEAR(CURDATE())";
} else {
    $date_condition = "";
}

// استعلام لجلب عدد الطلبات
$orders_query = "SELECT COUNT(*) as total_orders FROM orders" . $date_condition;
$orders_result = $conn->query($orders_query);
$orders_count = $orders_result->fetch_assoc()['total_orders'];

// استعلام لجلب إجمالي المبيعات
$sales_query = "SELECT SUM(total_price) as total_sales FROM orders" . $date_condition;
$sales_result = $conn->query($sales_query);
$total_sales = $sales_result->fetch_assoc()['total_sales'] ?: 0;

// استعلام لجلب متوسط قيمة الطلب
$avg_order_query = "SELECT AVG(total_price) as avg_order_value FROM orders" . $date_condition;
$avg_order_result = $conn->query($avg_order_query);
$avg_order_value = $avg_order_result->fetch_assoc()['avg_order_value'] ?: 0;

// استعلام لجلب أكثر المنتجات طلباً
$top_items_query = "SELECT 
    oi.item_name, 
    COUNT(oi.id) as order_count,
    SUM(oi.quantity) as total_quantity,
    SUM(oi.price * oi.quantity) as total_revenue
FROM order_items oi
JOIN orders o ON oi.order_id = o.id" . $date_condition . "
GROUP BY oi.item_name
ORDER BY total_quantity DESC
LIMIT 10";
$top_items_result = $conn->query($top_items_query);

// استعلام لجلب عدد الطلبات اليومية (للأسبوع الحالي)
$daily_orders_query = "SELECT 
    DATE(created_at) as order_date,
    COUNT(*) as order_count,
    SUM(total_price) as daily_sales
FROM orders
WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
GROUP BY DATE(created_at)
ORDER BY order_date DESC";
$daily_orders_result = $conn->query($daily_orders_query);

// استعلام لجلب عدد الطلبات الشهرية (للسنة الحالية)
$monthly_orders_query = "SELECT 
    MONTH(created_at) as order_month,
    YEAR(created_at) as order_year,
    COUNT(*) as order_count,
    SUM(total_price) as monthly_sales
FROM orders
WHERE YEAR(created_at) = YEAR(CURDATE())
GROUP BY MONTH(created_at), YEAR(created_at)
ORDER BY order_year, order_month";
$monthly_orders_result = $conn->query($monthly_orders_query);

// تحويل بيانات الطلبات الشهرية إلى تنسيق JSON للرسم البياني
$monthly_data = [];
$months_ar = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
    7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
];

if ($monthly_orders_result && $monthly_orders_result->num_rows > 0) {
    while ($row = $monthly_orders_result->fetch_assoc()) {
        $monthly_data[] = [
            'month' => $months_ar[$row['order_month']],
            'order_count' => (int)$row['order_count'],
            'total_sales' => (float)$row['monthly_sales']
        ];
    }
} else {
    // إضافة بيانات افتراضية لجميع الأشهر
    for ($i = 1; $i <= 12; $i++) {
        $monthly_data[] = [
            'month' => $months_ar[$i],
            'order_count' => 0,
            'total_sales' => 0
        ];
    }
}
$monthly_data_json = json_encode($monthly_data);

// تحويل بيانات الطلبات اليومية إلى تنسيق JSON للرسم البياني
$daily_data = [];
if ($daily_orders_result && $daily_orders_result->num_rows > 0) {
    while ($row = $daily_orders_result->fetch_assoc()) {
        $date_parts = explode('-', $row['order_date']);
        $formatted_date = $date_parts[2] . '/' . $date_parts[1];
        $daily_data[] = [
            'date' => $formatted_date,
            'order_count' => (int)$row['order_count'],
            'daily_sales' => (float)$row['daily_sales']
        ];
    }
}
$daily_data_json = json_encode($daily_data);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إحصائيات الطلبات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #ff6b6b;
            --secondary-color: #4ecdc4;
            --accent-color: #ffe66d;
            --text-color: #2d3436;
            --light-bg: #f9f9f9;
            --dark-bg: #2d3436;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --info-color: #3498db;
            --border-radius: 8px;
            --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-color);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        h1 {
            color: var(--primary-color);
            font-size: 2rem;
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
        
        .period-selector {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .period-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 30px;
            background-color: #f0f0f0;
            color: var(--text-color);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .period-btn.active {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 4px 8px rgba(255, 107, 107, 0.3);
        }
        
        .date-range {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .date-input {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: 'Tajawal', sans-serif;
        }
        
        .apply-btn {
            padding: 8px 16px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .apply-btn:hover {
            background-color: #ff5252;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 1rem;
        }
        
        .chart-container {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .chart-title {
            font-size: 1.5rem;
            color: var(--text-color);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .table-container {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 20px;
            margin-bottom: 30px;
            overflow-x: auto;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th, .data-table td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        
        .data-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: var(--text-color);
        }
        
        .data-table tr:last-child td {
            border-bottom: none;
        }
        
        .data-table tr:hover {
            background-color: #f8f9fa;
        }
        
        .rank {
            display: inline-block;
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .top-rank {
            background-color: var(--accent-color);
            color: var(--text-color);
        }
        
        .progress-bar {
            height: 8px;
            background-color: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress {
            height: 100%;
            background-color: var(--primary-color);
            border-radius: 4px;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .period-selector {
                flex-direction: column;
                align-items: center;
            }
            
            .date-range {
                flex-direction: column;
            }
            
            .chart-container {
                padding: 15px;
            }
            
            .data-table th, .data-table td {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <a href="direct_purchase.php" class="navbar-button"><i class="fas fa-shopping-cart"></i> شراء مباشر</a>
        <a href="admin.php" class="navbar-button"><i class="fas fa-tasks"></i> إدارة الطلبات</a>
        <a href="admin_delivery.php" class="navbar-button"><i class="fas fa-motorcycle"></i> إدارة الدلفري</a>
        <a href="manage_items.php" class="navbar-button"><i class="fas fa-utensils"></i> إدارة الأصناف</a>
        <a href="purchase_history.php" class="navbar-button"><i class="fas fa-history"></i> سجل الطلبات</a>
        <a href="log.php" class="navbar-button"><i class="fas fa-clipboard-list"></i> السجل</a>
        <a href="admin_reports.php" class="navbar-button"><i class="fas fa-chart-line"></i> التقارير</a>
        <a href="order_statistics.php" class="navbar-button active-button"><i class="fas fa-chart-pie"></i> إحصائيات الطلبات</a>
    </div>
    
    <div class="container">
        <header>
            <h1>إحصائيات الطلبات</h1>
        </header>
        
        <div class="period-selector">
            <a href="?period=day" class="period-btn <?php echo $period === 'day' ? 'active' : ''; ?>">اليوم</a>
            <a href="?period=month" class="period-btn <?php echo $period === 'month' ? 'active' : ''; ?>">الشهر</a>
            <a href="?period=year" class="period-btn <?php echo $period === 'year' ? 'active' : ''; ?>">السنة</a>
            <a href="?period=custom" class="period-btn <?php echo $period === 'custom' ? 'active' : ''; ?>">فترة محددة</a>
        </div>
        
        <?php if ($period === 'custom'): ?>
        <form class="date-range" method="get">
            <input type="hidden" name="period" value="custom">
            <label for="start_date">من:</label>
            <input type="date" id="start_date" name="start_date" class="date-input" value="<?php echo $start_date; ?>">
            <label for="end_date">إلى:</label>
            <input type="date" id="end_date" name="end_date" class="date-input" value="<?php echo $end_date; ?>">
            <button type="submit" class="apply-btn">تطبيق</button>
        </form>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-value"><?php echo number_format($orders_count); ?></div>
                <div class="stat-label">إجمالي الطلبات</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-shekel-sign"></i>
                </div>
                <div class="stat-value"><?php echo number_format($total_sales, 2); ?> ₪</div>
                <div class="stat-label">إجمالي المبيعات</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="stat-value"><?php echo number_format($avg_order_value, 2); ?> ₪</div>
                <div class="stat-label">متوسط قيمة الطلب</div>
            </div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">أكثر المنتجات طلباً</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>الترتيب</th>
                            <th>اسم المنتج</th>
                            <th>عدد الطلبات</th>
                            <th>الكمية المطلوبة</th>
                            <th>الإيرادات</th>
                            <th>نسبة الطلب</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $rank = 1;
                        $max_quantity = 0;
                        
                        // تحديد أعلى كمية للحصول على النسبة المئوية
                        if ($top_items_result->num_rows > 0) {
                            $top_items_result->data_seek(0);
                            $first_row = $top_items_result->fetch_assoc();
                            $max_quantity = $first_row['total_quantity'];
                            $top_items_result->data_seek(0);
                        }
                        
                        while ($item = $top_items_result->fetch_assoc()): 
                            $percentage = $max_quantity > 0 ? ($item['total_quantity'] / $max_quantity) * 100 : 0;
                        ?>
                        <tr>
                            <td>
                                <span class="rank <?php echo ($rank <= 3) ? 'top-rank' : ''; ?>">
                                    <?php echo $rank++; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td><?php echo number_format($item['order_count']); ?></td>
                            <td><?php echo number_format($item['total_quantity']); ?></td>
                            <td><?php echo number_format($item['total_revenue'], 2); ?> ₪</td>
                            <td>
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if ($top_items_result->num_rows === 0): ?>
                        <tr>
                            <td colspan="6" style="text-align: center;">لا توجد بيانات متاحة</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
       
        
     
        
        <div class="chart-container">
            <h2 class="chart-title">تفاصيل الطلبات اليومية</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>التاريخ</th>
                            <th>عدد الطلبات</th>
                            <th>إجمالي المبيعات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $daily_orders_result->data_seek(0);
                        while ($day = $daily_orders_result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($day['order_date'])); ?></td>
                            <td><?php echo number_format($day['order_count']); ?></td>
                            <td><?php echo number_format($day['daily_sales'], 2); ?> ₪</td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if ($daily_orders_result->num_rows === 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: center;">لا توجد بيانات متاحة</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">تفاصيل الطلبات الشهرية</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>الشهر</th>
                            <th>عدد الطلبات</th>
                            <th>إجمالي المبيعات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $monthly_orders_result->data_seek(0);
                        while ($month = $monthly_orders_result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo $months_ar[$month['order_month']] . ' ' . $month['order_year']; ?></td>
                            <td><?php echo number_format($month['order_count']); ?></td>
                            <td><?php echo number_format($month['monthly_sales'], 2); ?> ₪</td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if ($monthly_orders_result->num_rows === 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: center;">لا توجد بيانات متاحة</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</body>
</html>