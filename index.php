<?php
session_start();
require "database.php"; // استدعاء ملف الاتصال بقاعدة البيانات

// التحقق من وجود معلمة table في الرابط (من QR code)
if (isset($_GET['table'])) {
    $_SESSION['table_number'] = (int)$_GET['table'];
}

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
<html lang="ar">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Click&Order</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/landing-page.css" />
    <style>
      /* About Us Button Styles */
      .about-us-container {
        text-align: center;
        margin: 20px 0;
      }
      
      .about-btn {
        background-color: #37435f;
        color: white;
        
        border: none;
        border-radius: 5px;
        font-size: 14px;
        cursor: pointer;
        font-family: 'Cairo', sans-serif;
        transition: background-color 0.3s;
      }
      
      .about-btn:hover {
        background-color: #9cbaff;
      }
      
      /* Modal Styles */
      .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.4);
      }
      
      .modal-content {
        background-color: #566399;
    margin: 20% auto;
    padding: 30px;
    border: 1px solid #888;
    width: 80%;
    max-width: 500px;
    border-radius: 10px;
    direction: rtl;
    font-family: 'Cairo', sans-serif;
      }
      
      .close {
        color: #aaa;
        float: left;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
      }
      
      .close:hover,
      .close:focus {
        color: black;
        text-decoration: none;
      }
      .fot2{
        display: flex;
        gap: 10px;
    justify-content: center;
      }
      .about_p{
        font-weight: bold;
        color: #fff;
      }
      .main {
    display: flex
;
    flex-direction: column;
    align-items: center;
    min-height: 90vh;
    padding-bottom: 50px;
    box-sizing: border-box;
    justify-content: space-between;
}
    </style>
  </head>
  <body>
    <!-- Add navigation bar -->
    <!-- <nav class="admin">
      <img class="nav_img" src="./icon/click logo.svg" alt="">
      <a href="login-form.php" class="admin-btn">تسجيل أدمن</a>
    </nav> -->

    <div class="main">
      <img
        src="icon/click logo.svg"
        alt="Logo Click&Order"
        class="logo-img"
      />
      
      <div class="bgblue">
        <div class="container">
          <h1>Click & Order أهلا بك في </h1>
          <p>عندما تقوم بالضغط على ابدأ الأن سوف تذهب الى المنيو</p>
          <p>وعند رؤيتك للقائمة واختيارك للأصناف التي تريدها</p>
          <p>قم الضغط على زر اطلب الآن </p>    
          <p>ومن هناك سوف تقوم باختيار الأصناف التي تريدها بالكمية التي تريدها</p>      
          <p>!ويمكنك إضافة ملاحظاتك</p>
          <p>وشكراً</p>
          <div class="btnc">
          <a href="menu.html" class="btn">ابدأ الآن</a>
          
        </div>
        </div>
      </div>
    </div>

    <!-- About Us Button and Modal -->
   

    <footer class="footer">
<div class="fot2">
      <p style="font-size: 16px;">&copy; 2025 DEVOTIC  .جميع الحقوق محفوظة</p>
      <div class="about-us-container">
      <button id="aboutUsBtn" class="about-btn">About Us</button>
    </div>

    <!-- Modal for About Us -->
    <div id="aboutUsModal" class="modal">
      <div class="modal-content">
        <span class="close">&times;</span>
        <h2>About Us</h2>
        <p>نحن فريق DEVOTIC، نسعى لتقديم حلول تكنولوجية مبتكرة تساعد المطاعم والمقاهي على تحسين خدماتها وتجربة العملاء.</p>
        <p>موقع Click & Order هو أحد خدماتنا المميزة التي تهدف إلى تسهيل عملية الطلب وتوفير الوقت للعملاء والموظفين.</p>
        <p class="about_p">المبرمجون :<br> عامر رياض <br> انس معالي <br> طلاب علم الحاسوب سنه ثالثه<br>جامعة فلسطين التقنية خضوري 2025</p>
      </div>
    </div>
    </div>
    </footer>

    <!-- JavaScript for Modal -->
    <script>
      // Get the modal
      var modal = document.getElementById("aboutUsModal");
      
      // Get the button that opens the modal
      var btn = document.getElementById("aboutUsBtn");
      
      // Get the <span> element that closes the modal
      var span = document.getElementsByClassName("close")[0];
      
      // When the user clicks the button, open the modal 
      btn.onclick = function() {
        modal.style.display = "block";
      }
      
      // When the user clicks on <span> (x), close the modal
      span.onclick = function() {
        modal.style.display = "none";
      }
      
      // When the user clicks anywhere outside of the modal, close it
      window.onclick = function(event) {
        if (event.target == modal) {
          modal.style.display = "none";
        }
      }
    </script>
  </body>
</html>
