<?php
// معلومات الاتصال بقاعدة البيانات
$servername = "localhost";
$username = "root"; // استبدل بإسم المستخدم الخاص بك
$password = ""; // استبدل بكلمة المرور الخاصة بك

// إنشاء اتصال
$conn = new mysqli($servername, $username, $password);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

// إنشاء قاعدة البيانات
$sql = "CREATE DATABASE IF NOT EXISTS سجل";
if ($conn->query($sql) === TRUE) {
    echo "تم إنشاء قاعدة البيانات بنجاح<br>";
} else {
    echo "خطأ في إنشاء قاعدة البيانات: " . $conn->error . "<br>";
}

// اختيار قاعدة البيانات
$conn->select_db("سجل");

// إنشاء جدول الطلبات
$sql = "CREATE TABLE IF NOT EXISTS orders (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    table_number VARCHAR(50) NOT NULL,
    notes TEXT,
    status VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === TRUE) {
    echo "تم إنشاء جدول الطلبات بنجاح<br>";
} else {
    echo "خطأ في إنشاء جدول الطلبات: " . $conn->error . "<br>";
}

// إنشاء جدول عناصر الطلبات
$sql = "CREATE TABLE IF NOT EXISTS order_items (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    quantity INT(11) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
)";

if ($conn->query($sql) === TRUE) {
    echo "تم إنشاء جدول عناصر الطلبات بنجاح<br>";
} else {
    echo "خطأ في إنشاء جدول عناصر الطلبات: " . $conn->error . "<br>";
}

// إنشاء جدول السجل
$sql = "CREATE TABLE IF NOT EXISTS log (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    order_id INT(11) NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    table_number VARCHAR(50) NOT NULL,
    items TEXT NOT NULL,
    total_items INT(11) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "تم إنشاء جدول السجل بنجاح<br>";
} else {
    echo "خطأ في إنشاء جدول السجل: " . $conn->error . "<br>";
}

// إغلاق الاتصال
$conn->close();
echo "تم إنشاء قاعدة البيانات والجداول بنجاح!";
?>