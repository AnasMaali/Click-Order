# 🗄️ توثيق قاعدة البيانات - Click & Order

## الاتصال

```
Host:     localhost
Database: menu
Charset:  utf8mb4
```

---

## الجداول

### `orders` — طلبات الطاولات
| العمود | النوع | الوصف |
|--------|-------|-------|
| id | INT AUTO_INCREMENT | المعرف |
| customer_name | VARCHAR(100) | اسم الزبون |
| table_number | INT | رقم الطاولة |
| notes | TEXT | ملاحظات الطلب |
| status | ENUM | pending / processing / completed |
| created_at | TIMESTAMP | وقت الطلب |

### `order_items` — أصناف الطلبات
| العمود | النوع | الوصف |
|--------|-------|-------|
| id | INT AUTO_INCREMENT | المعرف |
| order_id | INT (FK) | مرجع orders.id |
| item_name | VARCHAR(100) | اسم الصنف |
| quantity | INT | الكمية |
| price | DECIMAL(10,2) | السعر |
| category | VARCHAR(50) | التصنيف |

### `items` — قائمة الأصناف
| العمود | النوع | الوصف |
|--------|-------|-------|
| id | INT AUTO_INCREMENT | المعرف |
| name | VARCHAR(100) | اسم الصنف |
| price | DECIMAL(10,2) | السعر |
| category_id | INT (FK) | مرجع categories.id |
| image | VARCHAR(255) | مسار الصورة |
| available | TINYINT | 1=متاح / 0=غير متاح |

### `categories` — التصنيفات
| العمود | النوع | الوصف |
|--------|-------|-------|
| id | INT AUTO_INCREMENT | المعرف |
| name | VARCHAR(100) | اسم التصنيف |
| icon | VARCHAR(255) | مسار الأيقونة |
| display_order | INT | ترتيب العرض |

### `direct` — مبيعات POS
| العمود | النوع | الوصف |
|--------|-------|-------|
| id | INT AUTO_INCREMENT | المعرف |
| total | DECIMAL(10,2) | المجموع |
| created_at | TIMESTAMP | وقت البيع |

### `delivery_orders` — طلبات التوصيل
| العمود | النوع | الوصف |
|--------|-------|-------|
| id | INT AUTO_INCREMENT | المعرف |
| customer_name | VARCHAR(100) | اسم الزبون |
| phone | VARCHAR(20) | رقم الهاتف |
| address | TEXT | العنوان |
| status | VARCHAR(50) | حالة التوصيل |

### `history` — سجل الطلبات المكتملة
أرشيف الطلبات التي انتقلت من `orders` بعد الإكمال.

### `tables` — الطاولات
| العمود | النوع | الوصف |
|--------|-------|-------|
| id | INT AUTO_INCREMENT | المعرف |
| table_number | INT | رقم الطاولة |
| qr_code | VARCHAR(255) | بيانات QR Code |

---

## الـ Triggers

يوجد ملف `create_triggers.php` ينشئ Triggers تلقائية لـ:
- نقل الطلبات المكتملة إلى `history`
- تحديث الإحصائيات

---

## الاستيراد

```bash
mysql -u root -p menu < menu1_fixed.sql
mysql -u root -p menu < database/subcategories_setup.sql
```
