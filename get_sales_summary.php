<?php
include 'database.php';

header('Content-Type: application/json');

if (!isset($_GET['type'])) {
    echo json_encode(['error' => 'No summary type specified']);
    exit;
}

$type = $_GET['type'];

if ($type === 'monthly' && isset($_GET['month']) && isset($_GET['year'])) {
    $month = (int)$_GET['month'];
    $year = (int)$_GET['year'];
    
    // Get first and last day of the month
    $start_date = sprintf('%04d-%02d-01', $year, $month);
    $end_date = date('Y-m-t', strtotime($start_date)) . ' 23:59:59';
    
    $sql = "SELECT SUM(total_price) as total FROM direct WHERE created_at BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    echo json_encode(['total' => $result['total'] ?: 0]);
    
} elseif ($type === 'yearly' && isset($_GET['year'])) {
    $year = (int)$_GET['year'];
    
    // Get first and last day of the year
    $start_date = sprintf('%04d-01-01', $year);
    $end_date = sprintf('%04d-12-31 23:59:59', $year);
    
    $sql = "SELECT SUM(total_price) as total FROM direct WHERE created_at BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    echo json_encode(['total' => $result['total'] ?: 0]);
    
} else {
    echo json_encode(['error' => 'Invalid parameters']);
}
?>