<?php
include 'database.php';
session_start();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'غير مصرح']);
    exit;
}

// التحقق من وجود معرف الطلب
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'معرف الطلب غير صالح']);
    exit;
}

$order_id = (int)$_GET['order_id'];

// التحقق من وجود الطلب
$check_query = "SELECT id FROM delivery_orders WHERE id = ?";
$stmt = $conn->prepare($check_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'الطلب غير موجود']);
    exit;
}

// جلب سجل الحالة
$history_query = "SELECT status, notes, created_at FROM delivery_status_history WHERE order_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($history_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    $row['created_at'] = date('Y-m-d H:i:s', strtotime($row['created_at']));
    $history[] = $row;
}

echo json_encode(['success' => true, 'history' => $history]);
?>