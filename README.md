<div align="center">

<img src="icon/click logo.svg" alt="Click&Order Logo" width="150"/>

# Click & Order 🍽️
### نظام الطلب الذكي داخل المطعم

[![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://mysql.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=flat-square)](LICENSE)
[![Status](https://img.shields.io/badge/Status-Active-success?style=flat-square)]()

> نظام طلب ذكي يتيح للزبائن الطلب من طاولتهم عبر QR Code، مع توجيه الطلبات تلقائياً لكل قسم دون تدخل بشري.

</div>

---

## 📋 جدول المحتويات

- [نظرة عامة](#-نظرة-عامة)
- [المميزات](#-المميزات)
- [هيكل المشروع](#-هيكل-المشروع)
- [قاعدة البيانات](#-قاعدة-البيانات)
- [التثبيت والإعداد](#-التثبيت-والإعداد)
- [الاستخدام](#-الاستخدام)
- [الصفحات والوحدات](#-الصفحات-والوحدات)
- [الأمان](#-الأمان)
- [المساهمة](#-المساهمة)

---

## 🌟 نظرة عامة

**Click & Order** هو نظام متكامل لإدارة الطلبات داخل المطعم. يقوم الزبون بمسح QR Code على طاولته، يختار من القائمة، ويُرسَل طلبه تلقائياً إلى القسم المختص (مطبخ / بار / توصيل) — كل ذلك بدون تدخل بشري.

```
الزبون يمسح QR ──► يختار من القائمة ──► يرسل الطلب
                                              │
                              ┌───────────────┼───────────────┐
                              ▼               ▼               ▼
                          المطبخ           البار         التوصيل
                              └───────────────┼───────────────┘
                                              ▼
                                    لوحة الإدارة + POS
```

---

## ✨ المميزات

### 🧑‍💼 للزبون
- ✅ مسح QR Code للوصول الفوري للقائمة
- ✅ قائمة تفاعلية مع التصنيفات والصور
- ✅ إضافة ملاحظات خاصة لكل طلب
- ✅ متابعة حالة الطلب في الوقت الفعلي

### 👨‍🍳 للمطبخ والبار
- ✅ شاشة عرض الطلبات الواردة فورياً
- ✅ تحديث حالة الطلب (قيد التحضير / جاهز)
- ✅ تنبيه صوتي عند وصول طلب جديد
- ✅ عرض ملاحظات الزبون مباشرة

### 🖥️ لوحة الإدارة (POS)
- ✅ **POS متكامل** للبيع المباشر على الكاشير
- ✅ إدارة القائمة (إضافة / تعديل / حذف أصناف)
- ✅ إدارة التصنيفات والتصنيفات الفرعية
- ✅ لوحة إحصائيات المبيعات والطلبات
- ✅ تقارير مفصلة وإمكانية التصدير
- ✅ إدارة طلبات التوصيل
- ✅ سجل كامل لجميع الفواتير
- ✅ دمج طلبات الطاولة الواحدة

### 🧾 الفواتير والتقارير
- ✅ طباعة إيصالات للطلبات المكتملة
- ✅ سجل تاريخي لجميع الطلبات
- ✅ إحصائيات المبيعات اليومية / الأسبوعية / الشهرية
- ✅ تقارير الأصناف الأكثر مبيعاً

---

## 📁 هيكل المشروع

```
click-and-order/
│
├── 📄 index.php                  # الصفحة الرئيسية / تسجيل الدخول
├── 📄 order.php                  # صفحة الطلب للزبون (عبر QR)
├── 📄 menu.html                  # عرض القائمة
│
├── 🖥️ لوحة الإدارة
│   ├── admin.php                 # لوحة التحكم الرئيسية / شاشة الطلبات
│   ├── admin_dashboard.php       # إحصائيات ونظرة عامة
│   ├── admin_reports.php         # التقارير المفصلة
│   ├── admin_delivery.php        # إدارة طلبات التوصيل
│   ├── admin_login.php           # تسجيل دخول الإدارة
│   └── manage_items.php          # إدارة الأصناف والتصنيفات
│
├── 💰 نظام POS
│   ├── direct_purchase.php       # البيع المباشر على الكاشير
│   ├── print_direct_receipt.php  # طباعة إيصال POS
│   └── purchase_history.php      # سجل مشتريات POS
│
├── 📦 إدارة الطلبات
│   ├── place_order.php           # استقبال وحفظ الطلبات
│   ├── complete_order.php        # إكمال الطلب ونقله للسجل
│   ├── update_order.php          # تحديث حالة الطلب
│   ├── delivery_order.php        # شاشة طلبات التوصيل
│   ├── merge_orders.php          # دمج طلبات الطاولة الواحدة
│   └── edit_order.php            # تعديل الطلب
│
├── 🔍 واجهات API (AJAX)
│   ├── get_orders.php            # جلب الطلبات الحالية
│   ├── get_completed_orders.php  # جلب الطلبات المكتملة
│   ├── get_order_history.php     # جلب سجل الطلبات
│   ├── get_order_data.php        # بيانات طلب محدد
│   ├── get_history_items.php     # أصناف من السجل
│   ├── get_processing_orders.php # الطلبات قيد التحضير
│   └── get_sales_summary.php     # ملخص المبيعات
│
├── 📊 السجل والإحصائيات
│   ├── log.php                   # صفحة السجل والمراقبة
│   ├── order_statistics.php      # إحصائيات الطلبات
│   └── order_history.php         # تاريخ الطلبات
│
├── 🎨 الأصول
│   ├── css/                      # ملفات التنسيق
│   ├── js/order.js               # JavaScript للطلبات
│   ├── icon/                     # أيقونات التصنيفات (SVG)
│   ├── images/products/          # صور الأصناف
│   ├── menu/                     # صور القائمة الكاملة
│   └── sound/w.mp3               # صوت تنبيه الطلب الجديد
│
├── 🗄️ قاعدة البيانات
│   ├── database.php              # إعدادات الاتصال
│   ├── menu1_fixed.sql           # SQL الكامل (schema + data)
│   ├── database/subcategories_setup.sql
│   ├── create_triggers.php       # إنشاء Triggers تلقائية
│   └── create_log_db.php         # إنشاء جداول السجل
│
└── 📚 docs/
    ├── SETUP.md                  # دليل التثبيت المفصل
    ├── DATABASE.md               # توثيق قاعدة البيانات
    └── API.md                    # توثيق واجهات AJAX
```

---

## 🗄️ قاعدة البيانات

### الجداول الرئيسية

| الجدول | الوصف |
|--------|-------|
| `orders` | طلبات الطاولات الواردة عبر QR |
| `order_items` | أصناف كل طلب |
| `history` | سجل الطلبات المكتملة |
| `direct` | مبيعات POS المباشرة |
| `direct_items` | أصناف مبيعات POS |
| `delivery_orders` | طلبات التوصيل |
| `delivery_order_items` | أصناف طلبات التوصيل |
| `unified_orders` | عرض موحد لجميع أنواع الطلبات |
| `items` | قائمة الأصناف والأسعار |
| `categories` | التصنيفات الرئيسية |
| `tables` | الطاولات وأكواد QR |
| `admin_users` | مستخدمو الإدارة |

---

## ⚙️ التثبيت والإعداد

### المتطلبات

- PHP 8.0+
- MySQL 8.0+
- Apache / Nginx (أو XAMPP / WAMP للتطوير المحلي)

### خطوات التثبيت

**1. استنساخ المشروع**
```bash
git clone https://github.com/YOUR_USERNAME/click-and-order.git
cd click-and-order
```

**2. إعداد قاعدة البيانات**
```bash
# إنشاء قاعدة البيانات
mysql -u root -p -e "CREATE DATABASE menu CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"

# استيراد الجداول والبيانات
mysql -u root -p menu < menu1_fixed.sql
mysql -u root -p menu < database/subcategories_setup.sql
```

**3. إعداد الاتصال بقاعدة البيانات**

عدّل ملف `database.php`:
```php
$servername = "localhost";
$username   = "YOUR_DB_USER";
$password   = "YOUR_DB_PASSWORD";
$database   = "menu";
```

**4. إعداد الخادم**

ضع الملفات في مجلد `htdocs` (XAMPP) أو `www` (WAMP):
```
htdocs/
└── click-and-order/
    ├── index.php
    ├── order.php
    └── ...
```

**5. إنشاء Triggers قاعدة البيانات**
```
http://localhost/click-and-order/create_triggers.php
```

**6. تسجيل الدخول**
```
الرابط:    http://localhost/click-and-order/
البريد:    admin@example2.com
كلمة المرور: amer@123
```

> ⚠️ **مهم:** غيّر كلمة المرور الافتراضية فوراً بعد أول تسجيل دخول!

### إعداد QR Codes

لكل طاولة، أنشئ QR Code يشير إلى:
```
http://YOUR_DOMAIN/click-and-order/order.php?table=NUMERO_TABLE
```

---

## 📱 الاستخدام

### للزبون
1. امسح QR Code على الطاولة
2. اختر الأصناف من القائمة
3. أضف ملاحظاتك إن وجدت
4. اضغط "إرسال الطلب"
5. انتظر وصول طلبك!

### للكاشير / POS
1. افتح `direct_purchase.php`
2. اختر الأصناف مباشرة
3. اضغط "إتمام البيع"
4. اطبع الإيصال

### للإدارة
1. سجّل دخول من `index.php`
2. تابع الطلبات من `admin.php`
3. إدارة القائمة من `manage_items.php`
4. استعرض التقارير من `admin_reports.php`

---

## 🔐 الأمان

> ⚠️ **ملاحظات أمان مهمة للإنتاج:**

- [ ] استخدم `password_hash()` لتشفير كلمات المرور (موجود في `admin_users`)
- [ ] أزل debug output من `index.php` (أسطر كشف كلمة المرور)
- [ ] انقل `database.php` خارج المجلد العام
- [ ] أضف `.htaccess` لحماية ملفات الـ PHP الحساسة
- [ ] فعّل HTTPS في بيئة الإنتاج
- [ ] استخدم Prepared Statements في جميع الاستعلامات (موجود جزئياً)

---

## 🤝 المساهمة

1. Fork المشروع
2. أنشئ Branch جديد: `git checkout -b feature/اسم-الميزة`
3. Commit تغييراتك: `git commit -m 'إضافة: وصف الميزة'`
4. Push: `git push origin feature/اسم-الميزة`
5. افتح Pull Request

---

## 📄 الرخصة

هذا المشروع مرخص تحت [MIT License](LICENSE).

---

<div align="center">

صُنع بـ ❤️ لتحسين تجربة الطلب في المطاعم

</div>
