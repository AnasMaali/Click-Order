window.onload = function() {
    openTableModal(); // افتح نافذة اختيار الطاولة عند تحميل الصفحة
};
        let selectedTable = null;
        let cart = {};
        let notes = '';

        function openTableModal() {
            document.getElementById('tableModal').style.display = 'block';
        }

        function closeTableModal() {
            document.getElementById('tableModal').style.display = 'none';
        }

        function selectTable(element, tableNum) {
            if (element.classList.contains('taken')) return;
            document.querySelectorAll('.table-seat').forEach(seat => seat.classList.remove('selected'));
            element.classList.add('selected');
            selectedTable = tableNum;
            document.getElementById('chooseTableText').style.display = 'none';
            document.getElementById('selectedTableText').style.display = 'block';
            document.getElementById('tableNumber').textContent = tableNum;
            closeTableModal();
            updateButtonStates();
        }

        function showCategory(category) {
            document.querySelectorAll('.menu').forEach(menu => menu.classList.remove('active'));
            document.querySelectorAll('.category-button').forEach(btn => btn.classList.remove('active'));
            document.getElementById(`${category}-menu`).classList.add('active');
            document.querySelector(`.category-button[onclick="showCategory('${category}')"]`).classList.add('active');
        }

        function toggleItem(element) {
            const quantityDiv = element.querySelector('.quantity');
            const quantityValue = element.querySelector('.quantity-value');
            if (!quantityDiv.classList.contains('active')) {
                quantityDiv.classList.add('active');
                element.classList.add('selected');
                changeQuantity(quantityDiv.querySelector('button:last-child'), 1);
            } else {
                quantityDiv.classList.remove('active');
                element.classList.remove('selected');
                quantityValue.textContent = '0';
                updateCart(element);
            }
        }

        function changeQuantity(button, change) {
            const quantityDiv = button.parentElement;
            const quantityValue = quantityDiv.querySelector('.quantity-value');
            let value = parseInt(quantityValue.textContent) + change;
            if (value < 0) value = 0;
            quantityValue.textContent = value;
            if (value === 0) {
                quantityDiv.classList.remove('active');
                quantityDiv.parentElement.classList.remove('selected');
            }
            updateCart(quantityDiv.parentElement);
        }

        function updateCart(element) {
            const itemName = element.querySelector('.item-details span:first-child').textContent;
            const priceText = element.querySelector('.price').textContent;
            const price = parseFloat(priceText) || 0;
            const quantity = parseInt(element.querySelector('.quantity-value').textContent);
            const category = element.closest('.menu').id.split('-')[0];

            if (quantity > 0) {
                if (!cart[category]) cart[category] = {};
                cart[category][itemName] = { quantity, price };
            } else {
                if (cart[category] && cart[category][itemName]) {
                    delete cart[category][itemName];
                    if (Object.keys(cart[category]).length === 0) delete cart[category];
                }
            }

            updateCartCount();
            updateButtonStates();
        }

        function updateCartCount() {
            let totalItems = 0;
            for (let category in cart) {
                for (let item in cart[category]) {
                    totalItems += cart[category][item].quantity;
                }
            }
            document.getElementById('cartCount').textContent = totalItems;
        }

        function updateButtonStates() {
            const cartButton = document.getElementById('cartButton');
            const submitButton = document.getElementById('submitOrder');
            const confirmButton = document.getElementById('confirmOrder');
            const hasItems = Object.keys(cart).length > 0;

            cartButton.disabled = !selectedTable;
            submitButton.disabled = !selectedTable || !hasItems;
            confirmButton.disabled = !hasItems;
        }

        function showNotification() {
            const notification = document.getElementById('tableNotification');
            notification.style.display = 'block';
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }

        function openCartModal() {
    if (!selectedTable) {
        showNotification();
        return;
    }

    const cartItemsDiv = document.getElementById('cartItems');
    cartItemsDiv.innerHTML = '';
    let total = 0;

    for (let category in cart) {
        const categoryDiv = document.createElement('div');
        categoryDiv.classList.add('cart-category');
        const categoryTitle = document.createElement('h3');
        categoryTitle.textContent = document.getElementById(`${category}-menu`).querySelector('.section-title').textContent;
        categoryDiv.appendChild(categoryTitle);

        for (let item in cart[category]) {
            const itemDiv = document.createElement('div');
            itemDiv.classList.add('cart-item');
            const itemDetails = document.createElement('div');
            itemDetails.classList.add('item-details');

            const itemName = document.createElement('span');
            itemName.textContent = item;
            itemDetails.appendChild(itemName);

            const controlsDiv = document.createElement('div');
            controlsDiv.classList.add('cart-item-controls');

            // إضافة زر الحذف (X)
            const trashIcon = document.createElement('span');
            trashIcon.classList.add('trash-icon');
            trashIcon.textContent = '×'; // تغيير الأيقونة إلى X
            trashIcon.onclick = () => removeCartItem(category, item);

            // إضافة السعر (السعر الإجمالي فقط)
            const itemPrice = document.createElement('span');
            itemPrice.classList.add('price');
            const price = cart[category][item].price;
            const quantity = cart[category][item].quantity;
            itemPrice.textContent = `${price * quantity} شيكل`; // عرض السعر الإجمالي فقط

            // إضافة أزرار التعديل على الكمية
            const quantityDiv = document.createElement('div');
            quantityDiv.classList.add('cart-quantity');
            const minusButton = document.createElement('button');
            minusButton.textContent = '−';
            minusButton.onclick = () => changeCartQuantity(category, item, -1);
            const quantitySpan = document.createElement('span');
            quantitySpan.textContent = cart[category][item].quantity;
            const plusButton = document.createElement('button');
            plusButton.textContent = '+';
            plusButton.onclick = () => changeCartQuantity(category, item, 1);
            quantityDiv.appendChild(minusButton);
            quantityDiv.appendChild(quantitySpan);
            quantityDiv.appendChild(plusButton);

            // ترتيب العناصر: زر الحذف - السعر - أزرار الكمية
            controlsDiv.appendChild(trashIcon);
            controlsDiv.appendChild(itemPrice);
            controlsDiv.appendChild(quantityDiv);

            itemDiv.appendChild(itemDetails);
            itemDiv.appendChild(controlsDiv);
            categoryDiv.appendChild(itemDiv);

            total += price * quantity;
        }

        cartItemsDiv.appendChild(categoryDiv);
    }

    document.getElementById('cartTotal').textContent = `المجموع: ${total} شيكل`;

    const cartNotes = document.getElementById('cartNotes');
    if (notes) {
        cartNotes.style.display = 'block';
        cartNotes.textContent = `الملاحظات: ${notes}`;
    } else {
        cartNotes.style.display = 'none';
    }

    document.getElementById('cartModal').style.display = 'block';
}

        function closeCartModal() {
            document.getElementById('cartModal').style.display = 'none';
        }

        function changeCartQuantity(category, item, change) {
            cart[category][item].quantity += change;
            if (cart[category][item].quantity <= 0) {
                delete cart[category][item];
                if (Object.keys(cart[category]).length === 0) delete cart[category];
            }
            updateCartCount();
            updateButtonStates();
            syncMenuWithCart();
            openCartModal();
        }

        function removeCartItem(category, item) {
            delete cart[category][item];
            if (Object.keys(cart[category]).length === 0) delete cart[category];
            updateCartCount();
            updateButtonStates();
            syncMenuWithCart();
            openCartModal();
        }

        function syncMenuWithCart() {
            document.querySelectorAll('.menu-item').forEach(item => {
                const itemName = item.querySelector('.item-details span:first-child').textContent;
                const category = item.closest('.menu').id.split('-')[0];
                const quantityDiv = item.querySelector('.quantity');
                const quantityValue = item.querySelector('.quantity-value');

                if (cart[category] && cart[category][itemName]) {
                    quantityValue.textContent = cart[category][itemName].quantity;
                    quantityDiv.classList.add('active');
                    item.classList.add('selected');
                } else {
                    quantityValue.textContent = '0';
                    quantityDiv.classList.remove('active');
                    item.classList.remove('selected');
                }
            });
        }

        function openNotesModal() {
            document.getElementById('orderNotes').value = notes;
            document.getElementById('notesModal').style.display = 'block';
        }

        function closeNotesModal() {
            document.getElementById('notesModal').style.display = 'none';
        }

        function saveNotes() {
            notes = document.getElementById('orderNotes').value;
            closeNotesModal();
        }



        function submitOrder() {
    if (!selectedTable) {
        showNotification();
        return;
    }

    if (Object.keys(cart).length === 0) {
        alert('عربة التسوق فارغة!');
        return;
    }

    let orderDetails = '';
    let total = 0;

    for (let category in cart) {
        const categoryName = document.getElementById(`${category}-menu`).querySelector('.section-title').textContent;
        orderDetails += `${categoryName}:\n`;
        for (let item in cart[category]) {
            const quantity = cart[category][item].quantity;
            const price = cart[category][item].price;
            orderDetails += `- ${item}: ${quantity} × ${price} شيكل = ${quantity * price} شيكل\n`;
            total += quantity * price;
        }
        orderDetails += '\n';
    }

    orderDetails += `المجموع: ${total} شيكل\n`;
    orderDetails += `\nالملاحظات: ${notes ? notes : 'ما في ملاحظات'}`;

    const customerName = window.currentCustomerName || '';

    // Send order data to PHP script
    fetch('submit_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            tableNumber: selectedTable,
            orderDetails: orderDetails,
            total: total,
            customerName: customerName
        })
    })
    .then(response => response.text())
    .then(data => {
        console.log(data);
        // Reset cart and UI
        cart = {};
        notes = '';
        selectedTable = null;
        document.getElementById('chooseTableText').style.display = 'block';
        document.getElementById('selectedTableText').style.display = 'none';
        document.querySelectorAll('.menu-item').forEach(item => {
            item.classList.remove('selected');
            const quantityDiv = item.querySelector('.quantity');
            quantityDiv.classList.remove('active');
            item.querySelector('.quantity-value').textContent = '0';
        });
        updateCartCount();
        updateButtonStates();
        closeCartModal();
    })
    .catch(error => {
        console.error('Error:', error);
    });
}



        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        };

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        };

        function selectTable(element, tableNum) {
            if (element.classList.contains('taken')) return;
            
            // حفظ اسم المستخدم في متغير محلي بدلاً من localStorage
            const customerName = document.getElementById('customername').value.trim();
            // نخزن اسم الزبون في متغير عام ليتم استخدامه عند إرسال الطلب
            window.currentCustomerName = customerName;
            
            localStorage.setItem('tableNumber', tableNum);
            
            document.querySelectorAll('.table-seat').forEach(seat => seat.classList.remove('selected'));
            element.classList.add('selected');
            selectedTable = tableNum;
            document.getElementById('chooseTableText').style.display = 'none';
            document.getElementById('selectedTableText').style.display = 'block';
            document.getElementById('tableNumber').textContent = tableNum;
            closeTableModal();
            updateButtonStates();
        }

        function submitOrder() {
            if (!selectedTable) {
                showNotification();
                return;
            }

            if (Object.keys(cart).length === 0) {
                alert('عربة التسوق فارغة!');
                return;
            }

            let orderDetails = '';
            let total = 0;

            for (let category in cart) {
                const categoryName = document.getElementById(`${category}-menu`).querySelector('.section-title').textContent;
                orderDetails += `${categoryName}:\n`;
                for (let item in cart[category]) {
                    const quantity = cart[category][item].quantity;
                    const price = cart[category][item].price;
                    orderDetails += `- ${item}: ${quantity} × ${price} شيكل = ${quantity * price} شيكل\n`;
                    total += quantity * price;
                }
                orderDetails += '\n';
            }

            orderDetails += `المجموع: ${total} شيكل\n`;
            orderDetails += `\nالملاحظات: ${notes ? notes : 'ما في ملاحظات'}`;

            // استخدام اسم الزبون المخزن في المتغير العام
            const customerName = window.currentCustomerName || '';

            let orders = JSON.parse(localStorage.getItem("orders")) || [];
            orders.push({ 
                tableNumber: selectedTable, 
                orderDetails, 
                total,
                customerName: customerName // إضافة اسم الزبون للطلب
            });
            localStorage.setItem("orders", JSON.stringify(orders));
            
            cart = {};
            notes = '';
            selectedTable = null;
            // إعادة تعيين اسم الزبون الحالي
            window.currentCustomerName = '';
            document.getElementById('chooseTableText').style.display = 'block';
            document.getElementById('selectedTableText').style.display = 'none';
            document.querySelectorAll('.menu-item').forEach(item => {
                item.classList.remove('selected');
                const quantityDiv = item.querySelector('.quantity');
                quantityDiv.classList.remove('active');
                item.querySelector('.quantity-value').textContent = '0';
            });
            updateCartCount();
            updateButtonStates();
            closeCartModal();
        }
        


        function submitOrder() {
    if (!selectedTable) {
        showNotification();
        return;
    }

    if (Object.keys(cart).length === 0) {
        alert('عربة التسوق فارغة!');
        return;
    }

    // تحضير مصفوفة لعناصر الطلب
    let orderItems = [];
    let total = 0;
    
    for (let category in cart) {
        for (let item in cart[category]) {
            const quantity = cart[category][item].quantity;
            const price = cart[category][item].price;
            orderItems.push({
                name: item,
                quantity: quantity,
                price: price
            });
            total += quantity * price;
        }
    }

    // تحويل عناصر الطلب إلى نص JSON
    const orderItemsJson = JSON.stringify(orderItems);

    // إرسال البيانات إلى الخادم باستخدام AJAX
    const xhr = new XMLHttpRequest();
    xhr.open("POST", "order.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onreadystatechange = function() {
        if (this.readyState === XMLHttpRequest.DONE && this.status === 200) {
            try {
                // طباعة الاستجابة للتصحيح
                console.log("الاستجابة:", this.responseText);
                
                // محاولة تحليل الاستجابة كـ JSON
                const response = JSON.parse(this.responseText);
                
                if (response.status === 'success') {
                    alert(response.message);
                    
                    // إعادة تعيين كل شيء بعد الإرسال الناجح
                    cart = {};
                    notes = '';
                    selectedTable = null;
                    document.getElementById('chooseTableText').style.display = 'block';
                    document.getElementById('selectedTableText').style.display = 'none';
                    document.getElementById('customername').value = '';
                    document.querySelectorAll('.menu-item').forEach(item => {
                        item.classList.remove('selected');
                        const quantityDiv = item.querySelector('.quantity');
                        quantityDiv.classList.remove('active');
                        item.querySelector('.quantity-value').textContent = '0';
                    });
                    updateCartCount();
                    updateButtonStates();
                    closeCartModal();
                } else {
                    alert(response.message);
                }
            } catch (e) {
                console.error("خطأ في تحليل الاستجابة:", e);
                console.log("نص الاستجابة:", this.responseText);
                alert("حدث خطأ في معالجة الاستجابة. يرجى المحاولة مرة أخرى.");
            }
        }
    };
    
    // الحصول على اسم الزبون
    const customerName = document.getElementById('customername') ? document.getElementById('customername').value.trim() : '';
    
    // تحضير البيانات للإرسال
    const data = `tableNumber=${encodeURIComponent(selectedTable)}&customerName=${encodeURIComponent(customerName || 'زبون')}&orderItems=${encodeURIComponent(orderItemsJson)}&notes=${encodeURIComponent(notes)}`;
    
    console.log("البيانات المرسلة:", data);
    xhr.send(data);
}


