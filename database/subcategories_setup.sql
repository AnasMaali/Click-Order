-- إضافة فئات فرعية للمأكولات
INSERT INTO categories (name, parent_id, display_order, icon) VALUES
('سندويشات', 6, 1, NULL),
('وجبات', 6, 2, NULL),
('مقبلات', 6, 3, NULL);

-- إضافة فئات فرعية للمشروبات الساخنة
INSERT INTO categories (name, parent_id, display_order, icon) VALUES
('قهوة', 1, 1, NULL),
('شاي', 1, 2, NULL);

-- إضافة عناصر للفئات الفرعية
-- سندويشات
INSERT INTO items (name, price, category_id, active) VALUES
('سندويش زنجر', 12.00, 9, TRUE),
('سندويش شنتسل', 12.00, 9, TRUE),
('سندويش برجر', 15.00, 9, TRUE);

-- وجبات
INSERT INTO items (name, price, category_id, active) VALUES
('وجبة زنجر', 25.00, 10, TRUE),
('وجبة شنتسل', 25.00, 10, TRUE),
('وجبة برجر', 30.00, 10, TRUE);

-- مقبلات
INSERT INTO items (name, price, category_id, active) VALUES
('بطاطا مقلية', 8.00, 11, TRUE),
('حلقات بصل', 10.00, 11, TRUE),
('سلطة', 7.00, 11, TRUE);

-- قهوة
INSERT INTO items (name, price, category_id, active) VALUES
('قهوة تركية', 3.00, 12, TRUE),
('قهوة أمريكية', 5.00, 12, TRUE),
('كابتشينو', 7.00, 12, TRUE);

-- شاي
INSERT INTO items (name, price, category_id, active) VALUES
('شاي أخضر', 3.00, 13, TRUE),
('شاي بالنعناع', 3.00, 13, TRUE),
('شاي بالحليب', 4.00, 13, TRUE);