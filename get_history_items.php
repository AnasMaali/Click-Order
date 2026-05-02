<?php
include 'database.php';

if (isset($_GET['id'])) {
    $history_id = $_GET['id'];
    
    // جلب بيانات الطلب من جدول history
    $stmt = $conn->prepare("SELECT items FROM history WHERE id = ?");
    $stmt->bind_param("i", $history_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $items_string = $row['items'];
        $items_array = explode(',', $items_string);
        $parsed_items = [];
        
        foreach ($items_array as $item_str) {
            // تحليل النص مثل "اسم العنصر (2) - 15.00 ₪"
            if (preg_match('/(.+) \((\d+)\) - (\d+\.?\d*) ₪/', $item_str, $matches)) {
                $parsed_items[] = [
                    'name' => trim($matches[1]),
                    'quantity' => intval($matches[2]),
                    'price' => floatval($matches[3])
                ];
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode($parsed_items);
    } else {
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'لم يتم العثور على الطلب']);
    }
    
    $stmt->close();
    $conn->close();
} else {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'معرف الطلب مطلوب']);
}
?>