<?php
include 'database.php';
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// استعلام لجلب إحصائيات الطلبات
$orders_stats_query = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_orders,
    SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing_orders,
    SUM(CASE WHEN status = 'out_for_delivery' THEN 1 ELSE 0 END) as out_for_delivery_orders,
    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders
FROM delivery_orders";
$orders_stats_result = $conn->query($orders_stats_query);
$orders_stats = $orders_stats_result->fetch_assoc();

// استعلام لجلب إحصائيات المبيعات الشهرية
$current_year = date('Y');
$monthly_sales_query = "SELECT 
    MONTH(created_at) as month,
    COUNT(*) as order_count,
    SUM(total_price) as total_sales
FROM delivery_orders
WHERE status = 'delivered' AND YEAR(created_at) = $current_year
GROUP BY MONTH(created_at)
ORDER BY month";
$monthly_sales_result = $conn->query($monthly_sales_query);

// استعلام لجلب أكثر المنتجات مبيعاً
$top_products_query = "SELECT 
    item_name,
    SUM(quantity) as total_quantity
FROM delivery_order_items
JOIN delivery_orders ON delivery_order_items.order_id = delivery_orders.id
WHERE delivery_orders.status = 'delivered'
GROUP BY item_name
ORDER BY total_quantity DESC
LIMIT 10";
$top_products_result = $conn->query($top_products_query);

// تحويل بيانات المبيعات الشهرية إلى تنسيق JSON للرسم البياني
$monthly_data = [];
$months_ar = [
    1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو',
    7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'
];

// إذا لم تكن هناك بيانات، إضافة بيانات افتراضية لعرض الرسم البياني بشكل صحيح
if ($monthly_sales_result && $monthly_sales_result->num_rows > 0) {
    while ($row = $monthly_sales_result->fetch_assoc()) {
        $monthly_data[] = [
            'month' => $months_ar[$row['month']],
            'order_count' => (int)$row['order_count'],
            'total_sales' => (float)$row['total_sales']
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
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التقارير والإحصائيات</title>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        
        .admin-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-secondary {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .table-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 30px;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: right;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: var(--light-bg);
            font-weight: 700;
        }
        
        tr:hover {
            background-color: #f5f5f5;
        }
        
        .progress-bar {
            height: 10px;
            background-color: #eee;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress {
            height: 100%;
            background-color: var(--primary-color);
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .admin-actions {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>التقارير والإحصائيات</h1>
            <div class="admin-actions">
                <a href="admin_dashboard.php" class="btn btn-secondary">العودة للوحة التحكم</a>
                <a href="admin_logout.php" class="btn btn-danger">تسجيل الخروج</a>
            </div>
        </header>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $orders_stats['total_orders']; ?></div>
                <div class="stat-label">إجمالي الطلبات</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $orders_stats['delivered_orders']; ?></div>
                <div class="stat-label">الطلبات المكتملة</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $orders_stats['pending_orders'] + $orders_stats['approved_orders'] + $orders_stats['preparing_orders'] + $orders_stats['out_for_delivery_orders']; ?></div>
                <div class="stat-label">الطلبات النشطة</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-value"><?php echo $orders_stats['cancelled_orders']; ?></div>
                <div class="stat-label">الطلبات الملغاة</div>
            </div>
        </div>
        
        <div class="table-container">
            <h2 class="chart-title">أكثر المنتجات مبيعاً</h2>
            <table>
                <thead>
                    <tr>
                        <th>المنتج</th>
                        <th>الكمية المباعة</th>
                        <th>النسبة</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_quantity = 0;
                    $top_products = [];
                    
                    if ($top_products_result) {
                        while ($product = $top_products_result->fetch_assoc()) {
                            $top_products[] = $product;
                            $total_quantity += $product['total_quantity'];
                        }
                        
                        foreach ($top_products as $product) {
                            $percentage = ($total_quantity > 0) ? ($product['total_quantity'] / $total_quantity) * 100 : 0;
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($product['item_name']) . '</td>';
                            echo '<td>' . $product['total_quantity'] . '</td>';
                            echo '<td>';
                            echo '<div>' . number_format($percentage, 1) . '%</div>';
                            echo '<div class="progress-bar"><div class="progress" style="width: ' . $percentage . '%"></div></div>';
                            echo '</td>';
                            echo '</tr>';
                        }
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // رسم بياني للمبيعات الشهرية
        const monthlySalesData = <?php echo $monthly_data_json; ?>;
        
        const ctx = document.getElementById('monthlySalesChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: monthlySalesData.map(item => item.month),
                datasets: [
                    {
                        label: 'عدد الطلبات',
                        data: monthlySalesData.map(item => item.order_count),
                        backgroundColor: 'rgba(78, 205, 196, 0.7)',
                        borderColor: 'rgba(78, 205, 196, 1)',
                        borderWidth: 1,
                        yAxisID: 'y'
                    },
                    {
                        label: 'إجمالي المبيعات (₪)',
                        data: monthlySalesData.map(item => item.total_sales),
                        backgroundColor: 'rgba(255, 107, 107, 0.7)',
                        borderColor: 'rgba(255, 107, 107, 1)',
                        borderWidth: 1,
                        type: 'line',
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'عدد الطلبات'
                        }
                    },
                    y1: {
                        beginAtZero: true,
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: {
                            drawOnChartArea: false,
                        },
                        title: {
                            display: true,
                            text: 'إجمالي المبيعات (₪)'
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>