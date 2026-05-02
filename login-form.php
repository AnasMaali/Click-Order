<?php
session_start();
require "database.php"; // استدعاء ملف الاتصال بقاعدة البيانات

$error = ""; // لتخزين أي رسالة خطأ

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // التحقق من وجود البيانات في الفورم
    if (isset($_POST["email"]) && isset($_POST["password"])) {
        $email = $_POST["email"];
        $password = $_POST["password"];

        // البحث عن الأدمن في قاعدة البيانات
        $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();

        // التحقق من صحة البيانات
        if ($admin && $password === $admin["password_hash"]) {
 
            // تخزين بيانات الجلسة
            $_SESSION["admin_id"] = $admin["id"];
            $_SESSION["username"] = $admin["username"];
            header("Location: admin.php"); // تحويل إلى لوحة التحكم
            exit;
        } else {
            $error = "البريد الإلكتروني أو كلمة المرور غير صحيحة!";
        }
    } else {
        $error = "من فضلك أدخل البريد الإلكتروني وكلمة المرور!";
    }
    if ($admin) {
        echo "الموجود في قاعدة البيانات: " . $admin["password_hash"] . "<br>";
        echo "المُدخل: " . $password . "<br>";
        if (password_verify($password, $admin["password_hash"])) {
            echo "كلمة المرور متطابقة!";
        } else {
            echo "كلمة المرور غير صحيحة!";
        }
        exit;
    }
}



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="./css/login-form.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body class="bd">
     
<!-- From Uiverse.io by Pinparker --> 
 <main class="amer">
<form class="form"  method="POST" action="login-form.php">
  <div class="form-title"><span>sign in to your</span></div>
  <div class="title-2"><span>SPACE</span></div>
  <div class="input-container">
  
  <input type="email" id="email" name="email" placeholder="Email" required>
    <span> </span>
  </div>

  <section class="bg-stars">
    <span class="star"></span>
    <span class="star"></span>
    <span class="star"></span>
    <span class="star"></span>
  </section>

  <div class="input-container">
  <input type="password" id="password" name="password" placeholder="Password" required>
  </div>
  <button class="submit" type="submit">
    <span class="sign-text">Sign in</span>
  </button>
</form>
</main>

</body>
</html>


