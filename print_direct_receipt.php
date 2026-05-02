<?php
include 'database.php';

if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    echo "رقم الطلب غير صحيح";
    exit;
}

$order_id = (int)$_GET['order_id'];

// جلب معلومات الطلب المباشر
$order_query = "SELECT d.*, h.created_at 
               FROM direct d 
               LEFT JOIN history h ON d.id = h.order_id AND h.source = 'direct'
               WHERE d.id = ?";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    echo "لم يتم العثور على الطلب";
    exit;
}

$order = $order_result->fetch_assoc();

// جلب عناصر الطلب
$items_query = "SELECT * FROM direct_items WHERE order_id = ? ORDER BY id ASC";
$stmt = $conn->prepare($items_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();

$items = [];
while ($item = $items_result->fetch_assoc()) {
    $items[] = $item;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إيصال الطلب المباشر #<?php echo $order_id; ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            font-size: 14px;
        }
        .receipt {
            max-width: 300px;
            margin: 0 auto;
            text-align: center;
        }
        .receipt-header {
            margin-bottom: 20px;
        }
        .receipt-header h2 {
            margin: 5px 0;
        }
        .receipt-items {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        .receipt-items th, .receipt-items td {
            padding: 8px 5px;
            text-align: right;
            border-bottom: 1px dashed #ccc;
        }
        .receipt-items th {
            font-weight: bold;
        }
        .receipt-total {
            margin-top: 15px;
            font-weight: bold;
            font-size: 16px;
            text-align: left;
        }
        .receipt-footer {
            margin-top: 20px;
            font-size: 12px;
            text-align: center;
        }
        @media print {
            @page {
                margin: 0;
                size: 80mm 297mm;
            }
            body {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="receipt-header">
            <h2>إيصال طلب مباشر</h2>
            <p>رقم الطلب: <?php echo $order_id; ?></p>
            <p>التاريخ: <?php echo date('Y-m-d H:i', strtotime($order['created_at'] ?? date('Y-m-d H:i:s'))); ?></p>
            <?php if (!empty($order['customer_name'])): ?>
            <p>اسم الزبون: <?php echo htmlspecialchars($order['customer_name']); ?></p>
            <?php endif; ?>
        </div>
        
        <table class="receipt-items">
            <thead>
                <tr>
                    <th>الصنف</th>
                    <th>الكمية</th>
                    <th>السعر</th>
                    <th>المجموع</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo number_format($item['price'], 2); ?> ₪</td>
                    <td><?php echo number_format($item['total'], 2); ?> ₪</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="receipt-total">
            المجموع الكلي: <?php echo number_format($order['total_price'], 2); ?> ₪
        </div>
        
        <?php if (!empty($order['notes'])): ?>
        <div style="margin-top: 15px; text-align: right;">
            <strong>ملاحظات:</strong> <?php echo htmlspecialchars($order['notes']); ?>
        </div>
        <?php endif; ?>
        
        <div class="receipt-footer">
            <p>شكراً لزيارتكم</p>
        </div>
    </div>
</body>
</html>