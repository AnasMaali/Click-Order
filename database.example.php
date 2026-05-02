<?php
// ============================================
// Click & Order - إعدادات قاعدة البيانات
// ============================================
// انسخ هذا الملف إلى database.php
// وعدّل القيم حسب بيئتك
// لا ترفع database.php على GitHub!
// ============================================

$servername = "localhost";
$username   = "root";            // اسم مستخدم قاعدة البيانات
$password   = "";                // كلمة مرور قاعدة البيانات
$database   = "menu";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
